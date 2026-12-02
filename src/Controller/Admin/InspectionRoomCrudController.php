<?php

namespace App\Controller\Admin;

use App\Entity\InspectionRoom;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, ChoiceField, TextField, TextareaField};

final class InspectionRoomCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return InspectionRoom::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Pièce')->setEntityLabelInPlural('Pièces et équipements'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('inspection'); }
    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('inspection', 'État des lieux');
        yield TextField::new('name', 'Pièce');
        yield ChoiceField::new('condition', 'État')->setChoices(['Neuf' => 'Neuf', 'Bon' => 'Bon', 'Usagé' => 'Usagé', 'Dégradé' => 'Dégradé']);
        yield TextareaField::new('equipment', 'Équipements et surfaces');
        yield TextareaField::new('notes', 'Observations');
    }
}
