<?php

namespace App\Controller\Admin;

use App\Entity\Tenant;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, BooleanField, EmailField, TextField, TextareaField};

final class TenantCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return Tenant::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Locataire')->setEntityLabelInPlural('Locataires'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('archived'); }
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('firstName', 'Prénom');
        yield TextField::new('lastName', 'Nom');
        yield EmailField::new('email', 'Email');
        yield TextField::new('phone', 'Téléphone');
        yield TextareaField::new('address', 'Adresse actuelle')->hideOnIndex();
        yield self::date('birthDate', 'Date de naissance')->hideOnIndex();
        yield TextField::new('occupation', 'Profession')->hideOnIndex();
        yield TextField::new('guarantorName', 'Nom du garant')->hideOnIndex();
        yield TextareaField::new('guarantorContact', 'Coordonnées du garant')->hideOnIndex();
        yield TextareaField::new('emergencyContact', 'Contact en cas d’urgence')->hideOnIndex();
        yield TextareaField::new('notes', 'Notes de gestion')->hideOnIndex();
        yield BooleanField::new('archived', 'Archivé')->renderAsSwitch(false);
        yield AssociationField::new('leases', 'Historique des baux')->onlyOnDetail();
        yield AssociationField::new('documents', 'Pièces du dossier')->onlyOnDetail();
    }
}
