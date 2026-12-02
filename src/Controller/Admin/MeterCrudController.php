<?php

namespace App\Controller\Admin;

use App\Entity\Meter;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, ChoiceField, TextField};

final class MeterCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return Meter::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Compteur')->setEntityLabelInPlural('Compteurs'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('property')->add('energy'); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('property', 'Bien');
        yield TextField::new('serial', 'Identifiant / numéro');
        yield ChoiceField::new('energy', 'Énergie')->setChoices(['Électricité' => 'Électricité', 'Gaz' => 'Gaz', 'Eau froide' => 'Eau froide']);
        yield ChoiceField::new('unit', 'Unité')->setChoices(['m³' => 'm³', 'kWh' => 'kWh']);
        yield self::date('startsAt', 'Mise en service');
        yield self::date('endsAt', 'Retrait');
        yield self::decimal('unitPrice', 'Tarif unitaire indicatif', 6)->hideOnIndex();
        yield self::decimal('monthlyFixedCost', 'Frais fixes mensuels indicatifs')->hideOnIndex();
    }
}
