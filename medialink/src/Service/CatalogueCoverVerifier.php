<?php

declare(strict_types=1);
namespace App\Service;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Only trusted image providers; source bytes are checked, never committed to Git. */
final class CatalogueCoverVerifier
{
    public function __construct(private HttpClientInterface $http) {}
    public function verifier(?string $url): array
    {
        if (!$url) return ['valid'=>false,'error'=>'Couverture non disponible ou droits non établis.'];
        $parts=parse_url($url);
        if (($parts['scheme']??'')!=='https' || !in_array($parts['host']??'',['covers.openlibrary.org','upload.wikimedia.org','thumb.wikimedia.org','image.tmdb.org'],true) || isset($parts['user']) || isset($parts['port'])) {
            throw new \InvalidArgumentException('Hôte de couverture non autorisé.');
        }
        try {
            $r=$this->http->request('GET',$url,['timeout'=>12,'max_duration'=>25,'max_redirects'=>3,'headers'=>['User-Agent'=>'MediaLink-EMC/1.0 educational catalogue'],'on_progress'=>static function(int $downloaded,int $size){if(max($downloaded,$size)>25000000)throw new \RuntimeException('Image trop volumineuse.');}]);
            $status=$r->getStatusCode();
            $finalHost=parse_url($r->getInfo('url') ?: $url,PHP_URL_HOST);
            if(!in_array($finalHost,['covers.openlibrary.org','upload.wikimedia.org','thumb.wikimedia.org','image.tmdb.org'],true) && !preg_match('/^[a-z0-9-]+\.us\.archive\.org$/D',(string)$finalHost))throw new \RuntimeException('Redirection vers un hébergeur non autorisé.');
            if($status!==200)throw new \RuntimeException('HTTP '.$status);
            $mime=strtolower(explode(';',$r->getHeaders()['content-type'][0]??'')[0]);
            $bytes=$r->getContent();$image=@getimagesizefromstring($bytes);
            if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)||!$image||$image[0]<80||$image[1]<100||strlen($bytes)<1500||$image['mime']!==$mime)throw new \RuntimeException('Image vide, miniature ou MIME invalide.');
            return ['valid'=>true,'status'=>$status,'mime'=>$mime,'bytes'=>strlen($bytes),'width'=>$image[0],'height'=>$image[1],'sha256'=>hash('sha256',$bytes),'checkedAt'=>gmdate(DATE_ATOM)];
        } catch(\Throwable $e) {return ['valid'=>false,'error'=>$e->getMessage(),'checkedAt'=>gmdate(DATE_ATOM)];}
    }
}
