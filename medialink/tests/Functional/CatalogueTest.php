<?php
declare(strict_types=1);
namespace App\Tests\Functional;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CatalogueTest extends WebTestCase
{
    public function testLeCatalogueEstPublicEtAfficheLesDonnees(): void
    {
        $client=static::createClient();
        $client->request('GET','/catalogue?type=BD&vue=liste');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1','Catalogue');
        self::assertSelectorExists('.document-list .document-card');
        self::assertSelectorExists('input[name="type"][value="BD"][checked]');
    }
    public function testLesParametresDeRechercheSontEchappes(): void
    {
        $client=static::createClient();
        $client->request('GET','/catalogue',['q'=>'<script>alert(1)</script>']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.empty-state','Aucun document trouvé');
        self::assertStringNotContainsString('<script>alert(1)</script>',$client->getResponse()->getContent());
    }
    public function testDocumentIntrouvable(): void
    {
        $client=static::createClient();
        $client->request('GET','/catalogue/2147483647');
        self::assertResponseStatusCodeSame(404);
    }
}