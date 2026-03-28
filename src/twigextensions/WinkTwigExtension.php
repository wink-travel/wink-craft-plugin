<?php

declare(strict_types=1);

namespace wink\craftplugin\twigextensions;

use Craft;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use wink\craftplugin\models\Settings;
use wink\craftplugin\Plugin;

/**
 * WinkTwigExtension registers all Twig functions exposed by the Wink plugin.
 *
 * Functions:
 *   winkAppLoader()                  → <wink-app-loader client-id="...">
 *   winkContent(layout, id)          → <wink-content-loader layout="..." id="...">
 *   winkLookup()                     → <wink-lookup>
 *   winkSearch()                     → <wink-search-button>
 *   winkAccount()                    → <wink-account-button>
 *   winkItinerary()                  → <wink-itinerary-button>
 *   winkShoppingCart()               → <wink-shopping-cart-button>
 *
 * The `winkAppLoader()` function uses an internal flag to ensure the
 * `<wink-app-loader>` wrapper element is only rendered once per page,
 * even if called multiple times in a template.
 */
class WinkTwigExtension extends AbstractExtension
{
    /** Tracks whether winkAppLoader() has already been rendered this request. */
    private bool $appLoaderRendered = false;

    /**
     * @inheritdoc
     */
    public function getFunctions(): array
    {
        $safe = ['is_safe' => ['html']];

        return [
            new TwigFunction('winkAppLoader',     [$this, 'renderAppLoader'], $safe),
            new TwigFunction('winkContent',       [$this, 'renderContent'], $safe),
            new TwigFunction('winkLookup',        [$this, 'renderLookup'], $safe),
            new TwigFunction('winkSearch',        [$this, 'renderSearch'], $safe),
            new TwigFunction('winkAccount',       [$this, 'renderAccount'], $safe),
            new TwigFunction('winkItinerary',     [$this, 'renderItinerary'], $safe),
            new TwigFunction('winkShoppingCart',  [$this, 'renderShoppingCart'], $safe),
        ];
    }

    // -------------------------------------------------------------------------
    // Twig function implementations
    // -------------------------------------------------------------------------

    /**
     * Renders the `<wink-app-loader>` wrapper element.
     *
     * Must be called once per page — usually in the base layout template.
     * Subsequent calls in the same request return an empty string.
     *
     * @param array<string, string> $attributes Optional extra HTML attributes.
     */
    public function renderAppLoader(array $attributes = []): string
    {
        if ($this->appLoaderRendered) {
            return '';
        }

        $clientId = $this->getClientId();

        if ($clientId === '') {
            return '<!-- Wink: client-id not configured -->';
        }

        $this->appLoaderRendered = true;

        $attrs = array_merge(['client-id' => $clientId], $attributes);

        return '<wink-app-loader ' . $this->buildAttributes($attrs) . '></wink-app-loader>';
    }

    /**
     * Renders a `<wink-content-loader>` element.
     *
     * @param string $layout The layout type slug (e.g. "GRID", "CAROUSEL").
     * @param string $id     The inventory item identifier.
     * @param array<string, string> $attributes Optional extra HTML attributes.
     */
    public function renderContent(string $layout, string $id, array $attributes = []): string
    {
        if ($layout === '' || $id === '') {
            return '<!-- Wink: winkContent() requires a layout and id -->';
        }

        $attrs = array_merge(
            ['layout' => $layout, 'id' => $id],
            $attributes
        );

        return '<wink-content-loader ' . $this->buildAttributes($attrs) . '></wink-content-loader>';
    }

    /**
     * Renders a `<wink-lookup>` element.
     *
     * @param array<string, string> $attributes Optional extra HTML attributes.
     */
    public function renderLookup(array $attributes = []): string
    {
        return '<wink-lookup' . $this->buildAttributesString($attributes) . '></wink-lookup>';
    }

    /**
     * Renders a `<wink-search-button>` element.
     *
     * @param array<string, string> $attributes Optional extra HTML attributes.
     */
    public function renderSearch(array $attributes = []): string
    {
        return '<wink-search-button' . $this->buildAttributesString($attributes) . '></wink-search-button>';
    }

    /**
     * Renders a `<wink-account-button>` element.
     *
     * @param array<string, string> $attributes Optional extra HTML attributes.
     */
    public function renderAccount(array $attributes = []): string
    {
        return '<wink-account-button' . $this->buildAttributesString($attributes) . '></wink-account-button>';
    }

    /**
     * Renders a `<wink-itinerary-button>` element.
     *
     * @param array<string, string> $attributes Optional extra HTML attributes.
     */
    public function renderItinerary(array $attributes = []): string
    {
        return '<wink-itinerary-button' . $this->buildAttributesString($attributes) . '></wink-itinerary-button>';
    }

    /**
     * Renders a `<wink-shopping-cart-button>` element.
     *
     * @param array<string, string> $attributes Optional extra HTML attributes.
     */
    public function renderShoppingCart(array $attributes = []): string
    {
        return '<wink-shopping-cart-button' . $this->buildAttributesString($attributes) . '></wink-shopping-cart-button>';
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Returns the configured Client ID, or an empty string when not set.
     */
    private function getClientId(): string
    {
        $plugin = Plugin::getInstance();

        if ($plugin === null) {
            return '';
        }

        /** @var Settings $settings */
        $settings = $plugin->getSettings();

        return $settings->clientId;
    }

    /**
     * Builds an HTML attribute string from a key/value map, with a leading
     * space when the map is non-empty.
     *
     * @param array<string, string> $attributes
     */
    private function buildAttributesString(array $attributes): string
    {
        if ($attributes === []) {
            return '';
        }

        return ' ' . $this->buildAttributes($attributes);
    }

    /**
     * Converts a key/value map into an HTML attribute string.
     *
     * All values are HTML-escaped. Keys are lowercased.
     *
     * @param  array<string, string> $attributes
     */
    private function buildAttributes(array $attributes): string
    {
        $parts = [];

        foreach ($attributes as $key => $value) {
            $safeKey   = htmlspecialchars(strtolower($key), ENT_QUOTES, 'UTF-8');
            $safeValue = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            $parts[]   = $safeKey . '="' . $safeValue . '"';
        }

        return implode(' ', $parts);
    }
}
