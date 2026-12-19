<?php

declare(strict_types=1);

namespace PriceBee\Symfony;

use PriceBee\PriceBee;
use PriceBee\Webhooks\WebhookReceiver;

/** @internal builds the bundle's services from its config, with a clear message for what's missing */
final class ClientFactory
{
    public static function create(?string $token, string $site, float $timeout, ?string $baseUrl = null): PriceBee
    {
        if ($token === null || $token === '') {
            throw new \RuntimeException('Set pricebee.token (e.g. %env(PRICEBEE_TOKEN)%) to call the PriceBee API.');
        }

        return new PriceBee($token, ['site' => $site ?: 'lt', 'timeout' => $timeout] + ($baseUrl !== null && $baseUrl !== '' ? ['base_url' => $baseUrl] : []));
    }

    public static function webhookReceiver(?string $secret, ?string $previousSecret): WebhookReceiver
    {
        $secrets = array_values(array_filter([$secret, $previousSecret], fn (?string $value) => $value !== null && $value !== ''));
        if ($secrets === []) {
            throw new \RuntimeException('Set pricebee.webhook.secret (e.g. %env(PRICEBEE_WEBHOOK_SECRET)%) to receive PriceBee webhooks.');
        }

        return new WebhookReceiver($secrets);
    }
}
