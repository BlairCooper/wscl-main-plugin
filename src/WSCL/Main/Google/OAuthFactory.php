<?php
declare(strict_types=1);
namespace WSCL\Main\Google;

use Google\Client;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use RCS\WP\PluginInfoInterface;

class OAuthFactory
{
    private const TOKEN_CACHE_KEY = 'wsclGoogleOAuthToken';

    private string $serviceAccountKeyPath;

    /**
     *
     * @param string $jsonCfgFile
     * @param CacheInterface $cache
     * @param LoggerInterface $logger
     */
    public function __construct(
        PluginInfoInterface $pluginInfo,
        string $jsonCfgFile,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger
    ) {
        $this->serviceAccountKeyPath = $pluginInfo->getPath() . $jsonCfgFile;

        if (!file_exists($this->serviceAccountKeyPath)) {
            throw new \RuntimeException(sprintf('Path to Google service account JSON file in not valid: %s', $this->serviceAccountKeyPath));
        }
    }

    /**
     * Fetch an OAuth token for the provided email address.
     * 
     * @param string $emailAddress The email address for the token being
     *      requested
     * @param bool $forceRefresh Whether to refresh the token or just use the
     *      value from the cache
     * 
     * @return string The OAuth token associated with the email address. May
     *      be an empty string if the token cannot be retrieved from Google.
     */
    public function fetchOauthToken(string $emailAddress, bool $forceRefresh = false): string
    {
        /** @var array<string, array<string, mixed>> */
        $userTokenData = $this->cache->get(self::TOKEN_CACHE_KEY, []);

        if (empty($userTokenData) || !\array_key_exists($emailAddress, $userTokenData) || $forceRefresh) {
            $tokenData = $this->getAccessToken($emailAddress);

            if ($tokenData) {
                $token = $tokenData['access_token'];
                $userTokenData[$emailAddress] = $tokenData;

                $this->cache->set(self::TOKEN_CACHE_KEY, $userTokenData);
            } else {
                $token = '';
            }
        } else {
            $tokenData = $userTokenData[$emailAddress];
            $token = $tokenData['access_token'];
        }

        return $token;
    }

    private function getGoogleClient(string $userEmail): Client
    {
        $googleClient = new Client();
        $googleClient->setAuthConfig($this->serviceAccountKeyPath);
        $googleClient->setScopes(['https://mail.google.com/']);
        $googleClient->setSubject($userEmail); // Impersonate the Workspace user

        return $googleClient;
    }

    /**
     * 
     * @param string $emailAddress
     * 
     * @throws \Exception
     * 
     * @return false|array<string, mixed>
     */
    private function getAccessToken(string $emailAddress): false|array
    {
        $googleClient = $this->getGoogleClient($emailAddress);

        $tokenData = $googleClient->fetchAccessTokenWithAssertion();

        if (isset($tokenData['error'])) {
            $this->logger->error('OAuth Error: ' . ($tokenData['error_description'] ?? $tokenData['error']));
            $tokenData = false;
        }

        return $tokenData;
    }
}
