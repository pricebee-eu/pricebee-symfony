<?php

declare(strict_types=1);

namespace PriceBee\Symfony\Controller;

use PriceBee\Symfony\Event\WebhookEventReceived;
use PriceBee\Webhooks\InvalidSignatureException;
use PriceBee\Webhooks\WebhookReceiver;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * POST /pricebee/webhook: checks the delivery's signature, then dispatches each event it hasn't
 * handled yet as itself (TopPriceEntered, FeedFailed, ...) and as WebhookEventReceived. Answers 204,
 * or 400 for a delivery that isn't PriceBee's. A listener that throws makes it answer 500, so
 * PriceBee retries; the events already handled are skipped then.
 */
final class WebhookController
{
    public function __construct(
        private readonly WebhookReceiver $receiver,
        private readonly EventDispatcherInterface $events,
        private readonly CacheItemPoolInterface $cache,
        private readonly int $rememberFor,
    ) {}

    public function __invoke(Request $request): Response
    {
        try {
            $delivery = $this->receiver->receive($request->getContent(), $request->headers->all());
        } catch (InvalidSignatureException) {
            return new Response('Invalid signature', 400);
        }

        foreach ($delivery->events as $event) {
            $key = 'pricebee.webhook-event.'.preg_replace('/[^A-Za-z0-9_.]/', '_', $event->id);
            if ($this->rememberFor > 0 && $this->cache->hasItem($key)) {
                continue;
            }

            $this->events->dispatch($event);
            $this->events->dispatch(new WebhookEventReceived($event, $delivery));

            if ($this->rememberFor > 0) {
                $this->cache->save($this->cache->getItem($key)->set(true)->expiresAfter($this->rememberFor));
            }
        }

        return new Response('', 204);
    }
}
