<?php
declare(strict_types=1);
namespace App\Controller\Admin;
#[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_ADMIN')]
final class UtilisateurCrudController extends CompteCrudController {}