<?php

namespace App\Controller\Admin;

use App\Entity\ChargeSettlement;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, DateTimeField, TextField};

final class ChargeSettlementCrudController extends ReadOnlyCrudController
{
    public static function getEntityFqcn(): string { return ChargeSettlement::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInPlural('Régularisations')->setEntityLabelInSingular('Régularisation'); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('lease', 'Bail et devise');
        yield TextField::new('fromMonth', 'Du mois');
        yield TextField::new('toMonth', 'Au mois');
        yield self::decimal('expenses', 'Charges récupérables');
        yield self::decimal('paidProvisions', 'Provisions payées');
        yield self::decimal('balance', 'Solde à réclamer (+) / rendre (-)');
        yield DateTimeField::new('createdAt', 'Finalisée le');
    }
}
