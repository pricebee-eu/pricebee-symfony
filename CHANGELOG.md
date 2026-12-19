# Changelog

## 1.0.2

- `pricebee.base_url`: call any PriceBee API, e.g. a local or staging one; wins over the site. `pricebee:status` shows the API address.
- No longer ships `config/reference.php` and `config/schema.json`, which Symfony generated during the package's own tests.

## 1.0.1

- `bin/console pricebee:status`: the site, whether the token and webhook secret are set (never their values), and the webhook route if imported.

## 1.0.0

- `PriceBeeBundle`: the `pricebee` config (token, site, webhook secret) and an autowirable `PriceBee\PriceBee` client.
- `POST /pricebee/webhook` (import `@PriceBeeBundle/config/routes.php`): checks the signature (the previous secret too while rotating), skips events already handled, and dispatches each event as itself (`TopPriceEntered`, `FeedFailed`, ...) and as `WebhookEventReceived`.
- Symfony 6.4, 7.4 and 8.1+.
