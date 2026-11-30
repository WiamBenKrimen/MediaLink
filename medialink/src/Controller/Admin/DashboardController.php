<?php
declare(strict_types=1);
namespace App\Controller\Admin;

use Doctrine\DBAL\Connection;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Dashboard,MenuItem,Assets,UserMenu};
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath:'/admin',routeName:'admin')]
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private Connection $db) {}
    public function index(): Response
    {
        $indicateurs=[
            'Œuvres'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM oeuvre'),
            'Exemplaires disponibles'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM exemplaire WHERE statut='DISPONIBLE'"),
            'Prêts en cours'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM emprunt WHERE statut='EN_COURS'"),
            'Réservations actives'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM reservation WHERE statut IN ('EN_ATTENTE','ATTRIBUEE','DISPONIBLE')"),
        ];
        return $this->render('admin/dashboard.html.twig',['indicateurs'=>$indicateurs]);
    }
    public function configureDashboard(): Dashboard { return Dashboard::new()->setTitle('MediaLink · Administration')->disableDarkMode(); }
    public function configureAssets(): Assets { return Assets::new()->addCssFile('styles/admin.css'); }
    public function configureUserMenu(UserInterface $user): UserMenu { return UserMenu::new()->setName($user->getUserIdentifier())->displayUserName()->displayUserAvatar()->disableLogoutLink(); }
    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord');
        yield MenuItem::section('Catalogue');
        yield MenuItem::linkTo(OeuvreCrudController::class,'Œuvres');
        yield MenuItem::linkTo(EditionCrudController::class,'Éditions');
        yield MenuItem::linkTo(ExemplaireCrudController::class,'Exemplaires');
        yield MenuItem::linkTo(ContributeurCrudController::class,'Contributeurs');
        yield MenuItem::linkTo(ContributionCrudController::class,'Contributions');
        yield MenuItem::section('Adhérents');
        yield MenuItem::linkTo(AdherentCrudController::class,'Adhérents');
        yield MenuItem::linkToRoute('Abonnements',null,'gestion_abonnements');
        yield MenuItem::linkTo(FormuleAbonnementCrudController::class,'Formules')->setPermission('ROLE_ADMIN');
        yield MenuItem::section('Circulation');
        foreach(['emprunts'=>'Emprunts et retours','reservations'=>'Réservations','transferts'=>'Transferts','penalites'=>'Pénalités'] as $type=>$label) {
            yield MenuItem::linkToRoute($label,null,'gestion_'.$type);
        }
        yield MenuItem::section('Administration');
        yield MenuItem::linkTo(MediathequeCrudController::class,'Médiathèques')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(UtilisateurCrudController::class,'Utilisateurs et rôles')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkToRoute('Catalogue public',null,'catalogue');
    }
}
