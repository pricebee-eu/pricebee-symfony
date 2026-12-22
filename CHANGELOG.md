# Changelog

## 1.5.0

- The client logs to the app's `logger` service, on the Monolog channel `pricebee`: each request at `debug`, refused requests at `warning`, server errors and no answer at `error`; `logging: false` turns it off. Needs `pricebee/pricebee-php` 1.8.

## 1.4.0

- Needs `pricebee/pricebee-php` 1.6: `me()`, visitor ids and click tracking (`search(visitorId:, trackClicks:)`, `searchClick()`), the search's `role`, and `searchInsights()` (per role too); README examples.

## 1.3.0

- The User-Agent names this bundle and Symfony's version (`pricebee-symfony/1.3.0 Symfony/7.4.27`), plus `pricebee.user_agent` for your own integration's name. Needs `pricebee/pricebee-php` 1.3.

## 1.2.0

- Needs `pricebee/pricebee-php` 1.2: `feeds()` lists your feeds with their recent imports.

## 1.1.0

- Needs `pricebee/pricebee-php` 1.1: `deactivateOffers()` and `activateOffers()` take offers off PriceBee at once and bring them back.

## 1.0.3

- `pricebee:status` works with the config from env vars: it crashed when `base_url` came from an empty `%env()%`, and reported an empty token env var as set.

## 1.0.2

- `pricebee.base_url`: call any PriceBee API, e.g. a local or staging one; wins over the site. `pricebee:status` shows the API address.
- No longer ships `config/reference.php` and `config/schema.json`, which Symfony generated during the package's own tests.

## 1.0.1

- `bin/console pricebee:status`: the site, whether the token and webhook secret are set (never their values), and the webhook route if imported.

## 1.0.0

- `PriceBeeBundle`: the `pricebee` config (token, site, webhook secret) and an autowirable `PriceBee\PriceBee` client.
- `POST /pricebee/webhook` (import `@PriceBeeBundle/config/routes.php`): checks the signature (the previous secret too while rotating), skips events already handled, and dispatches each event as itself (`TopPriceEntered`, `FeedFailed`, ...) and as `WebhookEventReceived`.
- Symfony 6.4, 7.4 and 8.1+.
