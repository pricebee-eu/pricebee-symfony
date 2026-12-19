<?php

declare(strict_types=1);

namespace PriceBee\Symfony\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Routing\RouterInterface;

/** bin/console pricebee:status: whether the bundle is set up, without showing the token or secret */
#[AsCommand(name: 'pricebee:status', description: "Show whether PriceBee is set up: API address, token, webhook secret and route")]
final class StatusCommand extends Command
{
    public function __construct(
        /** The API address the client calls */
        private readonly string $apiUrl,
        private readonly bool $hasToken,
        private readonly bool $hasWebhookSecret,
        private readonly ?RouterInterface $router = null,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $route = $this->router?->getRouteCollection()->get('pricebee_webhook');

        $io->definitionList(
            ['API' => $this->apiUrl],
            ['Token' => $this->hasToken ? '<info>set</info>' : '<comment>not set</comment> (pricebee.token)'],
            ['Webhook secret' => $this->hasWebhookSecret ? '<info>set</info>' : '<comment>not set</comment> (pricebee.webhook.secret)'],
            ['Webhook route' => $route !== null ? 'POST '.$route->getPath() : '<comment>not imported</comment> (@PriceBeeBundle/config/routes.php)'],
        );

        return $this->hasToken ? Command::SUCCESS : Command::FAILURE;
    }
}
