<?php
declare(strict_types=1);
namespace App\EventSubscriber;

use App\Controller\Admin\AdherentCrudController;
use App\Entity\Utilisateur;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeCrudActionEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class ProtectionAdherentsSubscriber implements EventSubscriberInterface
{
    public function __construct(private \Symfony\Component\HttpFoundation\RequestStack $requetes) {}
    public static function getSubscribedEvents(): array { return [BeforeCrudActionEvent::class=>'verifier']; }
    public function verifier(BeforeCrudActionEvent $event): void
    {
        $contexte=$event->getAdminContext();
        if ($contexte?->getCrud()?->getControllerFqcn()!==AdherentCrudController::class) { return; }
        $requete=$this->requetes->getCurrentRequest();
        if ($requete?->isMethod('POST')) {
            foreach($requete->request->all() as $cle=>$valeur) {
                if ($cle === 'roles' || (is_array($valeur) && array_key_exists('roles',$valeur))) {
                    throw new AccessDeniedException('Les rôles ne sont pas modifiables dans la gestion des adhérents.');
                }
            }
        }
        $u=$contexte->getEntity()?->getInstance();
        if ($u instanceof Utilisateur && array_intersect($u->getRoles(),['ROLE_ADMIN','ROLE_BIBLIOTHECAIRE'])) { throw new AccessDeniedException('Ce compte ne peut pas être géré dans les adhérents.'); }
    }
}
