<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Constraints\Isbn;
final class CatalogueManifestTest extends TestCase
{
    public function testBibliographyHasVerifiedReferencesAndNoSyntheticEntries(): void
    {
        $items=json_decode(file_get_contents(dirname(__DIR__,2).'/resources/catalogue/catalogue.json'),true,512,JSON_THROW_ON_ERROR);
        self::assertCount(300,$items);$counts=['LIVRE'=>0,'BD'=>0,'DVD'=>0];$sources=[];$isbns=[];$hashes=[];$validator=Validation::createValidator();
        foreach($items as $d){$counts[$d['type']]++;self::assertDoesNotMatchRegularExpression('/de démonstration|\\(démo\\)|— cycle \\d/u',$d['title']);self::assertNotEmpty($d['contributors']);self::assertArrayNotHasKey($d['source'],$sources);$sources[$d['source']]=true;
            if($d['type']==='DVD'){self::assertNull($d['isbn']);self::assertStringStartsWith('https://catalogue.bnf.fr/ark:/',$d['source']);}
            else{self::assertCount(0,$validator->validate($d['isbn'],new Isbn()));self::assertArrayNotHasKey($d['isbn'],$isbns);$isbns[$d['isbn']]=true;self::assertStringStartsWith('https://openlibrary.org/books/',$d['source']);self::assertNotEmpty($d['cover']);}
            if($d['cover']){self::assertTrue($d['coverValidation']['valid']);self::assertArrayNotHasKey($d['coverValidation']['sha256'],$hashes);$hashes[$d['coverValidation']['sha256']]=true;}
        }
        self::assertSame(['LIVRE'=>200,'BD'=>60,'DVD'=>40],$counts);
    }
}
