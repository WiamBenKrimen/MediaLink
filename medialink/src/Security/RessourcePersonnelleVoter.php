<?php
declare(strict_types=1);
namespace App\Security;

use App\Entity\{Emprunt,Reservation,Penalite,Utilisateur};
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class RessourcePersonnelleVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'CONSULTER' && ($subject instanceof Emprunt || $subject instanceof Reservation || $subject instanceof Penalite);
    }
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Utilisateur || !$user->getActif()) { return false; }
        $proprietaire = $subject instanceof Penalite ? $subject->getEmprunt()->getUtilisateur() : $subject->getUtilisateur();
        return $proprietaire->getId() === $user->getId();
    }
}
