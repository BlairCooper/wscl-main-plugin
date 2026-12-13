<?php
declare(strict_types=1);
namespace WSCL\Main\CcnBikes\Filter;

use GuzzleHttp\Cookie\CookieJar;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use WSCL\Main\CcnBikes\Auth\Authenticator;
use WSCL\Main\CcnBikes\CcnClient;

class CcnAuthenticateFilter
{
    public function __construct(
        private Authenticator $authenticator,
        private CookieJar $cookieJar
    ) {
    }

    public function __invoke(callable $next): callable
    {
        return function (RequestInterface $request, array $options = array ()) use ($next) {
            $request = $this->applyAuthentication($request);

            return $next($request, $options)->then(
                function (ResponseInterface $response) use ($request) {
                    // Extracts Set-Cookie headers from $response and saves them to $jar
                    $this->cookieJar->extractCookies($request, $response);

                    return $response;
                }
            );
        };
    }

    private function applyAuthentication(RequestInterface $request): RequestInterface
    {
        $this->authenticator->authenticate($request, $this->cookieJar);

        // Include any cookies we've aquired
        $request = $this->cookieJar->withCookieHeader($request);

        $csrfToken = $this->cookieJar->getCookieByName(CcnClient::CSRFTOKEN_COOKIE);

        if (null !== $csrfToken) {
            $request = $request->withHeader(CcnClient::CSRFTOKEN_HEADER, $csrfToken->getValue());
        }

        return $request;
    }
}
