<?php

declare(strict_types=1);

namespace PriceBee\Symfony\Tests;

use PHPUnit\Framework\TestCase;
use PriceBee\Symfony\ClientFactory;

final class ClientFactoryTest extends TestCase
{
    public function test_without_a_token_it_says_what_to_set(): void
    {
        $this->expectExceptionMessage('Set pricebee.token');
        ClientFactory::create('', 'lt', 10.0);
    }

    public function test_without_a_webhook_secret_it_says_what_to_set(): void
    {
        $this->expectExceptionMessage('Set pricebee.webhook.secret');
        ClientFactory::webhookReceiver(null, '');
    }
}
