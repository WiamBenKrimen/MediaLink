<?php
declare(strict_types=1);
namespace App\EventSubscriber;

use App\Entity\Utilisateur;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\{ControllerEvent,ResponseEvent};
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SecuriteSubscriber implements EventSubscriberInterface
{
    public function __construct(private TokenStorageInterface $tokens) {}
    public static function getSubscribedEvents(): array
    {
        return ['kernel.controller'=>'verifierCompte','kernel.response'=>'ajouterEntetes'];
    }
    public function verifierCompte(ControllerEvent $event): void
    {
        $user = $this->tokens->getToken()?->getUser();
        if ($user instanceof Utilisateur && !$user->getActif()) {
            $this->tokens->setToken(null);
            if ($event->getRequest()->hasSession()) { $event->getRequest()->getSession()->invalidate(); }
            throw new AccessDeniedException('Ce compte est désactivé.');
        }
    }
    public function ajouterEntetes(ResponseEvent $event): void
    {
        $response=$event->getResponse();
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('X-Frame-Options','SAMEORIGIN');
        $response->headers->set('Referrer-Policy','strict-origin-when-cross-origin');
        if (preg_match('#^/(mon-espace|gestion|admin|connexion)#',$event->getRequest()->getPathInfo())) {
            $response->headers->set('Cache-Control','private, no-store');
        }
    }
}
