<?php

namespace App\Controller\Admin;

use App\Entity\RentDue;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, TextField};

final class RentDueCrudController extends ReadOnlyCrudController
{
    public static function getEntityFqcn(): string { return RentDue::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInPlural('Échéances')->setEntityLabelInSingular('Échéance'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('lease')->add('month')->add('currency'); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('lease', 'Bail');
        yield TextField::new('month', 'Mois');
        yield self::date('dueAt', 'Date limite');
        yield self::decimal('rent', 'Loyer');
        yield self::decimal('charges', 'Charges');
        yield TextField::new('currency', 'Devise');
    }
}
