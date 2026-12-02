<?php

namespace App\Controller\Admin;

use App\Entity\Inspection;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, ChoiceField, DateTimeField, TextareaField};

final class InspectionCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return Inspection::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('État des lieux')->setEntityLabelInPlural('États des lieux'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('lease')->add('type')->add('date'); }
    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)
            ->update(Crud::PAGE_INDEX, Action::EDIT, static fn (Action $a) => $a->displayIf(static fn (Inspection $i) => !$i->finalizedAt))
            ->add(Crud::PAGE_INDEX, Action::new('finalize', 'Finaliser')->linkToRoute('inspection_finalize', static fn (Inspection $i) => ['id' => $i->id])->displayIf(static fn (Inspection $i) => !$i->finalizedAt))
            ->add(Crud::PAGE_INDEX, Action::new('pdf', 'PDF')->linkToRoute('inspection_pdf', static fn (Inspection $i) => ['id' => $i->id])->displayIf(static fn (Inspection $i) => (bool) $i->finalizedAt))
            ->add(Crud::PAGE_INDEX, Action::new('copy', 'Nouvelle version')->linkToRoute('inspection_copy', static fn (Inspection $i) => ['id' => $i->id]));
    }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('lease', 'Bail');
        yield ChoiceField::new('type', 'Type')->setChoices(['Entrée' => 'entrée', 'Sortie' => 'sortie']);
        yield self::date('date', 'Date');
        yield TextareaField::new('participants', 'Noms des participants');
        yield TextareaField::new('keys', 'Clés et accès')->hideOnIndex();
        yield TextareaField::new('notes', 'Observations')->hideOnIndex();
        yield DateTimeField::new('finalizedAt', 'Finalisé le')->hideOnForm();
    }
}
