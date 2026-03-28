<?php

declare(strict_types=1);

namespace wink\craftplugin\services;

use Craft;
use craft\helpers\Json;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use wink\craftplugin\models\Settings;
use wink\craftplugin\Plugin;
use yii\base\Component;

/**
 * WinkService handles OAuth2 token fetching and API calls to Wink Travel.
 *
 * Tokens and layout lists are cached using Craft's built-in cache layer
 * to avoid unnecessary round-trips to the Wink IAM and API servers.
 */
class WinkService extends Component
{
    /** Cache duration for access tokens: 55 minutes (tokens expire after 60). */
    private const TOKEN_CACHE_DURATION = 3300;

    /** Cache duration for layout lists: 10 minutes. */
    private const LAYOUTS_CACHE_DURATION = 600;

    /** Cache key prefix for access tokens. */
    private const TOKEN_CACHE_KEY = 'wink_access_token';

    /** Cache key prefix for layout lists. */
    private const LAYOUTS_CACHE_KEY = 'wink_layouts';

    private ?HttpClient $httpClient = null;

    /**
     * Fetches a valid OAuth2 access token, using the cache when possible.
     *
     * @throws \RuntimeException when the token request fails.
     */
    public function getAccessToken(): string
    {
        $cache = Craft::$app->getCache();
        $cached = $cache->get(self::TOKEN_CACHE_KEY);

        if ($cached !== false && is_string($cached) && $cached !== '') {
            return $cached;
        }

        $token = $this->fetchAccessToken();
        $cache->set(self::TOKEN_CACHE_KEY, $token, self::TOKEN_CACHE_DURATION);

        return $token;
    }

    /**
     * Returns all inventory layouts available for the configured credentials.
     *
     * Each item in the array has at minimum:
     *  - 'identifier' (string) — unique layout ID
     *  - 'name'       (string) — human-readable display name
     *  - 'type'       (string) — layout type slug
     *
     * @return array<int, array{identifier: string, name: string, type: string}>
     * @throws \RuntimeException when the API request fails.
     */
    public function getLayouts(): array
    {
        $cache = Craft::$app->getCache();
        $cached = $cache->get(self::LAYOUTS_CACHE_KEY);

        if ($cached !== false && is_array($cached)) {
            return $cached;
        }

        $layouts = $this->fetchLayouts();
        $cache->set(self::LAYOUTS_CACHE_KEY, $layouts, self::LAYOUTS_CACHE_DURATION);

        return $layouts;
    }

    /**
     * Invalidates all cached data for this plugin.
     *
     * Useful when the plugin settings are saved with new credentials.
     */
    public function invalidateCache(): void
    {
        $cache = Craft::$app->getCache();
        $cache->delete(self::TOKEN_CACHE_KEY);
        $cache->delete(self::LAYOUTS_CACHE_KEY);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Performs a Client Credentials grant against the Wink IAM server.
     *
     * @throws \RuntimeException on HTTP or JSON parse errors.
     */
    private function fetchAccessToken(): string
    {
        $settings = $this->getSettings();
        $url = $settings->getIamBaseUrl() . '/oauth2/token';

        try {
            $response = $this->getHttpClient()->post($url, [
                'form_params' => [
                    'grant_type'    => 'client_credentials',
                    'client_id'     => $settings->clientId,
                    'client_secret' => $settings->clientSecret,
                ],
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new \RuntimeException(
                'Wink: failed to fetch access token: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }

        $body = (string) $response->getBody();
        $data = Json::decodeIfJson($body);

        if (!is_array($data) || empty($data['access_token'])) {
            throw new \RuntimeException('Wink: unexpected token response: ' . $body);
        }

        return (string) $data['access_token'];
    }

    /**
     * Fetches the list of inventory layouts from the Wink API.
     *
     * @return array<int, array{identifier: string, name: string, type: string}>
     * @throws \RuntimeException on HTTP or JSON parse errors.
     */
    private function fetchLayouts(): array
    {
        $settings = $this->getSettings();
        $token = $this->getAccessToken();
        $url = $settings->getApiBaseUrl() . '/api/reference/layout-types';

        try {
            $response = $this->getHttpClient()->get($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept'        => 'application/json',
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new \RuntimeException(
                'Wink: failed to fetch layouts: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }

        $body = (string) $response->getBody();
        $data = Json::decodeIfJson($body);

        if (!is_array($data)) {
            throw new \RuntimeException('Wink: unexpected layouts response: ' . $body);
        }

        return $this->normaliseLayouts($data);
    }

    /**
     * Normalises a raw API payload into the expected layout shape.
     *
     * @param  array<mixed> $raw
     * @return array<int, array{identifier: string, name: string, type: string}>
     */
    private function normaliseLayouts(array $raw): array
    {
        $result = [];

        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }

            $result[] = [
                'identifier' => (string) ($item['identifier'] ?? $item['id'] ?? ''),
                'name'       => (string) ($item['name'] ?? $item['label'] ?? ''),
                'type'       => (string) ($item['type'] ?? $item['layoutType'] ?? ''),
            ];
        }

        return $result;
    }

    /**
     * Returns (and lazily initialises) the shared Guzzle HTTP client.
     */
    private function getHttpClient(): HttpClient
    {
        if ($this->httpClient === null) {
            $this->httpClient = Craft::createGuzzleClient([
                'timeout'         => 10,
                'connect_timeout' => 5,
            ]);
        }

        return $this->httpClient;
    }

    /**
     * Returns the validated plugin settings.
     */
    private function getSettings(): Settings
    {
        /** @var Settings $settings */
        $settings = Plugin::getInstance()->getSettings();
        return $settings;
    }
}
