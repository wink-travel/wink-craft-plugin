# Wink Travel — Craft CMS Plugin Changelog

All notable changes to this project will be documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## [Unreleased]

## [1.0.0] — 2026-03-28

### Added

- Initial release.
- Control Panel settings page for Client ID, Client Secret, and environment.
- Automatic CDN asset injection (`elements.js` + `styles.css`) on front-end page loads.
- Twig functions: `winkAppLoader()`, `winkContent()`, `winkLookup()`, `winkSearch()`,
  `winkAccount()`, `winkItinerary()`, `winkShoppingCart()`.
- Server-side OAuth2 Client Credentials token fetch with 55-minute Craft cache layer.
- Inventory layout list endpoint cached for 10 minutes.
- `WinkLayoutField` custom field type for picking a Wink layout from a dropdown.
- Layouts CP page with manual cache-flush button.
- Unit tests (WinkServiceTest, WinkTwigExtensionTest) and integration tests (WinkFieldTest)
  using Codeception.
