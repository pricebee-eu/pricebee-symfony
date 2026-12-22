# PriceBee for Symfony

Symfony bundle for the PriceBee Shop API, for shops listed on PriceBee
([pricebee.lt](https://pricebee.lt), [pricebee.lv](https://pricebee.lv),
[pricebee.ee](https://pricebee.ee), [pricebee.es](https://pricebee.es)): put PriceBee's search in
your site's search box, see how your products are priced across the market, and get PriceBee's
webhooks as Symfony events.

Built on [`pricebee/pricebee-php`](https://github.com/pricebee-eu/pricebee-php); its README covers
everything the client returns. Symfony 6.4, 7.4 or 8.1 and later.

```bash
composer require pricebee/pricebee-symfony
```

## Setup

Enable the bundle in `config/bundles.php` (Symfony Flex may do it for you):

```php
return [
    // ...
    PriceBee\Symfony\PriceBeeBundle::class => ['all' => true],
];
```

Create a token for your shop on the PriceBee partner panel's **API** page, put it in `.env.local`,
and configure the bundle in `config/packages/pricebee.yaml`:

```yaml
pricebee:
    token: '%env(PRICEBEE_TOKEN)%'
    site: lt   # your country's site: lt, lv, ee or es; links in the answers point to it
```

To call another PriceBee, e.g. a local or staging one, set the API's full base URL; it wins over
the site:

```yaml
when@dev:
    pricebee:
        base_url: 'http://pricebee.test/api/v1/shop'
```

The client logs to your app's `logger` service, on its own Monolog channel `pricebee`: each request
at `debug` (method, path, status, duration, a search's `search_id`), refused requests at `warning`,
server errors and no answer at `error`. Never the token, and a visitor's search text only at
`debug`. Route or quieten the channel in `monolog.yaml` like any other, e.g. a file of its own:

```yaml
monolog:
    channels: ['pricebee']
    handlers:
        pricebee:
            type: stream
            path: '%kernel.logs_dir%/pricebee.log'
            channels: ['pricebee']
```

`logging: false` turns it off.

To check the setup, including the API address it calls (the token and secret are never shown):

```bash
bin/console pricebee:status
```

## Search and market prices

Type-hint `PriceBee\PriceBee` and Symfony injects the configured client:

```php
use PriceBee\PriceBee;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class SearchController
{
    public function __invoke(Request $request, PriceBee $pricebee): Response
    {
        $results = $pricebee->search((string) $request->query->get('q'), perPage: 20);

        foreach ($results as $result) {
            // $result->externalId is the id from your feed: look the product up in your own catalogue
        }
        // ...
    }
}
```

`$pricebee->allMarketPrices()` goes through your products with the market's prices.

Your feeds and how their recent imports went (a token allowed **Feed status**):

```php
foreach ($pricebee->feeds() as $feed) {
    $feed->lastImport()?->succeeded(); // and ->reason, ->error, ->offersRead, ...
}
```

Who the token is and the searches left this month (free, any token):

```php
$me = $pricebee->me();
$me->can('search:read');
echo $me->shopTitle, ': ', $me->searchesLeft(), ' searches left';
```

Tell one visitor's searches from another's, and report the results they open (from your server, never
the browser: the token must stay secret). Clicks are free:

```php
$results = $pricebee->search($q, visitorId: \PriceBee\PriceBee::visitorId($request->getSession()->getId(), $secret), trackClicks: true);
// keep $results->searchId with the page; when a visitor opens a result:
$pricebee->searchClick($searchId, $result->externalId, position: 1);
```

What your visitors searched and clicked over the last 30 days (up to 90): the top queries, the ones
that found nothing and the ones nobody clicked:

```php
foreach ($pricebee->searchInsights(30)->foundNothing as $stats) {
    echo $stats->query, ': ', $stats->searches, PHP_EOL;
}
```

When an offer sells out, take it off PriceBee at once instead of waiting for your next feed import
(a token allowed **Offer availability**, free on every plan):

```php
$pricebee->deactivateOffers(['SKU-4471'], holdHours: 6); // stays down 6 hours even if your feed still lists it
$pricebee->activateOffers(['SKU-4471']);                 // back in stock
```
 Errors are
exceptions: see the client's README.

## Webhooks

Add the webhook's secret from the partner panel's **Webhooks** page to the config:

```yaml
pricebee:
    token: '%env(PRICEBEE_TOKEN)%'
    webhook:
        secret: '%env(PRICEBEE_WEBHOOK_SECRET)%'
```

import the route in `config/routes/pricebee.yaml`:

```yaml
pricebee:
    resource: '@PriceBeeBundle/config/routes.php'
```

and give PriceBee your URL, `https://your-shop.example/pricebee/webhook`. (A `prefix:` on the
import moves it.) If your firewall covers that path, let it through: deliveries are signed, not
logged in.

The route checks each delivery's signature (400 if it isn't from PriceBee), skips events it has
already handled, and dispatches every event twice: as itself, for listeners of one type, and as
`WebhookEventReceived`, for listeners of all of them.

```php
use PriceBee\Symfony\Event\WebhookEventReceived;
use PriceBee\Webhooks\Events\FeedFailed;
use PriceBee\Webhooks\Events\TopPriceEntered;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class PriceBeeListener
{
    #[AsEventListener]
    public function onTopPriceEntered(TopPriceEntered $event): void
    {
        // $event->productTitle(), $event->rank(), $event->externalId(), $event->top()
    }

    #[AsEventListener]
    public function onFeedFailed(FeedFailed $event): void
    {
        // $event->reason(), $event->error()
    }

    #[AsEventListener]
    public function onAnyEvent(WebhookEventReceived $received): void
    {
        // $received->event->type, $received->event->data
    }
}
```

PriceBee waits 5 seconds for an answer. Anything slow belongs in a Messenger message, dispatched
from the listener.

If a listener throws, the route answers 500 and PriceBee retries the delivery later. The events
handled before the failure are skipped then; the rest run again. Handled event ids are kept in the
`cache.app` pool for a day (`pricebee.webhook.remember_events_for`, `pricebee.webhook.cache`).

**Rotating the secret:** PriceBee signs with the old secret too for 24 hours. Set the new one as
`secret` and the old one as `previous_secret`, and drop the old one after a day.

## All options

```yaml
pricebee:
    token: ~                       # the shop's API token
    site: lt                       # lt, lv, ee or es
    base_url: ~                    # the API's full base URL instead (local, staging)
    timeout: 10                    # seconds per request
    user_agent: ~                  # your integration's name, e.g. my-shop-sync/2.1 (added to the User-Agent)
    logging: true                  # log requests to the logger service, Monolog channel pricebee
    webhook:
        secret: ~                  # the webhook's secret
        previous_secret: ~         # while rotating
        remember_events_for: 86400 # seconds; 0 to handle every delivery
        cache: cache.app           # the cache pool for that
```

## Development

```bash
composer install
vendor/bin/phpunit
```

## License

MIT
