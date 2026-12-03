<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud};
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\{DateField, NumberField};

abstract class PilotaCrudController extends AbstractCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setPaginatorPageSize(25)->setDefaultSort(['id' => 'DESC'])->setDateFormat('dd/MM/yyyy');
    }
    public function configureActions(Actions $actions): Actions
    {
        $actions->add(Crud::PAGE_INDEX, Action::DETAIL);

        return static::allowsDeletion() ? $actions->disable(Action::BATCH_DELETE) : $actions->disable(Action::DELETE, Action::BATCH_DELETE);
    }
    protected static function allowsDeletion(): bool { return false; }
    protected static function decimal(string $property, string $label, int $scale = 2): NumberField
    {
        return NumberField::new($property, $label)->setNumDecimals($scale)
            ->setFormTypeOption('input', 'string')->setFormTypeOption('scale', $scale);
    }
    protected static function date(string $property, string $label): DateField
    {
        return DateField::new($property, $label)->setFormTypeOption('input', 'datetime_immutable');
    }
}
