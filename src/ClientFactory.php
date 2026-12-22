<?php

declare(strict_types=1);

namespace PriceBee\Symfony;

use Composer\InstalledVersions;
use PriceBee\PriceBee;
use Symfony\Component\HttpKernel\Kernel;
use PriceBee\Webhooks\WebhookReceiver;
use Psr\Log\LoggerInterface;

/** @internal builds the bundle's services from its config, with a clear message for what's missing */
final class ClientFactory
{
    public static function create(?string $token, string $site, float $timeout, ?string $baseUrl = null, ?string $userAgent = null, ?LoggerInterface $logger = null): PriceBee
    {
        if ($token === null || $token === '') {
            throw new \RuntimeException('Set pricebee.token (e.g. %env(PRICEBEE_TOKEN)%) to call the PriceBee API.');
        }

        return new PriceBee($token, [
            'site' => $site ?: 'lt',
            'timeout' => $timeout,
            'user_agent' => trim(self::userAgent().' '.($userAgent ?? '')),
        ] + ($baseUrl !== null && $baseUrl !== '' ? ['base_url' => $baseUrl] : []) + ($logger !== null ? ['logger' => $logger] : []));
    }

    /** pricebee-symfony/1.3.0 Symfony/7.4.27, after the client's own pricebee-php/x PHP/y */
    public static function userAgent(): string
    {
        $version = InstalledVersions::isInstalled('pricebee/pricebee-symfony')
            ? ltrim((string) InstalledVersions::getPrettyVersion('pricebee/pricebee-symfony'), 'v')
            : 'dev';

        return 'pricebee-symfony/'.$version.' Symfony/'.Kernel::VERSION;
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
