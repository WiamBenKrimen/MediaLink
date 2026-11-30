<?php
declare(strict_types=1);
namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Dto\{SearchDto,EntityDto};
use EasyCorp\Bundle\EasyAdminBundle\Collection\{FieldCollection,FilterCollection};
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class AdherentCrudController extends CompteCrudController
{
    public function configureFields(string $pageName): iterable
    {
        foreach(parent::configureFields($pageName) as $field) {
            if ($field instanceof ChoiceField) { continue; }
            yield $field;
        }
    }
    public function createIndexQueryBuilder(SearchDto $search,EntityDto $entity,FieldCollection $fields,FilterCollection $filters): QueryBuilder
    {
        return parent::createIndexQueryBuilder($search,$entity,$fields,$filters)->andWhere('entity.roles LIKE :adherent')->andWhere('entity.roles NOT LIKE :admin')->andWhere('entity.roles NOT LIKE :bibliothecaire')->setParameter('adherent','%ROLE_ADHERENT%')->setParameter('admin','%ROLE_ADMIN%')->setParameter('bibliothecaire','%ROLE_BIBLIOTHECAIRE%');
    }
}
