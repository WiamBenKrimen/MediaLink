<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(dirname(__DIR__).'/.env');
$kernel=new App\Kernel($_SERVER['APP_ENV']??'prod',false);
$kernel->boot();
$db=$kernel->getContainer()->get('doctrine')->getConnection();
if((int)$db->fetchOne('SELECT COUNT(*) FROM utilisateur')!==0 || (int)$db->fetchOne('SELECT COUNT(*) FROM oeuvre')!==0){
    fwrite(STDERR,"Refus : cette base contient déjà des données. Aucun chargement effectué.\n");exit(1);
}
$kernel->shutdown();
passthru('php bin/console doctrine:fixtures:load --append --no-interaction',$code);
exit($code);
