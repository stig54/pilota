<?php

namespace App\Controller\Admin;

use App\Entity\MeterReading;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, TextareaField};

final class MeterReadingCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return MeterReading::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Relevé')->setEntityLabelInPlural('Relevés de compteurs'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('meter')->add('readAt'); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('meter', 'Compteur');
        yield self::date('readAt', 'Date du relevé');
        yield self::decimal('value', 'Index dans l’unité du compteur', 3);
        yield TextareaField::new('notes', 'Observations')->hideOnIndex();
    }
}
