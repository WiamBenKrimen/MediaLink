<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Service\OpenLibraryService;
use App\Exception\RegleMetierException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\{MockHttpClient,Response\MockResponse};
use Symfony\Component\Validator\Validation;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\RateLimiter\{RateLimiterFactory,Storage\InMemoryStorage};
final class OpenLibraryTest extends TestCase
{
    private function api(callable|MockResponse $response):OpenLibraryService
    {
        return new OpenLibraryService(new MockHttpClient($response),Validation::createValidator(),new ArrayAdapter(),new RateLimiterFactory(['id'=>'test','policy'=>'fixed_window','limit'=>100,'interval'=>'1 second'],new InMemoryStorage()));
    }
    public function testNormalisationEtCsv():void
    {
        $api=$this->api(new MockResponse('{}'));
        self::assertSame('9780140328721',$api->normaliser('0-14-032872-6'));
        self::assertSame(['9780140328721','9782070408504'],$api->lireListe("isbn;titre\n9780140328721;Fox\n9782070408504;Livre"));
    }
    public function testRequeteFixeGroupeeEtCache():void
    {
        $appels=0;
        $api=$this->api(function($method,$url,$options)use(&$appels){
            ++$appels;self::assertSame('GET',$method);self::assertStringStartsWith('https://openlibrary.org/api/books?',$url);
            self::assertStringContainsString('ISBN:9780140328721',$url);
            return new MockResponse(json_encode(['ISBN:9780140328721'=>['title'=>'Fox <script>','authors'=>[['name'=>'Roald Dahl']],'publish_date'=>'October 1988','publishers'=>[['name'=>'Puffin']]]]));
        });
        $d=$api->rechercher(['9780140328721']);
        self::assertSame('Fox <script>',$d['9780140328721']['titre']);
        self::assertSame(1988,$d['9780140328721']['annee']);
        self::assertSame('',$d['9780140328721']['langue']);
        self::assertSame($d,$api->rechercher(['9780140328721']));self::assertSame(1,$appels);
    }
    public function testNoticeAbsente():void {self::assertNull($this->api(new MockResponse('{}'))->rechercher(['9780140328721'])['9780140328721']);}
    public function testHttpIndisponible():void {$this->expectException(RegleMetierException::class);$this->api(new MockResponse('unavailable',['http_code'=>503]))->rechercher(['9780140328721']);}
    public function testJsonInvalide():void {$this->expectException(RegleMetierException::class);$this->api(new MockResponse('<html>'))->rechercher(['9780140328721']);}
    public function testIsbnMalveillant():void {$this->expectException(RegleMetierException::class);$this->api(new MockResponse('{}'))->normaliser('https://127.0.0.1/private');}
    public function testLimiteLot():void {$this->expectException(RegleMetierException::class);$this->api(new MockResponse('{}'))->lireListe(str_repeat("9780140328721\n",21));}
    public function testFormuleCsvRefuseeCommeIsbn():void {$this->expectException(RegleMetierException::class);$api=$this->api(new MockResponse('{}'));$api->normaliser($api->lireListe('=HYPERLINK("http://evil")')[0]);}

    public function testTimeout():void {$this->expectException(RegleMetierException::class);$this->api(new MockResponse('', ['error'=>'Idle timeout reached']))->rechercher(['9780140328721']);}
    public function testReponseTropVolumineuse():void {$this->expectException(RegleMetierException::class);$this->api(new MockResponse(str_repeat('x',1048577)))->rechercher(['9780140328721']);}

}
