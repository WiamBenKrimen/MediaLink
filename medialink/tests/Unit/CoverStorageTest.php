<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Service\CoverStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final class CoverStorageTest extends TestCase
{
 private string $dir;private array $files=[];
 protected function setUp():void {$this->dir=sys_get_temp_dir().'/medialink-covers-'.bin2hex(random_bytes(8));mkdir($this->dir);}
 private function upload(string $bytes,string $name):UploadedFile {$p=tempnam(sys_get_temp_dir(),'cover-unit-');file_put_contents($p,$bytes);$this->files[]=$p;return new UploadedFile($p,$name,null,null,true);}
 public function testJpegDeduplicationEtCheminsSurs():void {
  $bytes=file_get_contents(dirname(__DIR__,2).'/public/images/collection-livres.jpg');$store=new CoverStorage($this->dir);
  $a=$store->store($this->upload($bytes,'image.JPG'));$b=$store->store($this->upload($bytes,'autre.jpg'));self::assertSame($a,$b);self::assertCount(1,glob($this->dir.'/*'));self::assertNotNull($store->path(basename($a)));self::assertNull($store->path('../secret.php'));self::assertNull($store->path(str_repeat('a',64).'.php'));
 }
 public function testPngEtWebp():void {
  $store=new CoverStorage($this->dir);$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLbtAAAAABJRU5ErkJggg==');self::assertStringEndsWith('.png',$store->store($this->upload($png,'image.png')));
  $webp=base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA');self::assertStringEndsWith('.webp',$store->store($this->upload($webp,'image.webp')));
 }
 public function testFauxJpegEtExtensionsExecutablesRefuses():void {
  $store=new CoverStorage($this->dir);foreach([['<?php echo "bad";','evil.jpg'],['<svg xmlns="http://www.w3.org/2000/svg"/>','image.svg']] as [$bytes,$name]){try{$store->store($this->upload($bytes,$name));self::fail('Le fichier devait être refusé.');}catch(\InvalidArgumentException $e){self::assertNotEmpty($e->getMessage());}}self::assertCount(0,glob($this->dir.'/*'));
 }
 public function testLimiteCinqMo():void {$store=new CoverStorage($this->dir);$this->expectException(\InvalidArgumentException::class);$store->store($this->upload(str_repeat('a',5000001),'image.jpg'));}
 protected function tearDown():void {foreach(glob($this->dir.'/*') as $f)unlink($f);rmdir($this->dir);foreach($this->files as $f)if(is_file($f))unlink($f);}
}
