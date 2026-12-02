<?php

namespace App\Controller\Admin;

use App\Entity\Task;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, ChoiceField, TextField, TextareaField};

final class TaskCrudController extends PilotaCrudController
{
    public static function getEntityFqcn(): string { return Task::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInSingular('Tâche / intervention')->setEntityLabelInPlural('Tâches et interventions'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('property')->add('status')->add('dueAt'); }
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre');
        yield AssociationField::new('property', 'Bien');
        yield AssociationField::new('lease', 'Bail')->hideOnIndex();
        yield ChoiceField::new('status', 'Statut')->setChoices(['À faire' => 'À faire', 'En cours' => 'En cours', 'Terminé' => 'Terminé']);
        yield self::date('dueAt', 'Date cible');
        yield TextareaField::new('description', 'Description')->hideOnIndex();
        yield AssociationField::new('expense', 'Dépense / coût lié')->hideOnIndex();
    }
}
