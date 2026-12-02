<?php

namespace App\Controller\Admin;

use App\Entity\Expense;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, BooleanField, ChoiceField, TextField, TextareaField};

final class ExpenseCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return Expense::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Dépense')->setEntityLabelInPlural('Dépenses'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('property')->add('category')->add('spentAt')->add('recoverable'); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('property', 'Bien');
        yield TextField::new('label', 'Libellé');
        $choices = ['Électricité', 'Gaz', 'Eau froide', 'Taxe foncière', 'Assurance', 'Travaux', 'Copropriété', 'Autre'];
        yield ChoiceField::new('category', 'Catégorie')->setChoices(array_combine($choices, $choices));
        yield self::date('spentAt', 'Date');
        yield self::decimal('amount', 'Montant dans la devise du bien');
        yield BooleanField::new('recoverable', 'Récupérable')->renderAsSwitch(false)->setHelp('À déterminer selon le contrat et les règles locales.');
        yield TextareaField::new('notes', 'Notes')->hideOnIndex();
    }
}
