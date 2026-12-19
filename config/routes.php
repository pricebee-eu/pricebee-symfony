<?php

use PriceBee\Symfony\Controller\WebhookController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('pricebee_webhook', '/pricebee/webhook')
        ->controller(WebhookController::class)
        ->methods(['POST']);
};
