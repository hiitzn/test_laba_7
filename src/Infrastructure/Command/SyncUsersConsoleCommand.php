<?php

declare(strict_types=1);

namespace App\Infrastructure\Command;

use App\Application\Command\SyncUsersCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:sync-users',
    description: 'Fetches users from external API and saves them to the database.'
)]
class SyncUsersConsoleCommand extends Command
{
    public function __construct(
        private readonly MessageBusInterface $messageBus
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->info('Starting user synchronization...');

        $this->messageBus->dispatch(new SyncUsersCommand());

        $io->success('Users have been successfully synchronized from the external API!');

        return Command::SUCCESS;
    }
}