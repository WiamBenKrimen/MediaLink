<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Service\CatalogueCoverVerifier;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
final class CatalogueCoverVerifierTest extends TestCase
{
    public function testRejectsUntrustedHostsBeforeNetwork(): void
    {
        $service=new CatalogueCoverVerifier(new MockHttpClient());
        $this->expectException(\InvalidArgumentException::class);
        $service->verifier('https://example.org/cover.jpg');
    }
    public function testMissingAndHtmlImagesAreRejected(): void
    {
        $service=new CatalogueCoverVerifier(new MockHttpClient(new MockResponse('<html>not a cover</html>',['http_code'=>200,'response_headers'=>['content-type: text/html']])));
        self::assertFalse($service->verifier(null)['valid']);
        self::assertFalse($service->verifier('https://covers.openlibrary.org/b/id/1-L.jpg?default=false')['valid']);
    }
    public function testNotFoundAndOnePixelPlaceholderAreRejected(): void
    {
        $http=new MockHttpClient([new MockResponse('', ['http_code'=>404]),new MockResponse(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLbtAAAAABJRU5ErkJggg=='),['response_headers'=>['content-type: image/png']])]);
        $service=new CatalogueCoverVerifier($http);
        self::assertFalse($service->verifier('https://covers.openlibrary.org/b/id/1-L.jpg?default=false')['valid']);
        self::assertFalse($service->verifier('https://covers.openlibrary.org/b/id/2-L.jpg?default=false')['valid']);
    }
    public function testValidImageProducesDimensionsMimeAndHash(): void
    {
        $chunk=static fn(string $type,string $data):string=>pack('N',strlen($data)).$type.$data.pack('N',crc32($type.$data));
        $png="\x89PNG\r\n\x1a\n".$chunk('IHDR',pack('NNCCCCC',100,150,8,2,0,0,0)).$chunk('IDAT',gzcompress(implode('',array_map(static fn()=>"\0".random_bytes(300),range(1,150))))).$chunk('IEND','');
        $service=new CatalogueCoverVerifier(new MockHttpClient(new MockResponse($png,['response_headers'=>['content-type: image/png']])));
        $result=$service->verifier('https://covers.openlibrary.org/b/id/1-L.jpg?default=false');
        self::assertTrue($result['valid']);self::assertSame(100,$result['width']);self::assertSame(150,$result['height']);self::assertSame(hash('sha256',$png),$result['sha256']);
    }
}
