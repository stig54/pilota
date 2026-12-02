<?php

namespace App\Controller\Admin;

use App\Entity\Investor;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud};
use EasyCorp\Bundle\EasyAdminBundle\Field\{EmailField, TextField, TextareaField};

final class InvestorCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return Investor::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Profil bailleur')->setEntityLabelInPlural('Profil bailleur'); }
    public function configureActions(Actions $actions): Actions { return parent::configureActions($actions)->disable(Action::NEW); }
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom ou raison sociale');
        yield EmailField::new('email', 'Email de connexion');
        yield TextareaField::new('address', 'Adresse du bailleur')->setHelp('Obligatoire pour émettre une quittance.');
        yield TextField::new('phone', 'Téléphone');
    }
}
