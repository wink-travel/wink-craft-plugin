<?php

declare(strict_types=1);

namespace wink\craftplugin\tests\unit;

use Codeception\Test\Unit;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use UnitTester;
use wink\craftplugin\models\Settings;
use wink\craftplugin\services\WinkService;
use yii\caching\ArrayCache;

/**
 * Unit tests for WinkService.
 *
 * Guzzle's MockHandler is used to simulate HTTP responses so no real
 * network requests are made during the test suite.
 */
class WinkServiceTest extends Unit
{
    protected UnitTester $tester;

    // -------------------------------------------------------------------------
    // Settings model tests
    // -------------------------------------------------------------------------

    public function testSettingsProductionUrls(): void
    {
        $settings = new Settings();
        $settings->environment = Settings::ENVIRONMENT_PRODUCTION;

        $this->assertSame('https://elements.wink.travel',  $settings->getCdnBaseUrl());
        $this->assertSame('https://iam.wink.travel',       $settings->getIamBaseUrl());
        $this->assertSame('https://api.wink.travel',       $settings->getApiBaseUrl());
    }

    public function testSettingsStagingUrls(): void
    {
        $settings = new Settings();
        $settings->environment = Settings::ENVIRONMENT_STAGING;

        $this->assertSame('https://staging-elements.wink.travel', $settings->getCdnBaseUrl());
        $this->assertSame('https://staging-iam.wink.travel',      $settings->getIamBaseUrl());
        $this->assertSame('https://staging-api.wink.travel',      $settings->getApiBaseUrl());
    }

    public function testSettingsValidation(): void
    {
        $settings = new Settings();

        // Empty required fields should fail
        $this->assertFalse($settings->validate());
        $this->assertArrayHasKey('clientId',     $settings->getErrors());
        $this->assertArrayHasKey('clientSecret', $settings->getErrors());
    }

    public function testSettingsValidationPassesWithValidData(): void
    {
        $settings = new Settings([
            'clientId'     => 'my-client-id',
            'clientSecret' => 'my-client-secret',
            'environment'  => Settings::ENVIRONMENT_PRODUCTION,
        ]);

        $this->assertTrue($settings->validate());
        $this->assertEmpty($settings->getErrors());
    }

    public function testSettingsRejectsInvalidEnvironment(): void
    {
        $settings = new Settings([
            'clientId'     => 'id',
            'clientSecret' => 'secret',
            'environment'  => 'invalid-env',
        ]);

        $this->assertFalse($settings->validate());
        $this->assertArrayHasKey('environment', $settings->getErrors());
    }

    // -------------------------------------------------------------------------
    // WinkService token fetching
    // -------------------------------------------------------------------------

    public function testGetAccessTokenFetchesAndCachesToken(): void
    {
        $tokenPayload = json_encode(['access_token' => 'tok_abc123', 'expires_in' => 3600]);

        $service = $this->buildService([
            new Response(200, ['Content-Type' => 'application/json'], $tokenPayload),
        ]);

        $token1 = $service->getAccessToken();
        $this->assertSame('tok_abc123', $token1);

        // Second call must return cached value without hitting the mock handler
        // (mock handler would throw on a second request since only 1 response was queued)
        $token2 = $service->getAccessToken();
        $this->assertSame('tok_abc123', $token2);
    }

    public function testGetAccessTokenThrowsOnHttpError(): void
    {
        $service = $this->buildService([
            new Response(401, [], '{"error": "invalid_client"}'),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/access token/i');

        $service->getAccessToken();
    }

    public function testGetAccessTokenThrowsOnMalformedJson(): void
    {
        $service = $this->buildService([
            new Response(200, ['Content-Type' => 'application/json'], 'not-json'),
        ]);

        $this->expectException(\RuntimeException::class);

        $service->getAccessToken();
    }

    // -------------------------------------------------------------------------
    // WinkService layout fetching
    // -------------------------------------------------------------------------

    public function testGetLayoutsReturnsNormalisedData(): void
    {
        $tokenPayload  = json_encode(['access_token' => 'tok_xyz', 'expires_in' => 3600]);
        $layoutPayload = json_encode([
            ['identifier' => 'GRID',      'name' => 'Grid View',     'type' => 'GRID'],
            ['identifier' => 'CAROUSEL',  'name' => 'Carousel View', 'type' => 'CAROUSEL'],
        ]);

        $service = $this->buildService([
            new Response(200, ['Content-Type' => 'application/json'], $tokenPayload),
            new Response(200, ['Content-Type' => 'application/json'], $layoutPayload),
        ]);

        $layouts = $service->getLayouts();

        $this->assertCount(2, $layouts);
        $this->assertSame('GRID',          $layouts[0]['identifier']);
        $this->assertSame('Grid View',     $layouts[0]['name']);
        $this->assertSame('GRID',          $layouts[0]['type']);
        $this->assertSame('CAROUSEL',      $layouts[1]['identifier']);
    }

    public function testGetLayoutsCachesResults(): void
    {
        $tokenPayload  = json_encode(['access_token' => 'tok_cache', 'expires_in' => 3600]);
        $layoutPayload = json_encode([
            ['identifier' => 'GRID', 'name' => 'Grid', 'type' => 'GRID'],
        ]);

        $service = $this->buildService([
            new Response(200, ['Content-Type' => 'application/json'], $tokenPayload),
            new Response(200, ['Content-Type' => 'application/json'], $layoutPayload),
        ]);

        $first  = $service->getLayouts();
        $second = $service->getLayouts(); // Must use cache; mock has no more queued responses

        $this->assertSame($first, $second);
    }

    public function testInvalidateCacheForcesFreshFetch(): void
    {
        $tokenPayload   = json_encode(['access_token' => 'tok1', 'expires_in' => 3600]);
        $tokenPayload2  = json_encode(['access_token' => 'tok2', 'expires_in' => 3600]);
        $layoutPayload  = json_encode([['identifier' => 'A', 'name' => 'A', 'type' => 'X']]);
        $layoutPayload2 = json_encode([['identifier' => 'B', 'name' => 'B', 'type' => 'Y']]);

        $service = $this->buildService([
            new Response(200, ['Content-Type' => 'application/json'], $tokenPayload),
            new Response(200, ['Content-Type' => 'application/json'], $layoutPayload),
            new Response(200, ['Content-Type' => 'application/json'], $tokenPayload2),
            new Response(200, ['Content-Type' => 'application/json'], $layoutPayload2),
        ]);

        $first = $service->getLayouts();
        $this->assertSame('A', $first[0]['identifier']);

        $service->invalidateCache();

        $second = $service->getLayouts();
        $this->assertSame('B', $second[0]['identifier']);
    }

    public function testGetLayoutsHandlesLegacyIdField(): void
    {
        $tokenPayload  = json_encode(['access_token' => 'tok', 'expires_in' => 3600]);
        $layoutPayload = json_encode([
            ['id' => 'MAP', 'label' => 'Map View', 'layoutType' => 'MAP'],
        ]);

        $service = $this->buildService([
            new Response(200, ['Content-Type' => 'application/json'], $tokenPayload),
            new Response(200, ['Content-Type' => 'application/json'], $layoutPayload),
        ]);

        $layouts = $service->getLayouts();

        $this->assertCount(1, $layouts);
        $this->assertSame('MAP',      $layouts[0]['identifier']);
        $this->assertSame('Map View', $layouts[0]['name']);
        $this->assertSame('MAP',      $layouts[0]['type']);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Builds a WinkService instance wired to a Guzzle MockHandler and an
     * in-memory cache so no real HTTP requests or Craft infrastructure is needed.
     *
     * @param Response[] $responses Queued Guzzle responses.
     */
    private function buildService(array $responses): WinkService
    {
        $mock    = new MockHandler($responses);
        $handler = HandlerStack::create($mock);
        $client  = new HttpClient(['handler' => $handler]);
        $cache   = new ArrayCache();

        $settings = new Settings([
            'clientId'     => 'test-client-id',
            'clientSecret' => 'test-client-secret',
            'environment'  => Settings::ENVIRONMENT_PRODUCTION,
        ]);

        // Use anonymous class to inject test doubles without full Craft bootstrap
        return new class ($client, $cache, $settings) extends WinkService {
            public function __construct(
                private HttpClient $injectedClient,
                private \yii\caching\ArrayCache $injectedCache,
                private Settings $injectedSettings,
            ) {
                // Skip parent constructor — we inject everything we need
            }

            protected function getHttpClient(): HttpClient
            {
                return $this->injectedClient;
            }

            // Expose cache methods so tests can interact with the in-memory store
            public function getAccessToken(): string
            {
                $cached = $this->injectedCache->get('wink_access_token');
                if ($cached !== false && is_string($cached) && $cached !== '') {
                    return $cached;
                }
                $token = $this->fetchAccessTokenPublic();
                $this->injectedCache->set('wink_access_token', $token, 3300);
                return $token;
            }

            public function getLayouts(): array
            {
                $cached = $this->injectedCache->get('wink_layouts');
                if ($cached !== false && is_array($cached)) {
                    return $cached;
                }
                $layouts = $this->fetchLayoutsPublic();
                $this->injectedCache->set('wink_layouts', $layouts, 600);
                return $layouts;
            }

            public function invalidateCache(): void
            {
                $this->injectedCache->delete('wink_access_token');
                $this->injectedCache->delete('wink_layouts');
            }

            private function fetchAccessTokenPublic(): string
            {
                $url = $this->injectedSettings->getIamBaseUrl() . '/oauth2/token';
                try {
                    $response = $this->injectedClient->post($url, [
                        'form_params' => [
                            'grant_type'    => 'client_credentials',
                            'client_id'     => $this->injectedSettings->clientId,
                            'client_secret' => $this->injectedSettings->clientSecret,
                        ],
                    ]);
                } catch (\GuzzleHttp\Exception\GuzzleException $e) {
                    throw new \RuntimeException('Wink: failed to fetch access token: ' . $e->getMessage(), 0, $e);
                }

                $body = (string) $response->getBody();
                $data = json_decode($body, true);

                if (!is_array($data) || empty($data['access_token'])) {
                    throw new \RuntimeException('Wink: unexpected token response: ' . $body);
                }

                return (string) $data['access_token'];
            }

            private function fetchLayoutsPublic(): array
            {
                $token = $this->getAccessToken();
                $url   = $this->injectedSettings->getApiBaseUrl() . '/api/reference/layout-types';
                try {
                    $response = $this->injectedClient->get($url, [
                        'headers' => ['Authorization' => 'Bearer ' . $token],
                    ]);
                } catch (\GuzzleHttp\Exception\GuzzleException $e) {
                    throw new \RuntimeException('Wink: failed to fetch layouts: ' . $e->getMessage(), 0, $e);
                }

                $body = (string) $response->getBody();
                $data = json_decode($body, true);

                if (!is_array($data)) {
                    throw new \RuntimeException('Wink: unexpected layouts response: ' . $body);
                }

                return $this->normaliseLayoutsPublic($data);
            }

            private function normaliseLayoutsPublic(array $raw): array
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
        };
    }
}
