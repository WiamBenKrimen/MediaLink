<?php
declare(strict_types=1);
namespace App\Filter;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\{FilterDataDto,FieldDto,EntityDto};
use EasyCorp\Bundle\EasyAdminBundle\Filter\FilterTrait;
use EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type\ChoiceFilterType;
final class CatalogueRelationFilter implements FilterInterface
{
 use FilterTrait;
 private string $mode;
 public static function new(string $property,string $label,array $choices,string $mode):self {$f=(new self())->setFilterFqcn(self::class)->setProperty($property)->setLabel($label)->setFormType(ChoiceFilterType::class)->setFormTypeOption('mapped',false)->setFormTypeOption('value_type_options.choices',$choices);$f->mode=$mode;return $f;}
 public function apply(QueryBuilder $qb,FilterDataDto $f,?FieldDto $field,EntityDto $entity):void
 {
  $a=$f->getEntityAlias();$p=$f->getParameterName();$value=$f->getValue();$negative=in_array($f->getComparison(),['!=','<>','NOT IN'],true);
  $sub=match($this->mode){
   'contributeur'=>"SELECT cr.id FROM App\\Entity\\Contribution cr WHERE cr.oeuvre=$a.id AND cr.contributeur=:$p",
   'role'=>"SELECT cr.id FROM App\\Entity\\Contribution cr WHERE cr.contributeur=$a.id AND cr.roleContributeur=:$p",
   'disponibilite'=>"SELECT cx.id FROM App\\Entity\\Exemplaire cx JOIN cx.edition ce WHERE ce.oeuvre=$a.id AND cx.statut='DISPONIBLE' AND cx.etatPhysique='BON'",
   'typeDocument'=>"SELECT ce.id FROM App\\Entity\\Edition ce JOIN ce.oeuvre co WHERE ce.id=$a.edition AND co.typeDocument=:$p",
   default=>throw new \LogicException('Filtre inconnu')};
  if($this->mode==='disponibilite'){$negative=($negative xor !(bool)$value);}else $qb->setParameter($p,$value);
  $qb->andWhere(($negative?'NOT ':'').'EXISTS ('.$sub.')');
 }
}
