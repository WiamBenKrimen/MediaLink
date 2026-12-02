<?php
declare(strict_types=1);
namespace App\Tests\Functional;

use App\Entity\Utilisateur;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PresentationAdminTest extends WebTestCase
{
    public function testDashboardHuitKpiEtGraphiquesReels():void
    {
        $client=static::createClient();
        $user=self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>'admin@medialink.test']);
        $client->loginUser($user);
        $crawler=$client->request('GET','/admin');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1','Tableau de bord');
        self::assertSelectorCount(8,'.ml-kpi-card');
        self::assertSelectorCount(2,'.ml-dashboard-charts canvas');
        self::assertSelectorCount(4,'.ml-dashboard-operations table');
        $mois=json_decode($crawler->filter('#dashboard-emprunts')->attr('data-values'),true,512,JSON_THROW_ON_ERROR);
        self::assertCount(6,$mois);
        self::assertSame(array_values(array_unique(array_column($mois,'mois'))),array_column($mois,'mois'));
        $types=json_decode($crawler->filter('#dashboard-catalogue')->attr('data-values'),true,512,JSON_THROW_ON_ERROR);
        self::assertSame((int)self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM oeuvre'),array_sum(array_column($types,'nombre')));
        self::assertSelectorExists('.ml-admin-topbar [data-admin-sidebar-toggle]');
    }
    public function testRechercheFiltresEtFormulaireRestentAccessibles():void
    {
        $client=static::createClient();
        $user=self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>'bibliothecaire@medialink.test']);
        $client->loginUser($user);
        $client->request('GET','/admin/oeuvre?query=DocumentAbsentPresentation');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1,'form.form-action-search');
        self::assertSelectorExists('input[name="query"][value="DocumentAbsentPresentation"]');
        self::assertSelectorCount(1,'.action-filters-button');
        $client->request('GET','/admin/exemplaire/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[name$="[_token]"]');
        $client->request('GET','/gestion/reservations');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('button[data-admin-operation="nouvelle-operation"]');
        self::assertSelectorExists('details#nouvelle-operation form');
    }
}
