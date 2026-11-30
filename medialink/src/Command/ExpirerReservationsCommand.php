<?php
declare(strict_types=1);
namespace App\Command;
use App\Service\ReservationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'app:reservations:expirer',description:'Expirer les réservations après 48 heures et réattribuer les exemplaires.')]
final class ExpirerReservationsCommand extends Command
{
    public function __construct(private ReservationService $reservations) { parent::__construct(); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $output->writeln(sprintf('%d réservation(s) expirée(s).',$this->reservations->expirer()));
        return Command::SUCCESS;
    }
}
