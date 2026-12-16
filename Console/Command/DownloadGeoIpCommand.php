<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Console\Command;

use Priyank\GeoIpRedirect\Model\GeoIpDatabaseManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class DownloadGeoIpCommand extends Command
{
    private GeoIpDatabaseManager $dbManager;

    public function __construct(GeoIpDatabaseManager $dbManager, ?string $name = null)
    {
        $this->dbManager = $dbManager;
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('priyank:geoip:download')
            ->setDescription('Download and import the GeoIP Country MMDB database (Priyank_GeoIpRedirect).')
            ->addOption('provider', null, InputOption::VALUE_OPTIONAL, 'Override provider: dbip_lite or maxmind');
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $provider = $input->getOption('provider');
        $output->writeln('<info>Downloading and validating GeoIP Country MMDB database...</info>');
        try {
            $status = $this->dbManager->downloadAndImport(is_string($provider) ? $provider : null);
            $output->writeln(sprintf(
                '<info>Success!</info> Provider: %s | File: %s | Size: %.2f MB | Test: %s',
                $status['provider'] ?? 'auto',
                $status['path'] ?? '',
                $status['size_mb'] ?? 0,
                $status['test_lookup'] ?? 'OK'
            ));
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $output->writeln('<error>Error: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
    }
}
