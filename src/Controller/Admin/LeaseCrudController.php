<?php

namespace App\Controller\Admin;

use App\Entity\Lease;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, ChoiceField, IntegerField, TextareaField, TextField};

final class LeaseCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return Lease::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Bail')->setEntityLabelInPlural('Baux'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('property')->add('status')->add('currency'); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('property', 'Bien');
        yield AssociationField::new('tenants', 'Locataires / colocataires')->setFormTypeOption('by_reference', true)->hideOnIndex();
        yield TextField::new('tenantNames', 'Locataires')->onlyOnIndex();
        yield ChoiceField::new('type', 'Type')->setChoices(['Vide' => 'Vide', 'Meublé' => 'Meublé', 'Autre' => 'Autre']);
        yield self::date('startsAt', 'Début');
        yield self::date('endsAt', 'Fin')->setHelp('Vide pour un bail sans date de fin. Après génération, la fin ne doit pas recalculer une échéance existante. Statut terminé uniquement à la fin effective.');
        yield IntegerField::new('dueDay', 'Jour d’échéance')->hideOnIndex();
        yield ChoiceField::new('currency', 'Devise')->setChoices(['EUR' => 'EUR', 'PLN' => 'PLN'])->setHelp('Doit correspondre à la devise du bien.');
        yield self::decimal('rent', 'Loyer mensuel hors charges');
        yield self::decimal('charges', 'Charges mensuelles');
        yield ChoiceField::new('chargeMode', 'Mode des charges')->setChoices(['Provisions' => 'provisions', 'Forfait' => 'forfait'])->hideOnIndex();
        yield self::decimal('deposit', 'Dépôt de garantie')->hideOnIndex();
        yield ChoiceField::new('status', 'Statut')->setChoices(['Brouillon' => 'brouillon', 'Actif' => 'actif', 'Terminé' => 'terminé']);
        yield TextareaField::new('notes', 'Conditions et notes')->hideOnIndex();
    }
}
