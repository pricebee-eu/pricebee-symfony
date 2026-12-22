<?php

declare(strict_types=1);

namespace PriceBee\Symfony\Tests;

use PriceBee\PriceBee;
use PriceBee\Symfony\Event\WebhookEventReceived;
use PriceBee\Symfony\Tests\App\Kernel;
use PriceBee\Webhooks\Events\FeedFailed;
use PriceBee\Webhooks\Events\TopPriceEntered;
use StandardWebhooks\Webhook;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class BundleTest extends WebTestCase
{
    private KernelBrowser $browser;

    /** @var list<object> */
    private array $dispatched = [];

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function setUp(): void
    {
        $this->browser = static::createClient();
        $this->browser->disableReboot();
        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        foreach ([TopPriceEntered::class, FeedFailed::class, WebhookEventReceived::class] as $class) {
            $dispatcher->addListener($class, function (object $event) {
                $this->dispatched[] = $event;
            });
        }
    }

    private function deliver(string $secret = Kernel::SECRET): int
    {
        $body = (string) file_get_contents(__DIR__.'/webhook-delivery.json');
        $id = 'dlv_01kcx7r2m3p8q9t0v1w2x3y4z5';
        $timestamp = time();
        $this->browser->request('POST', '/pricebee/webhook', [], [], [
            'HTTP_WEBHOOK_ID' => $id,
            'HTTP_WEBHOOK_TIMESTAMP' => (string) $timestamp,
            'HTTP_WEBHOOK_SIGNATURE' => (new Webhook($secret))->sign($id, $timestamp, $body),
            'CONTENT_TYPE' => 'application/json',
        ], $body);

        return $this->browser->getResponse()->getStatusCode();
    }

    /** @param  class-string  $class */
    private function dispatchedCount(string $class): int
    {
        return count(array_filter($this->dispatched, fn (object $event) => $event instanceof $class));
    }

    public function test_the_client_is_configured_and_autowirable(): void
    {
        $client = static::getContainer()->get('test.pricebee');
        $this->assertInstanceOf(PriceBee::class, $client);

        $this->assertSame('https://pricebee.lv/api/v1/shop', (new \ReflectionProperty(PriceBee::class, 'baseUrl'))->getValue($client));
        // setLogger() with the app's logger service (FrameworkBundle's here; MonologBundle's pricebee channel in an app with it)
        $logger = (new \ReflectionProperty(PriceBee::class, 'logger'))->getValue($client);
        $this->assertInstanceOf(\Psr\Log\LoggerInterface::class, $logger);
        $this->assertNotInstanceOf(\Psr\Log\NullLogger::class, $logger);
    }

    public function test_each_event_is_dispatched_as_itself_and_as_webhook_event_received(): void
    {
        $this->assertSame(204, $this->deliver());

        $this->assertSame([1, 1, 6], [$this->dispatchedCount(TopPriceEntered::class), $this->dispatchedCount(FeedFailed::class), $this->dispatchedCount(WebhookEventReceived::class)]);
        $entered = array_values(array_filter($this->dispatched, fn ($event) => $event instanceof TopPriceEntered))[0];
        $this->assertSame([1, 'Dyson V15 Detect'], [$entered->rank(), $entered->productTitle()]);
    }

    public function test_a_retry_is_not_handled_twice_and_the_previous_secret_works(): void
    {
        $this->assertSame(204, $this->deliver());
        $this->assertSame(204, $this->deliver(Kernel::OLD_SECRET));

        $this->assertSame(6, $this->dispatchedCount(WebhookEventReceived::class));
    }

    public function test_a_delivery_not_signed_by_pricebee_is_refused(): void
    {
        $this->assertSame(400, $this->deliver('whsec_'.base64_encode(random_bytes(32))));
        $this->browser->request('POST', '/pricebee/webhook', [], [], ['CONTENT_TYPE' => 'application/json'], '{"events": []}');
        $this->assertSame(400, $this->browser->getResponse()->getStatusCode());

        $this->assertSame([], $this->dispatched);
    }

    public function test_a_failing_listener_gets_a_retry_for_the_events_left(): void
    {
        $fail = true;
        static::getContainer()->get(EventDispatcherInterface::class)->addListener(WebhookEventReceived::class, function (WebhookEventReceived $received) use (&$fail) {
            if ($received->event->id === 'evt_03' && $fail) {
                throw new \RuntimeException('Our database is down');
            }
        });
        $this->browser->catchExceptions(true);

        $this->assertSame(500, $this->deliver());
        $fail = false;
        $this->assertSame(204, $this->deliver());

        $handled = array_map(fn (WebhookEventReceived $received) => $received->event->id, array_values(array_filter($this->dispatched, fn ($event) => $event instanceof WebhookEventReceived)));
        $this->assertSame(['evt_01', 'evt_02', 'evt_03', 'evt_04', 'evt_05', 'evt_06'], array_values(array_unique($handled)));
    }
}
