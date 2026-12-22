<?php

declare(strict_types=1);

namespace PriceBee\Symfony;

use PriceBee\PriceBee;
use PriceBee\Symfony\Command\StatusCommand;
use PriceBee\Symfony\Controller\WebhookController;
use PriceBee\Webhooks\WebhookReceiver;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * config/packages/pricebee.yaml:
 *
 *     pricebee:
 *         token: '%env(PRICEBEE_TOKEN)%'
 *         site: lt
 *         webhook:
 *             secret: '%env(PRICEBEE_WEBHOOK_SECRET)%'
 */
final class PriceBeeBundle extends AbstractBundle
{
    protected string $extensionAlias = 'pricebee';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('token')->defaultNull()->info("The shop's API token, from the PriceBee partner panel's API page")->end()
                ->scalarNode('site')->defaultValue('lt')->info("Your country's PriceBee site: lt, lv, ee or es. Links in the answers point to it.")->end()
                ->scalarNode('base_url')->defaultNull()->info("The API's full base URL instead of the site's, e.g. a local or staging PriceBee (http://pricebee.test/api/v1/shop); wins over the site")->end()
                ->floatNode('timeout')->defaultValue(10.0)->info('Seconds per request')->end()
                ->scalarNode('user_agent')->defaultNull()->info("Your integration's name for the User-Agent, e.g. my-shop-sync/2.1 (this bundle adds its own and Symfony's version)")->end()
                ->booleanNode('logging')->defaultTrue()->info('Log the requests (debug), refused ones (warning) and failures (error) to the logger service, Monolog channel "pricebee"; never the token')->end()
                ->arrayNode('webhook')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('secret')->defaultNull()->info("The webhook's secret, from the partner panel's Webhooks page")->end()
                        ->scalarNode('previous_secret')->defaultNull()->info('While rotating: the old secret, still accepted for the 24 hours PriceBee signs with both')->end()
                        ->integerNode('remember_events_for')->defaultValue(86400)->min(0)->info("Seconds a handled event's id is remembered, so a retry isn't handled twice; 0 to handle every delivery")->end()
                        ->scalarNode('cache')->defaultValue('cache.app')->info('The cache pool for that')->end()
                    ->end()
                ->end()
            ->end();
    }

    /** @param  array<string, mixed>  $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $client = $services->set(PriceBee::class)
            ->factory([ClientFactory::class, 'create'])
            ->args([
                $config['token'],
                $config['site'],
                $config['timeout'],
                $config['base_url'],
                $config['user_agent'],
                $config['logging'] ? service('logger')->nullOnInvalid() : null,
            ]);
        if ($config['logging']) {
            // MonologBundle gives it its own channel, for monolog.yaml to route; without it, the logger service as is
            $client->tag('monolog.logger', ['channel' => 'pricebee']);
        }

        $services->set(WebhookReceiver::class)
            ->factory([ClientFactory::class, 'webhookReceiver'])
            ->args([$config['webhook']['secret'], $config['webhook']['previous_secret']]);

        $services->set(WebhookController::class)
            ->args([
                service(WebhookReceiver::class),
                service('event_dispatcher'),
                service($config['webhook']['cache']),
                $config['webhook']['remember_events_for'],
            ])
            ->tag('controller.service_arguments');

        if (class_exists(\Symfony\Component\Console\Command\Command::class)) {
            // The raw values, judged when it runs: with %env()% they're only placeholders here
            $services->set(StatusCommand::class)
                ->args([
                    $config['site'],
                    $config['base_url'],
                    $config['token'],
                    $config['webhook']['secret'],
                    service('router')->nullOnInvalid(),
                ])
                ->tag('console.command');
        }
    }
}
