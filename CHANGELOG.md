# Changelog

## 1.0.0

- `PriceBeeBundle`: the `pricebee` config (token, site, webhook secret) and an autowirable `PriceBee\PriceBee` client.
- `POST /pricebee/webhook` (import `@PriceBeeBundle/config/routes.php`): checks the signature (the previous secret too while rotating), skips events already handled, and dispatches each event as itself (`TopPriceEntered`, `FeedFailed`, ...) and as `WebhookEventReceived`.
- Symfony 6.4, 7.4 and 8.1+.
