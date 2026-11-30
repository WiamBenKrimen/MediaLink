<?php
declare(strict_types=1);
namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\Exception\DisabledException;

final class CompteActifChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof Utilisateur && !$user->getActif()) {
            throw new DisabledException('Ce compte est désactivé.');
        }
    }
    public function checkPostAuth(UserInterface $user): void { $this->checkPreAuth($user); }
}
