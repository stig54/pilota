<?php

namespace App\Controller\Admin;

use App\Entity\DepositMovement;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, ChoiceField, TextareaField};

final class DepositMovementCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return DepositMovement::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Mouvement de dépôt')->setEntityLabelInPlural('Dépôts de garantie'); }
    public function configureActions(Actions $actions): Actions { return parent::configureActions($actions)->disable(Action::EDIT); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('lease', 'Bail');
        yield ChoiceField::new('type', 'Mouvement')->setChoices(['Encaissement' => 'encaissement', 'Restitution' => 'restitution']);
        yield self::decimal('amount', 'Montant dans la devise du bail');
        yield self::date('date', 'Date');
        yield TextareaField::new('notes', 'Notes')->hideOnIndex();
    }
}
