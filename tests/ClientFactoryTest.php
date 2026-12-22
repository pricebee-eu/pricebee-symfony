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

    public function test_a_base_url_wins_over_the_site(): void
    {
        $client = ClientFactory::create('token', 'lv', 10.0, 'http://pricebee.test/api/v1/shop/');

        $this->assertSame('http://pricebee.test/api/v1/shop', (new \ReflectionProperty(\PriceBee\PriceBee::class, 'baseUrl'))->getValue($client));
        $this->assertSame('https://pricebee.lv/api/v1/shop', (new \ReflectionProperty(\PriceBee\PriceBee::class, 'baseUrl'))->getValue(ClientFactory::create('token', 'lv', 10.0, '')));
    }

    public function test_the_user_agent_names_the_bundle_symfony_and_the_apps_integration(): void
    {
        $options = (new \ReflectionProperty(\PriceBee\PriceBee::class, 'options'))->getValue(ClientFactory::create('token', 'lt', 10.0, null, 'my-shop-sync/2.1'));

        $this->assertMatchesRegularExpression('~^pricebee-symfony/\S+ Symfony/'.preg_quote(\Symfony\Component\HttpKernel\Kernel::VERSION, '~').' my-shop-sync/2\.1$~', $options['user_agent']);
    }

    public function test_a_logger_is_passed_to_the_client_and_none_is_none(): void
    {
        $logger = new \Psr\Log\NullLogger();
        $options = fn (\PriceBee\PriceBee $client) => (new \ReflectionProperty(\PriceBee\PriceBee::class, 'options'))->getValue($client);

        $this->assertSame($logger, $options(ClientFactory::create('token', 'lt', 10.0, null, null, $logger))['logger']);
        $this->assertArrayNotHasKey('logger', $options(ClientFactory::create('token', 'lt', 10.0)));
    }

    public function test_without_a_webhook_secret_it_says_what_to_set(): void
    {
        $this->expectExceptionMessage('Set pricebee.webhook.secret');
        ClientFactory::webhookReceiver(null, '');
    }
}
