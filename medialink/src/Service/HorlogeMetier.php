<?php
declare(strict_types=1);
namespace App\Service;

use Psr\Clock\ClockInterface;

final class HorlogeMetier
{
    public function __construct(private ClockInterface $clock) {}
    public function maintenant(): \DateTimeImmutable { return $this->clock->now()->setTimezone(new \DateTimeZone('Africa/Casablanca')); }
    public function sql(): string { return $this->maintenant()->format('Y-m-d H:i:s'); }
}
