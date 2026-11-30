<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\Edition;
use App\Exception\RegleMetierException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Cache\{CacheInterface,ItemInterface};
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Constraints\Isbn;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactory;

final class OpenLibraryService
{
    public function __construct(private HttpClientInterface $http,private ValidatorInterface $validator,#[Autowire(service:'cache.app')] private CacheInterface $cache,#[Autowire(service:'limiter.open_library')] private RateLimiterFactory $limiter) {}
    public function normaliser(string $isbn):string
    {
        if(strlen($isbn)>40){throw new RegleMetierException('ISBN invalide.');}
        $isbn=(new Edition())->setIsbn($isbn)->getIsbn();
        if(!$isbn || count($this->validator->validate($isbn,new Isbn()))){throw new RegleMetierException('ISBN invalide.');}
        return $isbn;
    }
    /** Un seul appel groupé, vingt ISBN maximum ; aucune URL fournie par l’utilisateur. */
    public function rechercher(array $isbns):array
    {
        $isbns=array_values(array_unique(array_map($this->normaliser(...),$isbns)));
        if(!$isbns || count($isbns)>20){throw new RegleMetierException('Choisissez de un à vingt ISBN.');}
        sort($isbns);
        return $this->cache->get('openlibrary.'.hash('sha256',implode(',',$isbns)),function(ItemInterface $item)use($isbns){
            $item->expiresAfter(86400);
            if(!$this->limiter->create('global')->consume()->isAccepted()){throw new RegleMetierException('Veuillez patienter une seconde avant une nouvelle recherche.');}
            try{
                $r=$this->http->request('GET','https://openlibrary.org/api/books',['query'=>['bibkeys'=>implode(',',array_map(fn($i)=>'ISBN:'.$i,$isbns)),'format'=>'json','jscmd'=>'data'],'headers'=>['User-Agent'=>'MediaLink-EMC/1.0 (educational library catalogue)','Accept'=>'application/json'],'timeout'=>5,'max_duration'=>12,'max_redirects'=>0,'on_progress'=>static function(int $dl,int $size){if($dl>1048576 || $size>1048576){throw new \RuntimeException('Réponse trop volumineuse.');}}]);
                if($r->getStatusCode()!==200){throw new \RuntimeException('Statut HTTP '.$r->getStatusCode());}
                $json=$r->getContent();
                if(strlen($json)>1048576){throw new \RuntimeException('Réponse trop volumineuse.');}
                $data=json_decode($json,true,32,JSON_THROW_ON_ERROR);
                if(!is_array($data)){throw new \RuntimeException('Réponse invalide.');}
                $resultat=[];
                foreach($isbns as $isbn){
                    $b=$data['ISBN:'.$isbn]??null;
                    if(!is_array($b) || !is_string($b['title']??null) || trim($b['title'])===''){$resultat[$isbn]=null;continue;}
                    $auteurs=[];foreach(array_slice($b['authors']??[],0,10) as $a){if(is_string($a['name']??null)){$auteurs[]=mb_substr($a['name'],0,255);}}
                    preg_match('/\b(1[0-9]{3}|20[0-9]{2})\b/',(string)($b['publish_date']??''),$annee);
                    $resultat[$isbn]=['isbn'=>$isbn,'titre'=>mb_substr($b['title'],0,255),'auteurs'=>implode('; ',$auteurs),'editeur'=>mb_substr((string)($b['publishers'][0]['name']??''),0,255),'annee'=>isset($annee[1])?(int)$annee[1]:null,'langue'=>'','couverture'=>'https://covers.openlibrary.org/b/isbn/'.$isbn.'-M.jpg'];
                }
                return $resultat;
            }catch(\Throwable $e){throw new RegleMetierException('Open Library est indisponible ou a renvoyé une réponse inexploitable. Réessayez plus tard.',0,$e);}
        });
    }
    public function lireListe(string $texte):array
    {
        if(strlen($texte)>65536){throw new RegleMetierException('Liste limitée à 64 Ko.');}
        $lignes=preg_split('/\r\n|\r|\n/',$texte);
        $resultat=[];
        foreach($lignes as $ligne){
            $ligne=trim($ligne,"\xEF\xBB\xBF \t");
            if($ligne===''){continue;}
            $champ=str_getcsv($ligne,str_contains($ligne,';')?';':',','"','')[0]??'';
            if(strtolower(trim($champ))==='isbn'){continue;}
            $resultat[]=trim($champ);
            if(count($resultat)>20){throw new RegleMetierException('Vingt lignes maximum par lot.');}
        }
        if(!$resultat){throw new RegleMetierException('La liste est vide.');}
        return $resultat;
    }
}