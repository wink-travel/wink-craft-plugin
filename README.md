# Wink Travel — Craft CMS Plugin

Integrates [Wink Travel](https://wink.travel) web components (`elements.wink.travel`) into Craft CMS 5 sites.

## Features

- Control Panel settings page (Client ID, Client Secret, Environment).
- Automatic CDN asset injection (`elements.js` + `styles.css`) on every front-end page.
- Twig functions for every Wink web component.
- Server-side OAuth2 token fetch cached via Craft's cache layer.
- Inventory layout list fetched from the Wink API and cached.
- `Wink Layout` custom field type — lets editors pick a layout from a dropdown.

---

## Requirements

| Dependency | Version |
|------------|---------|
| PHP        | 8.1+    |
| Craft CMS  | 5.x     |

---

## Installation

### Via Composer (recommended)

```bash
composer require wink2travel/craft-wink
```

Then enable the plugin in the Control Panel under **Settings → Plugins**, or via the CLI:

```bash
php craft plugin/install wink
```

### Development install (from source)

```bash
# Inside your Craft project
composer config repositories.wink '{"type":"path","url":"/path/to/wink-craft-plugin"}'
composer require wink2travel/craft-wink:@dev
php craft plugin/install wink
```

---

## Configuration

1. Go to **Settings → Plugins → Wink Travel** (or navigate to `/admin/settings/plugins/wink`).
2. Enter your **Client ID** and **Client Secret** from the [Wink Travel developer portal](https://developer.wink.travel).
3. Select the target **Environment** (`Production` or `Staging`).
4. Click **Save**.

The plugin immediately validates the credentials and caches an access token for 55 minutes.

---

## Twig Usage

### Base layout — inject the app loader once per page

Place this tag once in your base `_layout.twig`, typically just before `</body>`:

```twig
{# Renders <wink-app-loader client-id="..."> — only outputs once per page #}
{{ winkAppLoader() }}
```

You can pass additional HTML attributes:

```twig
{{ winkAppLoader({ 'data-locale': 'en-US' }) }}
```

### Display a content block

```twig
{# <wink-content-loader layout="GRID" id="hotel-abc-123"> #}
{{ winkContent('GRID', entry.winkLayoutId) }}
```

### Search & navigation buttons

```twig
{{ winkLookup() }}         {# <wink-lookup> #}
{{ winkSearch() }}         {# <wink-search-button> #}
{{ winkAccount() }}        {# <wink-account-button> #}
{{ winkItinerary() }}      {# <wink-itinerary-button> #}
{{ winkShoppingCart() }}   {# <wink-shopping-cart-button> #}
```

All functions accept an optional `attributes` array as the last argument:

```twig
{{ winkSearch({ class: 'my-custom-class', 'data-label': 'Find hotels' }) }}
```

### Wink Layout field

1. Create a new field of type **Wink Layout**.
2. Attach it to your entry type.
3. Use the stored value in templates:

```twig
{% if entry.winkLayout %}
    {{ winkContent(entry.winkLayout, entry.id) }}
{% endif %}
```

---

## CDN URLs

| Environment | JS                                              | CSS                                              |
|-------------|------------------------------------------------|--------------------------------------------------|
| Production  | `https://elements.wink.travel/elements.js`     | `https://elements.wink.travel/styles.css`        |
| Staging     | `https://staging-elements.wink.travel/elements.js` | `https://staging-elements.wink.travel/styles.css` |

Both assets are injected automatically — you do not need to add `<script>` or `<link>` tags manually.

---

## Developer Setup (DDEV)

The recommended local environment is [DDEV](https://ddev.com).

```bash
# 1. Create a new Craft project
composer create-project craftcms/craft my-craft-site
cd my-craft-site

# 2. Configure DDEV
ddev config --project-type=craftcms --docroot=web --php-version=8.2
ddev start

# 3. Install Craft
ddev craft setup

# 4. Install the plugin (path repository for development)
ddev composer config repositories.wink \
  '{"type":"path","url":"/path/to/wink-craft-plugin"}'
ddev composer require wink2travel/craft-wink:@dev
ddev craft plugin/install wink
```

### Alternative: Nitro

```bash
nitro add my-craft-site
cd my-craft-site
nitro composer require wink2travel/craft-wink
php craft plugin/install wink
```

---

## Running Tests

Install development dependencies:

```bash
composer install
```

Generate Codeception actors:

```bash
vendor/bin/codecept build
```

Run the unit suite (no Craft application required):

```bash
vendor/bin/codecept run unit
```

Run the integration suite (requires a bootstrapped Craft application — see `tests/_bootstrap.php`):

```bash
CRAFT_TESTS_PATH=/path/to/craft/project vendor/bin/codecept run integration
```

Run all suites:

```bash
vendor/bin/codecept run
```

Run with coverage (requires Xdebug or PCOV):

```bash
vendor/bin/codecept run --coverage --coverage-html tests/_output/coverage
```

---

## Architecture

```
src/
├── Plugin.php                     — Plugin bootstrap, asset injection, event wiring
├── models/
│   └── Settings.php               — Client ID, Client Secret, environment; URL helpers
├── controllers/
│   ├── SettingsController.php     — CP settings form (GET + POST)
│   └── LayoutsController.php      — Layout list (JSON + HTML) + cache flush
├── services/
│   └── WinkService.php            — OAuth2 token fetch, layout API, Craft cache layer
├── twigextensions/
│   └── WinkTwigExtension.php      — All Twig functions; once-per-page app loader guard
├── fields/
│   └── WinkLayoutField.php        — Custom field type; normalisation + dropdown input
└── templates/
    ├── settings.twig              — Native plugin settings page (used by Craft core)
    ├── _cp/
    │   ├── index.twig             — Full CP settings page
    │   └── layouts.twig           — Layout list + cache flush
    └── fields/
        └── wink-layout-field.twig — Field input HTML
```

---

## Submitting to the Craft Plugin Store

1. Ensure `composer.json` contains correct `extra.handle`, `extra.name`, `extra.developer`, `extra.developerUrl`, `extra.description`, `extra.documentationUrl`, and `extra.changelogUrl`.
2. Add a 500×500 icon at `src/icon.svg`.
3. Push to a public GitHub repository named `craft-wink` under the `wink2travel` organisation.
4. Sign in at [plugins.craftcms.com](https://plugins.craftcms.com) with your Craft ID.
5. Click **Add a Plugin** and enter the Packagist package name (`wink2travel/craft-wink`).
6. Complete the store listing (screenshots, category, pricing).
7. Submit for review.

Refer to the official [Craft Plugin Store submission guide](https://craftcms.com/docs/5.x/extend/plugin-store.html) for full requirements.

---

## License

MIT — see [LICENSE](LICENSE) for details.
