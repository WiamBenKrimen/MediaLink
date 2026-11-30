<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use App\Repository\CatalogueRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CatalogueRepositoryTest extends KernelTestCase
{
    private function filtres(array $modifications=[]): array
    {
        return $modifications+['q'=>'','type'=>'','site'=>0,'statut'=>'','langue'=>'','tri'=>'titre','taille'=>15,'page'=>1];
    }
    public function testPaginationEtFiltresCombinesSurMySql(): void
    {
        self::bootKernel();
        $catalogue=self::getContainer()->get(CatalogueRepository::class);
        $resultat=$catalogue->rechercher($this->filtres(['type'=>'BD','langue'=>'fr','statut'=>'DISPONIBLE']));
        self::assertGreaterThan(0,$resultat['total']);
        self::assertLessThanOrEqual(15,count($resultat['documents']));
        foreach($resultat['documents'] as $document) {
            self::assertSame('BD',$document['type_document']);
            self::assertGreaterThan(0,(int)$document['disponibles']);
        }
        $suivante=$catalogue->rechercher($this->filtres(['page'=>2]));
        $premiere=$catalogue->rechercher($this->filtres());
        self::assertSame(300,$premiere['total']);
        self::assertSame([],array_intersect(array_column($premiere['documents'],'id'),array_column($suivante['documents'],'id')));
    }
    public function testLaRechercheNePermetPasUneInjectionSql(): void
    {
        self::bootKernel();
        $catalogue=self::getContainer()->get(CatalogueRepository::class);
        $resultat=$catalogue->rechercher($this->filtres(['q'=>"' OR 1=1 --"]));
        self::assertSame(0,$resultat['total']);
        self::assertSame([],$resultat['documents']);
    }
    public function testUneFicheAbsenteRenvoieNull(): void
    {
        self::bootKernel();
        self::assertNull(self::getContainer()->get(CatalogueRepository::class)->detail(2147483647));
    }
}