<?php

namespace App\Controller\Admin;

use App\Entity\Payment;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, DateTimeField, TextField, TextareaField};

final class PaymentCrudController extends ReadOnlyCrudController
{
    public static function getEntityFqcn(): string { return Payment::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInPlural('Historique des paiements')->setEntityLabelInSingular('Paiement'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('due')->add('paidAt')->add('method'); }
    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->add(Crud::PAGE_INDEX, Action::new('cancel', 'Annuler')->linkToRoute('finance_cancel', static fn (Payment $p) => ['id' => $p->id])->displayIf(static fn (Payment $p) => !$p->cancelledAt));
    }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('due', 'Échéance et devise');
        yield self::decimal('amount', 'Montant');
        yield self::date('paidAt', 'Date du paiement');
        yield TextField::new('method', 'Moyen');
        yield TextField::new('reference', 'Référence');
        yield DateTimeField::new('cancelledAt', 'Annulé le');
        yield TextareaField::new('cancellationReason', 'Motif')->hideOnIndex();
    }
}
