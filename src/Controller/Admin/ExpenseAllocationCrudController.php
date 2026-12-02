<?php

namespace App\Controller\Admin;

use App\Entity\ExpenseAllocation;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud};
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;

final class ExpenseAllocationCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return ExpenseAllocation::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Affectation de charge')->setEntityLabelInPlural('Affectation des charges récupérables'); }
    public function configureActions(Actions $actions): Actions { return parent::configureActions($actions)->disable(Action::EDIT); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('expense', 'Dépense');
        yield AssociationField::new('lease', 'Bail');
        yield self::decimal('amount', 'Montant affecté');
        yield AssociationField::new('settlement', 'Régularisation')->hideOnForm();
    }
}
