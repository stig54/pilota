<?php

namespace App\Controller;

use App\Entity\{AuditEvent, Document, Expense, Inspection, Lease, Property, Tenant};
use App\Service\DocumentStorage;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, FileType, TextType};
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Form\FormError;

final class DocumentController extends AbstractController
{
    #[AdminRoute('/documents/ajouter', name: 'document_upload', options: ['methods' => ['GET', 'POST']])]
    public function upload(Request $request, EntityManagerInterface $em, ValidatorInterface $validator, DocumentStorage $storage): Response
    {
        $form = $this->createFormBuilder()
            ->add('name', TextType::class, ['label' => 'Nom', 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 180)]])
            ->add('category', ChoiceType::class, ['label' => 'Catégorie', 'choices' => ['Justificatif' => 'Justificatif', 'Photo' => 'Photo', 'Contrat signé' => 'Contrat signé', 'État des lieux signé' => 'État des lieux signé', 'Facture' => 'Facture']]);
        foreach (['property' => [Property::class, 'Bien'], 'tenant' => [Tenant::class, 'Locataire'], 'lease' => [Lease::class, 'Bail'], 'inspection' => [Inspection::class, 'État des lieux'], 'expense' => [Expense::class, 'Dépense / facture']] as $name => [$class, $label]) {
            $form->add($name, EntityType::class, ['class' => $class, 'label' => $label, 'required' => false]);
        }
        $form = $form->add('file', FileType::class, ['label' => 'Fichier PDF, JPEG ou PNG (10 Mo maximum)', 'constraints' => [new Assert\NotNull(), new Assert\File(maxSize: '10M', mimeTypes: ['application/pdf', 'image/jpeg', 'image/png'])]])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            if (in_array($data['file']->getMimeType(), ['image/jpeg', 'image/png'], true)) {
                $errors = $validator->validate($data['file'], new Assert\Image(maxPixels: 20000000));
                foreach ($errors as $error) { $form->get('file')->addError(new FormError($error->getMessage())); }
                if (count($errors) > 0) {
                    return $this->render('document/upload.html.twig', ['form' => $form, 'title' => 'Ajouter un document privé'], new Response(status: 422));
                }
            }
            if (!$data['property'] && !$data['tenant'] && !$data['lease'] && !$data['inspection'] && !$data['expense']) {
                throw new \DomainException('Rattachez le document à au moins un dossier.');
            }
            $relatedProperty = $data['inspection']?->lease->property ?? $data['lease']?->property ?? $data['expense']?->property;
            if (($data['property'] && $relatedProperty && $data['property'] !== $relatedProperty) ||
                ($data['lease'] && $data['inspection'] && $data['lease'] !== $data['inspection']->lease) ||
                ($data['expense'] && $relatedProperty && $data['expense']->property !== $relatedProperty)) {
                throw new \DomainException('Les dossiers sélectionnés ne correspondent pas au même bien ou bail.');
            }
            $data['property'] ??= $relatedProperty;
            if ($data['inspection']?->finalizedAt && $data['category'] !== 'État des lieux signé') {
                throw new \DomainException('L’état des lieux finalisé est figé. Ajoutez seulement sa version signée ou créez une nouvelle version.');
            }
            $directory = $storage->directory();
            if (!is_dir($directory) && !mkdir($directory, 0700, true)) { throw new \RuntimeException('Impossible de créer le stockage privé.'); }
            $document = new Document();
            foreach (['name', 'category', 'property', 'tenant', 'lease', 'inspection', 'expense'] as $field) { $document->$field = $data[$field]; }
            $document->mimeType = $data['file']->getMimeType();
            $document->size = $data['file']->getSize();
            $document->storageName = bin2hex(random_bytes(24));
            $old = umask(0077);
            $data['file']->move($directory, $document->storageName);
            umask($old);
            try {
                $em->wrapInTransaction(function () use ($em, $document): void {
                    if ($document->inspection) {
                        $em->lock($document->inspection, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
                        $em->refresh($document->inspection);
                        if ($document->inspection->finalizedAt && $document->category !== 'État des lieux signé') {
                            throw new \DomainException('L’état des lieux vient d’être finalisé ; aucune photographie supplémentaire ajoutée.');
                        }
                    }
                    $em->persist($document);
                    $em->persist(new AuditEvent('document.téléversement', ['category' => $document->category, 'size' => $document->size]));
                });
            } catch (\Doctrine\DBAL\Exception|\DomainException $exception) {
                unlink($directory.'/'.$document->storageName);
                throw $exception;
            }
            $this->addFlash('success', 'Document conservé dans le dossier privé.');
            return $this->redirectToRoute('admin');
        }
        return $this->render('document/upload.html.twig', ['form' => $form, 'title' => 'Ajouter un document privé']);
    }
    #[AdminRoute('/documents/{id}', name: 'document_download', options: ['methods' => ['GET'], 'requirements' => ['id' => '\d+']])]
    public function download(Document $document, DocumentStorage $storage): Response
    {
        $path = $storage->path($document);
        if (!is_file($path)) { throw $this->createNotFoundException('Document indisponible dans le stockage.'); }
        $extension = match ($document->mimeType) { 'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', default => throw new \DomainException('Format de document non autorisé.') };
        $response = $this->file($path, 'document-'.$document->id.'.'.$extension);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }
}
