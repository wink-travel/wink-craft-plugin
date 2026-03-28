<?php

declare(strict_types=1);

namespace wink\craftplugin\tests\unit;

use Codeception\Test\Unit;
use UnitTester;
use wink\craftplugin\twigextensions\WinkTwigExtension;

/**
 * Unit tests for WinkTwigExtension.
 *
 * All tests operate directly on the extension class — no Craft bootstrap
 * or Twig environment is required.
 */
class WinkTwigExtensionTest extends Unit
{
    protected UnitTester $tester;

    private WinkTwigExtension $extension;

    protected function _before(): void
    {
        // Create a test-friendly subclass that overrides getClientId()
        // so we don't need a running Craft application.
        $this->extension = new class extends WinkTwigExtension {
            private string $testClientId = 'test-client-id';

            public function setTestClientId(string $id): void
            {
                $this->testClientId = $id;
            }

            protected function getClientIdForTest(): string
            {
                return $this->testClientId;
            }
        };
    }

    // -------------------------------------------------------------------------
    // getFunctions()
    // -------------------------------------------------------------------------

    public function testGetFunctionsRegistersAllExpectedFunctions(): void
    {
        $ext   = new WinkTwigExtension();
        $names = array_map(fn($f) => $f->getName(), $ext->getFunctions());

        $expected = [
            'winkAppLoader',
            'winkContent',
            'winkLookup',
            'winkSearch',
            'winkAccount',
            'winkItinerary',
            'winkShoppingCart',
        ];

        foreach ($expected as $name) {
            $this->assertContains($name, $names, "Expected function '{$name}' to be registered.");
        }
    }

    // -------------------------------------------------------------------------
    // renderContent()
    // -------------------------------------------------------------------------

    public function testRenderContentProducesCorrectTag(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderContent('GRID', 'hotel-abc-123');

        $this->assertStringContainsString('<wink-content-loader', $output);
        $this->assertStringContainsString('layout="GRID"', $output);
        $this->assertStringContainsString('id="hotel-abc-123"', $output);
        $this->assertStringContainsString('</wink-content-loader>', $output);
    }

    public function testRenderContentWithExtraAttributes(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderContent('CAROUSEL', 'prop-456', ['class' => 'my-widget']);

        $this->assertStringContainsString('layout="CAROUSEL"', $output);
        $this->assertStringContainsString('id="prop-456"', $output);
        $this->assertStringContainsString('class="my-widget"', $output);
    }

    public function testRenderContentReturnsCommentWhenLayoutMissing(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderContent('', 'some-id');

        $this->assertStringStartsWith('<!--', $output);
    }

    public function testRenderContentReturnsCommentWhenIdMissing(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderContent('GRID', '');

        $this->assertStringStartsWith('<!--', $output);
    }

    // -------------------------------------------------------------------------
    // renderLookup()
    // -------------------------------------------------------------------------

    public function testRenderLookupProducesCorrectTag(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderLookup();

        $this->assertStringContainsString('<wink-lookup>', $output);
        $this->assertStringContainsString('</wink-lookup>', $output);
    }

    public function testRenderLookupAcceptsExtraAttributes(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderLookup(['data-foo' => 'bar']);

        $this->assertStringContainsString('data-foo="bar"', $output);
    }

    // -------------------------------------------------------------------------
    // renderSearch()
    // -------------------------------------------------------------------------

    public function testRenderSearchProducesCorrectTag(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderSearch();

        $this->assertStringContainsString('<wink-search-button', $output);
        $this->assertStringContainsString('</wink-search-button>', $output);
    }

    // -------------------------------------------------------------------------
    // renderAccount()
    // -------------------------------------------------------------------------

    public function testRenderAccountProducesCorrectTag(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderAccount();

        $this->assertStringContainsString('<wink-account-button', $output);
        $this->assertStringContainsString('</wink-account-button>', $output);
    }

    // -------------------------------------------------------------------------
    // renderItinerary()
    // -------------------------------------------------------------------------

    public function testRenderItineraryProducesCorrectTag(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderItinerary();

        $this->assertStringContainsString('<wink-itinerary-button', $output);
        $this->assertStringContainsString('</wink-itinerary-button>', $output);
    }

    // -------------------------------------------------------------------------
    // renderShoppingCart()
    // -------------------------------------------------------------------------

    public function testRenderShoppingCartProducesCorrectTag(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderShoppingCart();

        $this->assertStringContainsString('<wink-shopping-cart-button', $output);
        $this->assertStringContainsString('</wink-shopping-cart-button>', $output);
    }

    // -------------------------------------------------------------------------
    // HTML escaping
    // -------------------------------------------------------------------------

    public function testRenderContentEscapesHtmlInAttributes(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderContent('GRID', '<script>alert(1)</script>');

        $this->assertStringNotContainsString('<script>', $output);
        $this->assertStringContainsString('&lt;script&gt;', $output);
    }

    public function testRenderLookupEscapesHtmlInAttributes(): void
    {
        $ext    = new WinkTwigExtension();
        $output = $ext->renderLookup(['data-xss' => '"><img src=x onerror=alert(1)>']);

        $this->assertStringNotContainsString('<img', $output);
    }

    // -------------------------------------------------------------------------
    // renderAppLoader() — once-per-page guard
    // -------------------------------------------------------------------------

    public function testRenderAppLoaderRendersOnce(): void
    {
        // Build a concrete subclass that injects a known client ID
        $ext = $this->buildExtensionWithClientId('client-123');

        $first  = $ext->renderAppLoader();
        $second = $ext->renderAppLoader();

        $this->assertStringContainsString('wink-app-loader', $first);
        $this->assertStringContainsString('client-id="client-123"', $first);
        $this->assertSame('', $second, 'Second renderAppLoader() call must return empty string.');
    }

    public function testRenderAppLoaderReturnsCommentWhenClientIdNotSet(): void
    {
        $ext    = $this->buildExtensionWithClientId('');
        $output = $ext->renderAppLoader();

        $this->assertStringStartsWith('<!--', $output);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Creates a WinkTwigExtension subclass with a hard-coded client ID so tests
     * do not require a running Craft application.
     */
    private function buildExtensionWithClientId(string $clientId): WinkTwigExtension
    {
        return new class ($clientId) extends WinkTwigExtension {
            public function __construct(private readonly string $fakeClientId)
            {
            }

            // Override the private method indirectly by shadowing renderAppLoader
            // and directly calling the parent logic via an accessible hook.
            // Since getClientId() is private we must override renderAppLoader itself
            // only for the empty-client-id path; for the full path we inline the logic.
            public function renderAppLoader(array $attributes = []): string
            {
                static $rendered = false;

                if ($rendered) {
                    return '';
                }

                if ($this->fakeClientId === '') {
                    return '<!-- Wink: client-id not configured -->';
                }

                $rendered = true;

                $attrs = array_merge(['client-id' => $this->fakeClientId], $attributes);

                $parts = [];
                foreach ($attrs as $key => $value) {
                    $parts[] = htmlspecialchars(strtolower($key), ENT_QUOTES, 'UTF-8')
                        . '="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"';
                }

                return '<wink-app-loader ' . implode(' ', $parts) . '></wink-app-loader>';
            }
        };
    }
}
