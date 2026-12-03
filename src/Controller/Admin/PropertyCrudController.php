<?php

namespace App\Controller\Admin;

use App\Entity\Property;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, BooleanField, ChoiceField, FormField, IntegerField, TextField, TextareaField};
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Filter\{BooleanFilter, ChoiceFilter, TextFilter};

final class PropertyCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return Property::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Bien')->setEntityLabelInPlural('Biens'); }
    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('country', 'Pays')->setChoices(['France' => 'FR', 'Pologne' => 'PL']))
            ->add(ChoiceFilter::new('currency', 'Devise')->setChoices(['Euro' => 'EUR', 'Złoty' => 'PLN']))
            ->add(TextFilter::new('city', 'Ville'))->add(BooleanFilter::new('archived', 'Archivé'));
    }
    public function configureFields(string $pageName): iterable
    {
        yield FormField::addFieldset('Identification et localisation');
        yield TextField::new('name', 'Nom du bien');
        yield ChoiceField::new('type', 'Type')->setChoices(['Appartement' => 'Appartement', 'Maison' => 'Maison', 'Autre' => 'Autre']);
        yield TextField::new('address', 'Adresse');
        yield TextField::new('postalCode', 'Code postal')->hideOnIndex();
        yield TextField::new('city', 'Ville');
        yield ChoiceField::new('country', 'Pays')->setChoices(['France' => 'FR', 'Pologne' => 'PL']);
        yield ChoiceField::new('currency', 'Devise')->setChoices(['Euro — EUR' => 'EUR', 'Złoty — PLN' => 'PLN']);
        yield self::decimal('surface', 'Surface (m²)')->hideOnIndex();
        yield IntegerField::new('rooms', 'Nombre de pièces')->hideOnIndex();
        yield FormField::addFieldset('Acquisition et coûts annuels');
        yield self::date('acquiredAt', 'Date d’acquisition')->hideOnIndex();
        yield self::decimal('acquisitionPrice', 'Prix d’acquisition')->hideOnIndex()->setHelp('Dans la devise du bien ; laisser vide si inconnu.');
        yield self::decimal('estimatedValue', 'Valeur actuelle estimée')->hideOnIndex()->setHelp('Dans la devise du bien ; laisser vide si inconnue.');
        yield self::decimal('acquisitionFees', 'Frais d’acquisition')->hideOnIndex();
        yield self::decimal('annualPropertyTax', 'Taxe foncière annuelle')->hideOnIndex();
        yield TextField::new('insurer', 'Assureur')->hideOnIndex();
        yield TextField::new('insuranceReference', 'Référence assurance')->hideOnIndex();
        yield self::decimal('annualInsurance', 'Coût annuel assurance')->hideOnIndex();
        yield self::date('insuranceExpiresAt', 'Échéance assurance')->hideOnIndex();
        yield TextareaField::new('notes', 'Notes')->hideOnIndex();
        yield BooleanField::new('archived', 'Archivé')->renderAsSwitch(false);
        yield self::decimal('grossYield', 'Rendement brut indicatif (%)')->onlyOnDetail()->setHelp('Loyer contractuel courant annualisé hors charges / prix et frais. Hors fiscalité, vacance et dépenses ; indisponible si données manquantes.');
        yield AssociationField::new('leases', 'Historique des baux')->onlyOnDetail();
        yield AssociationField::new('documents', 'Documents privés liés')->onlyOnDetail();
    }
}
