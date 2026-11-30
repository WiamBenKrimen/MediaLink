<?php
declare(strict_types=1);
namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Verrou commun aux opérations de circulation et d'abonnement.
 * Les deux sites sont verrouillés dans le même ordre avant toute lecture métier.
 * La sérialisation volontaire protège aussi les quotas et la file FIFO.
 */
final class TransactionMetier
{
    public function __construct(private Connection $db) {}
    public function executer(callable $operation): mixed
    {
        return $this->db->transactional(function () use ($operation) {
            $this->db->executeQuery('SELECT id FROM mediatheque ORDER BY id FOR UPDATE')->fetchFirstColumn();
            return $operation();
        });
    }
}
