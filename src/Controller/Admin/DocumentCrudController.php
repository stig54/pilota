<?php

namespace App\Controller\Admin;

use App\Entity\Document;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Action, Actions, Crud, Filters};
use EasyCorp\Bundle\EasyAdminBundle\Field\{AssociationField, DateTimeField, IntegerField, TextField};

final class DocumentCrudController extends ReadOnlyCrudController
{
    public static function getEntityFqcn(): string { return Document::class; }
    public function configureCrud(Crud $crud): Crud { return parent::configureCrud($crud)->setEntityLabelInPlural('Documents privés')->setEntityLabelInSingular('Document'); }
    public function configureFilters(Filters $filters): Filters { return $filters->add('property')->add('tenant')->add('lease')->add('inspection'); }
    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->add(Crud::PAGE_INDEX, Action::new('download', 'Télécharger')->linkToRoute('document_download', static fn (Document $d) => ['id' => $d->id]));
    }
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom');
        yield TextField::new('category', 'Catégorie');
        yield TextField::new('mimeType', 'Format');
        yield IntegerField::new('size', 'Taille (octets)');
        yield AssociationField::new('property', 'Bien');
        yield AssociationField::new('tenant', 'Locataire');
        yield AssociationField::new('lease', 'Bail')->hideOnIndex();
        yield AssociationField::new('inspection', 'État des lieux')->hideOnIndex();
        yield AssociationField::new('expense', 'Dépense liée')->hideOnIndex();
        yield DateTimeField::new('uploadedAt', 'Ajouté le');
    }
}
