<?php
namespace App\Command;

use App\Message\ChargePayment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'lab:send')]
final class SendPaymentsCommand extends Command
{
    public function __construct(private MessageBusInterface $bus) { parent::__construct(); }

    protected function execute(InputInterface $i, OutputInterface $o): int
    {
        foreach (['ok-1', 'flaky-1', 'bad-1'] as $id) {
            $this->bus->dispatch(new ChargePayment($id, 100));
        }
        $o->writeln('sent 3');
        return Command::SUCCESS;
    }
}
