<?php

namespace App\Controller\Admin;

use App\Entity\Receipt;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, DateTimeField, TextField};

final class ReceiptCrudController extends ReadOnlyCrudController
{
    public static function getEntityFqcn(): string { return Receipt::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInPlural('Quittances et reçus')->setEntityLabelInSingular('Document de paiement'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('due')->add('type')->add('issuedAt'); }
    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->add(Crud::PAGE_INDEX, Action::new('pdf', 'Télécharger PDF')->linkToRoute('finance_receipt_pdf', static fn (Receipt $r) => ['id' => $r->id]));
    }
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('number', 'Numéro');
        yield TextField::new('type', 'Type');
        yield AssociationField::new('due', 'Échéance');
        yield DateTimeField::new('issuedAt', 'Émis le');
        yield DateTimeField::new('cancelledAt', 'Annulé le');
    }
}
