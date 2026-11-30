<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(dirname(__DIR__,2).'/.env');
$kernel=new App\Kernel('test',false);$kernel->boot();
$conteneur=$kernel->getContainer()->get('test.service_container');
$conteneur->set(App\Service\HorlogeMetier::class,new App\Service\HorlogeMetier(new Symfony\Component\Clock\MockClock('2026-11-30 10:00:00 Africa/Casablanca')));
[, $utilisateur,$exemplaire,$signal]=$argv;
touch($signal.'.'.getmypid());
$limite=microtime(true)+10;
while(!is_file($signal)){if(microtime(true)>$limite){exit(2);}usleep(1000);}
try{$conteneur->get(App\Service\EmpruntService::class)->emprunter((int)$utilisateur,(int)$exemplaire);echo 'ok';}
catch(App\Exception\RegleMetierException){echo 'refuse';}
$kernel->shutdown();
