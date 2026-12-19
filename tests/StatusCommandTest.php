<?php

declare(strict_types=1);

namespace PriceBee\Symfony\Tests;

use PriceBee\Symfony\Tests\App\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class StatusCommandTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    public function test_it_shows_the_setup_without_the_secrets(): void
    {
        $tester = new CommandTester((new Application(static::bootKernel()))->find('pricebee:status'));

        $this->assertSame(0, $tester->execute([]));
        $output = $tester->getDisplay();
        foreach (['https://pricebee.lv/api/v1/shop', 'POST /pricebee/webhook'] as $expected) {
            $this->assertStringContainsString($expected, $output);
        }
        $this->assertSame(2, substr_count($output, 'set'), 'token and secret reported set');
        $this->assertStringNotContainsString('test-token', $output);
        $this->assertStringNotContainsString(Kernel::SECRET, $output);
    }

    public function test_an_empty_env_var_counts_as_not_set(): void
    {
        $_SERVER['PRICEBEE_TOKEN'] = '';
        try {
            $tester = new CommandTester((new Application(static::bootKernel()))->find('pricebee:status'));

            $this->assertSame(1, $tester->execute([]), 'fails without a token');
            $this->assertStringContainsString('not set', $tester->getDisplay());
        } finally {
            $_SERVER['PRICEBEE_TOKEN'] = 'test-token';
        }
    }
}
