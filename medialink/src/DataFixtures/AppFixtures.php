<?php
declare(strict_types=1);
namespace App\DataFixtures;
use App\Entity\{Mediatheque,Oeuvre,Edition,Exemplaire,Contributeur,Contribution,Utilisateur,FormuleAbonnement,Abonnement,Emprunt};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Bibliographie authentique ; activité métier et comptes de démonstration fictifs. */
final class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hacheur,
        #[Autowire('%env(DEMO_PASSWORD)%')] private string $motDePasse,
    ) {}
    public function load(ObjectManager $gestionnaire): void
    {
        if (strlen($this->motDePasse) < 16) {
            throw new \RuntimeException('DEMO_PASSWORD doit contenir au moins 16 caractères.');
        }
        $maintenant=new \DateTimeImmutable('today',new \DateTimeZone('Africa/Casablanca'));
        $sites=[];
        foreach (['Médiathèque du Centre'=>'12, avenue des Arts','Médiathèque du Nord'=>'8, rue des Jardins'] as $nom=>$adresse) {
            $site=(new Mediatheque())->setNom($nom)->setAdresse($adresse);
            $gestionnaire->persist($site); $sites[]=$site;
        }
        $formules=[];
        foreach ([['Standard',3,14],['Premium',5,21],['Famille',8,30]] as [$nom,$quota,$duree]) {
            $formule=(new FormuleAbonnement())->setNom($nom)->setMaxEmprunts($quota)->setDureePretJours($duree);
            $gestionnaire->persist($formule); $formules[]=$formule;
        }
        $contributeurs=[];
        $utilisateurs=[];
        // Un hachage unique suffit pour ce jeu fictif ; aucun mot de passe n'est conservé en clair.
        $hachage=$this->hacheur->hashPassword(new Utilisateur(),$this->motDePasse);
        for ($i=0;$i<205;++$i) {
            $role=$i===204?'ROLE_ADMIN':($i>=200?'ROLE_BIBLIOTHECAIRE':'ROLE_ADHERENT');
            $email=$i===204?'admin@medialink.test':($i===200?'bibliothecaire@medialink.test':($i===0?'adherent@medialink.test':'compte'.($i+1).'@medialink.test'));
            $u=(new Utilisateur())->setNom('Exemple '.($i+1))->setPrenom(['Camille','Nour','Sami','Lina'][$i%4])->setEmail($email)->setMotDePasse($hachage)->setRoles([$role])->setActif(true);
            $gestionnaire->persist($u); $utilisateurs[]=$u;
            if ($i<200) {
                $abonnement=(new Abonnement())->setUtilisateur($u)->setFormule($formules[$i%3])->setDateDebut($maintenant->modify('-300 days'))->setDateFin($maintenant->modify($i<160?'+65 days':'-10 days'));
                $gestionnaire->persist($abonnement);
            }
        }
        $catalogue=json_decode(file_get_contents(dirname(__DIR__,2).'/resources/catalogue/catalogue.json'),true,512,JSON_THROW_ON_ERROR);
        if(count($catalogue)!==300)throw new \RuntimeException('Le manifeste authentique doit contenir 300 œuvres.');
        $oeuvres=[]; $editions=[]; $exemplaires=[];
        foreach($catalogue as $d) {
            $o=(new Oeuvre())->setTitre($d['title'])->setDescription($d['description']??null)->setTypeDocument($d['type'])->setArchivee(false);
            $gestionnaire->persist($o);$oeuvres[]=$o;
            $e=(new Edition())->setOeuvre($o)->setIsbn($d['isbn']??null)->setEditeur($d['publisher']??null)->setAnneePublication($d['year']??null)->setLangue($d['language']??null)->setUrlCouverture($d['cover']??null)->setSourceUrl($d['source'])->setSourceIdentifiant($d['source'])->setMetadonneesSource($d);
            $gestionnaire->persist($e);$editions[]=$e;
            $deja=[];
            foreach($d['contributors'] as $a) {
                $cle=mb_strtolower($a['name']).'|'.$a['role'];if(isset($deja[$cle]))continue;$deja[$cle]=true;
                if(!isset($contributeurs[$a['name']])){$contributeurs[$a['name']]=(new Contributeur())->setNom($a['name']);$gestionnaire->persist($contributeurs[$a['name']]);}
                $gestionnaire->persist((new Contribution())->setOeuvre($o)->setContributeur($contributeurs[$a['name']])->setRoleContributeur($a['role']));
            }
        }
        for($i=0;$i<800;++$i) {
            $x=(new Exemplaire())->setEdition($editions[$i%300])->setMediatheque($sites[(intdiv($i,300)+$i)%2])->setCodeBarres('ML'.sprintf('%06d',$i+1))->setStatut('DISPONIBLE')->setEtatPhysique('BON')->setPrixRemplacement('120.00');
            $gestionnaire->persist($x);$exemplaires[]=$x;
        }
        for ($i=0;$i<500;++$i) {
            $enCours=$i>=400;
            $utilisateur=$utilisateurs[$i%160];
            $x=$exemplaires[$i];
            $date=$maintenant->modify('-'.($enCours?($i%25+1):($i%200+40)).' days');
            $duree=$formules[($i%160)%3]->getDureePretJours();
            $p=(new Emprunt())->setUtilisateur($utilisateur)->setExemplaire($x)->setDateEmprunt($date)->setDateRetourPrevue($date->modify("+$duree days"))->setStatut($enCours?'EN_COURS':'RETOURNE')->setNbProlongations(0);
            if ($enCours) { $x->setStatut('EMPRUNTE'); } else { $p->setDateRetourEffective($date->modify('+10 days')); }
            $gestionnaire->persist($p);
        }
        $gestionnaire->flush();
    }
}