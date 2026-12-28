<?php
declare(strict_types=1);
namespace WSCL\Main\CcnBikes\Auth;

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\RequestOptions;
use GuzzleHttp\Utils;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use RCS\WP\WpMail\WpMailWrapper;
use Symfony\Component\Lock\LockFactory;
use WSCL\Main\CcnBikes\CcnBikesOptionsInterface;
use WSCL\Main\CcnBikes\CcnClient;
use WSCL\Main\Google\ImapFactory;

class Authenticator
{
    public function __construct(
        private readonly CcnBikesOptionsInterface $options,
        private readonly ImapFactory $imapFactory,
        private readonly LockFactory $lockFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    private function getClient(CookieJar $cookieJar): Client
    {
        /** @var Uri */
        $uri = new Uri($this->options->getCcnRestApiUrl());
        $restHost = \sprintf('%s://%s', $uri->getScheme(), $uri->getHost());

        /** @var array<string, mixed> */
        $baseConfig = [
            'base_uri' => $uri,
            RequestOptions::VERIFY => true,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::COOKIES => $cookieJar,
            RequestOptions::DECODE_CONTENT => 'gzip, deflate',
            RequestOptions::HEADERS => [
                //                'User-Agent' => sprintf('"%s"', join(' ', self::USER_AGENT_PARTS)),
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Referer' => \sprintf('%s/management/tools/', $restHost)
            ],
            'handler' => Utils::chooseHandler()
        ];

        $client = new Client(
            $baseConfig,
        );

        return $client;
    }

    public function authenticate(RequestInterface $orgReq, CookieJar $cookieJar): bool
    {
        $result = false;

        $lock = $this->lockFactory->createLock(CcnClient::CSRFTOKEN_COOKIE, 120.0);

        try {
            $this->logger->debug('Attempting to aquired lock');

            $lock->acquire(true);

            $this->logger->debug('Aquired lock');

            $csrfCookie = $cookieJar->getCookieByName(CcnClient::CSRFTOKEN_COOKIE);
            $sessionCookie = $cookieJar->getCookieByName(CcnClient::SESSION_COOKIE);

            if (
                null === $sessionCookie || $sessionCookie->isExpired() ||
                null === $csrfCookie || $csrfCookie->isExpired()
            ) {
                $this->logger->debug('Cookies expired, authenticating');

                $result = $this->acquireCsrfToken($orgReq, $cookieJar);
            }

        } finally {
            $this->logger->debug('Releasing lock');
            $lock->release();
        }

        return $result;
    }

    private function acquireCsrfToken(RequestInterface $orgReq, CookieJar $cookieJar): bool
    {
        $result = false;

        $client = $this->getClient($cookieJar);

        try {
            $this->logger->debug('Attempting to log into Uplifter');

            $loginResult = $this->attemptLogin($orgReq, $client, $cookieJar);

            switch ($loginResult) {
                case UplifterLoginResultEnum::MfaVerificationNeded:
                    $this->logger->debug('Login needs MFA authentication, requesting code');

                    if ($this->doMfaLogin($orgReq, $client, $cookieJar)) {
                        $this->logger->debug('MFA authentication successful');
                        $result = true;
                    }
                    break;

                case UplifterLoginResultEnum::UnPwLoginSuccessful:
                    $result = true;
                    break;
            }
        } catch (UplifterAuthenticationException $e) {
            $this->logger->critical($e->getMessage());

            (new WpMailWrapper($this->logger))
                ->addTo('dev@raincitysolutions.com')
                ->setSubject('Unable to add authenticate with CCN')
                ->setPlainBody($e->getMessage())
                ->setFrom('dev@raincitysolutions.com', 'CCN Auth Error')
                ->sendMessage()
            ;
        }

        return $result;
    }

    private function attemptLogin(RequestInterface $orgReq, Client $client, CookieJar $cookieJar): UplifterLoginResultEnum
    {
        $result = UplifterLoginResultEnum::LoginFailed;

        /** @var ResponseInterface */
        $resp = $client->post(
            'users/login/',
            [
                'json' => [
                    'username' => $this->options->getCcnUsername(),
                    'password' => $this->options->getCcnPassword(),
                    'accepted_cookie_policy' => true,
                    'remember_me' => true
                ]
            ]
        );

        // TODO: confirm response on bad password
        // TODO: confirm response on too many attempts
        // TODO: confirm response on success
        switch ($resp->getStatusCode()) {
            case 200:
                $this->extractCsrfToken($resp, $orgReq, $cookieJar);
                $result = UplifterLoginResultEnum::UnPwLoginSuccessful;
                break;

            case 412:   // Precondition failed - need MFA
// {
//     "details": "The user needs to verify MFA."
// }
                $this->logger->debug('Precondition error in attemptLogin() ' . $resp->getBody()->getContents());
                $result = UplifterLoginResultEnum::MfaVerificationNeded;
                // Wrong password
// {
//    "details": "The login information provided is not correct."
// }
                break;

            case 429:   // Too Many Requests
                $this->logger->debug('Too many requests for attemptLogin(): ' . $resp->getBody()->getContents());
                $result = UplifterLoginResultEnum::TooManyRequests;
                // {
//     "detail": "Request was throttled. Expected available in 61 seconds.", <= time changes 
//     "ephemeral_token": "100230533-tprcab-dff197ab8fad4a2135f27c1a475595251e6c9ee6",
//     "method": "email"
// }
                break;

            default:
                $this->logger->debug(
                    'Unexpected response code in requestCode(): {code} - {body}',
                    [
                        'code' => $resp->getStatusCode(),
                        'body' => $resp->getBody()->getContents()
                    ]
                );
                $result = UplifterLoginResultEnum::LoginFailed;
        }

        return $result;
    }

    /**
     *
     * @param RequestInterface $orgReq
     * @param Client $client
     * @param CookieJar $cookieJar
     *
     * @throws UplifterAuthenticationException
     *
     * @return bool
     */
    private function doMfaLogin(RequestInterface $orgReq, Client $client, CookieJar $cookieJar): bool
    {
        $result = false;

        try {
            $imapConn = $this->imapFactory->connect($this->options->getCcnUsername());

            $ephemeralToken = $this->requestCode($client, $cookieJar);

            if ($ephemeralToken) {
                $this->logger->debug('MFA code sent, fetch it from the mailbox');

                $mfaToken = $imapConn->fetchToken();

                if ($mfaToken) {
                    $this->logger->debug('Verify MFA code');

                    if ($this->verifyCode($orgReq, $client, $cookieJar, $ephemeralToken, $mfaToken)) {
                        $this->logger->debug('MFA code verified');
                        $result = true;
                    } else {
                        throw new UplifterAuthenticationException('Unable to verify MFA token');
                    }
                } else {
                    throw new UplifterAuthenticationException('Unable to retrieve MFA token');
                }
            } else {
                throw new UplifterAuthenticationException('Unable to retrieve ephemeral token');
            }

            $imapConn->disconnect();
        } catch (\Exception $e) {
            if (!$e instanceof UplifterAuthenticationException) {
                $this->logger->error('Exception in doMfaLogin: {msg}', ['msg' => $e->getMessage()]);
                throw new UplifterAuthenticationException('Unable to perform MFA login', 0, $e);
            } else {
                throw $e;
            }
        }

        return $result;
    }

    private const EPHEMERAL_TOKEN_FIELD = 'ephemeral_token';

    /**
     * Send request to have MFA code sent to user, and retreive ephemeral
     * token.
     * 
     * The ephemeral token will be used along with the MFA code in the second
     * step of authentication.
     * 
     * @return false|string Returns the ephemeral token on success or false
     *      on failure.
     */
    private function requestCode(Client $client, CookieJar $cookieJar): false|string
    {
        $result = false;

        $resp = $client->post(
            'e2auth/request-code/',
            [
                'json' => [
                    'username' => $this->options->getCcnUsername(),
                    'password' => $this->options->getCcnPassword()
                ]
            ]
        );

        // TODO: confirm response on bad password
        // TODO: confirm response on too many attempts
        // TODO: confirm response on success
        switch ($resp->getStatusCode()) {
            case 200:
                $data = json_decode((string) $resp->getBody(), true, 512, JSON_THROW_ON_ERROR);

                if (!isset($data[self::EPHEMERAL_TOKEN_FIELD])) {
                    throw new \RuntimeException('First response had no "' . self::EPHEMERAL_TOKEN_FIELD . '" field.');
                }

                //                $this->extractCsrfToken($resp, $req, $cookieJar);
                $result = $data[self::EPHEMERAL_TOKEN_FIELD];
                break;

            case 400:   // Bad Request
                $this->logger->debug('Bad Reqest in requestCode() ' . $resp->getBody()->getContents());
                // Wrong password
// {
//    "details": "The login information provided is not correct."
// }
                break;

            case 429:   // Too Many Requests
                $this->logger->debug('Too many requests for requestCode(): ' . $resp->getBody()->getContents());
                // {
//     "detail": "Request was throttled. Expected available in 61 seconds.", <= time changes 
//     "ephemeral_token": "100230533-tprcab-dff197ab8fad4a2135f27c1a475595251e6c9ee6",
//     "method": "email"
// }
                break;

            default:
                $this->logger->debug(
                    'Unexpected response code in requestCode(): {code} - {body}',
                    [
                        'code' => $resp->getStatusCode(),
                        'body' => $resp->getBody()->getContents()
                    ]
                );
        }

        return $result;
    }

    private function verifyCode(RequestInterface $orgReq, Client $client, CookieJar $cookieJar, string $ephemeralToken, string $mfaToken): bool
    {
        $result = false;

        $resp = $client->post(
            'e2auth/verify-code/',
            [
                'json' => [
                    'username' => $this->options->getCcnUsername(),
                    'password' => $this->options->getCcnPassword(),
                    'code' => $mfaToken,
                    'enable_agent_trust' => 1,  // "Trust this device"
                    'ephemeral_token' => $ephemeralToken
                ],
            ]
        );

        // TODO: confirm response on bad mfa token
        // TODO: confirm response on success
        switch ($resp->getStatusCode()) {
            case 200:   // OK
                $this->extractCsrfToken($resp, $orgReq, $cookieJar);
                $result = true;
                break;

            case 401:   // Unauthorizied - on wrong/bad MFA token
                $this->logger->debug('401 response verifying MFA code: ' . $resp->getBody()->getContents());
                // {"error":"Invalid or expired code."} 
                break;

            default:
                $this->logger->debug(
                    'Unexpected response code in verifyCode(): {code} - {body}',
                    [
                        'code' => $resp->getStatusCode(),
                        'body' => $resp->getBody()->getContents()
                    ]
                );
        }

        return $result;
    }

    private function extractCsrfToken(ResponseInterface $resp, RequestInterface $req, CookieJar $cookieJar): void
    {
        // csrftoken set in response
        if ($resp->hasHeader('Set-Cookie')) {
            $cookieJar->extractCookies($req, $resp);
        }
    }
}
