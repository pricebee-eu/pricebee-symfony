<?php

declare(strict_types=1);

namespace PriceBee\Symfony\Event;

use PriceBee\Webhooks\Delivery;
use PriceBee\Webhooks\Events\Event;

/**
 * Every PriceBee webhook event, whatever its type, for listeners that want them all. Each event is
 * also dispatched as itself (TopPriceEntered, FeedFailed, ...), for listeners of one type.
 */
final class WebhookEventReceived
{
    public function __construct(
        public readonly Event $event,
        public readonly Delivery $delivery,
    ) {}
}
