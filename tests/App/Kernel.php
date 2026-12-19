<?php

declare(strict_types=1);

namespace PriceBee\Symfony\Tests\App;

use PriceBee\Symfony\PriceBeeBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/** A minimal app with the bundle, set up as its README tells a shop to */
final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public const SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';

    public const OLD_SECRET = 'whsec_C2FVsBQIhrscChlQIMV+b5sSYspob7oD';

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new PriceBeeBundle();
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'test' => true,
            'secret' => 'test',
            'http_method_override' => false,
            // Filesystem, as in a real app: array pools are reset between requests
            'cache' => ['app' => 'cache.adapter.filesystem'],
        ]);
        // From env vars, as a real app has it (phpunit.xml.dist sets them)
        $container->extension('pricebee', [
            'token' => '%env(PRICEBEE_TOKEN)%',
            'site' => 'lv',
            'base_url' => '%env(default::PRICEBEE_BASE_URL)%',
            'webhook' => ['secret' => '%env(PRICEBEE_WEBHOOK_SECRET)%', 'previous_secret' => '%env(PRICEBEE_WEBHOOK_PREVIOUS_SECRET)%'],
        ]);
        // For the tests to reach the client; apps autowire it
        $container->services()->alias('test.pricebee', \PriceBee\PriceBee::class)->public();
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@PriceBeeBundle/config/routes.php');
    }

    private ?string $run = null;

    // Its own, not the package root: Symfony writes config/reference.php and schema.json there
    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        // A fresh one per kernel, so no test sees another's handled events
        $this->run ??= bin2hex(random_bytes(6));

        return sys_get_temp_dir().'/pricebee-symfony-tests/cache/'.$this->run;
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/pricebee-symfony-tests/log';
    }
}
