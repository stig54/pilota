<?php

namespace App\Controller\Admin;

use App\Entity\RentRevision;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, TextField, TextareaField};

final class RentRevisionCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return RentRevision::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Révision de loyer')->setEntityLabelInPlural('Révisions futures'); }
    public function configureActions(Actions $actions): Actions { return parent::configureActions($actions)->disable(Action::EDIT); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('lease', 'Bail');
        yield TextField::new('month', 'Mois d’effet (AAAA-MM)')->setHelp('Mois futur, sans échéance déjà générée.');
        yield self::decimal('rent', 'Nouveau loyer hors charges');
        yield TextareaField::new('reason', 'Motif');
    }
}
