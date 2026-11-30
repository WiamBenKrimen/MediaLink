<?php
declare(strict_types=1);
namespace App\DataFixtures;
use App\Entity\{Mediatheque,Oeuvre,Edition,Exemplaire,Contributeur,Contribution,Utilisateur,FormuleAbonnement,Abonnement,Emprunt};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Jeu de démonstration synthétique ; aucune donnée personnelle réelle. */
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
        for ($i=0;$i<150;++$i) {
            $a=(new Contributeur())->setNom('Auteur de démonstration '.sprintf('%03d',$i+1));
            $gestionnaire->persist($a); $contributeurs[]=$a;
        }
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
        $oeuvres=[]; $editions=[]; $exemplaires=[];
        $sujets=['Les jardins','Le voyage','Les horizons','La mémoire','Les lumières','Le secret','Les chemins','Le silence','Les saisons','La traversée'];
        $complements=['du Nord','de la cité','des étoiles','du printemps','des îles','de la montagne','des marées','du désert','de la forêt','du quartier'];
        for ($i=0;$i<300;++$i) {
            $o=(new Oeuvre())->setTitre($sujets[$i%10].' '.$complements[intdiv($i,10)%10].($i>=100?' — cycle '.(intdiv($i,100)+1):''))->setDescription('Document fictif de démonstration du catalogue MediaLink. Une exploration des lieux, des rencontres et de la transmission, destinée à illustrer les parcours de recherche du réseau.')->setTypeDocument(['LIVRE','LIVRE','BD','DVD'][$i%4])->setArchivee(false);
            $gestionnaire->persist($o); $oeuvres[]=$o;
            $c=(new Contribution())->setOeuvre($o)->setContributeur($contributeurs[$i%150])->setRoleContributeur('AUTEUR');
            $gestionnaire->persist($c);
        }
        for ($i=0;$i<400;++$i) {
            $e=(new Edition())->setOeuvre($oeuvres[$i%300])->setIsbn(null)->setEditeur(['Éditions du Rivage (démo)','Atelier des Lettres (démo)','Collection Images (démo)'][$i%3])->setAnneePublication(2000+$i%27)->setLangue($i%9===0?'ar':'fr');
            $gestionnaire->persist($e); $editions[]=$e;
            for ($j=0;$j<2;++$j) {
                $x=(new Exemplaire())->setEdition($e)->setMediatheque($sites[$j])->setCodeBarres('ML'.sprintf('%06d',$i*2+$j+1))->setStatut('DISPONIBLE')->setEtatPhysique('BON')->setPrixRemplacement('120.00');
                $gestionnaire->persist($x); $exemplaires[]=$x;
            }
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