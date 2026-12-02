<?php

namespace App\Controller;

use App\Entity\{Inspection, InspectionRoom};
use App\Service\InspectionService;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};

final class InspectionController extends AbstractController
{
    #[AdminRoute('/etats-des-lieux/{id}/finaliser', name: 'inspection_finalize', options: ['methods' => ['GET', 'POST']])]
    public function finalize(Inspection $inspection, Request $request, InspectionService $service): Response
    {
        $form = $this->createFormBuilder()->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $service->finalize($inspection);
            return $this->redirectToRoute('inspection_pdf', ['id' => $inspection->id]);
        }
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Finaliser l’état des lieux', 'description' => (string) $inspection.' — Les pièces et relevés du jour seront figés. Vérifiez les photos et observations.']);
    }
    #[AdminRoute('/etats-des-lieux/{id}/pdf', name: 'inspection_pdf', options: ['methods' => ['GET']])]
    public function pdf(Inspection $inspection): Response
    {
        if (!$inspection->finalizedAt) { throw new \DomainException('Finalisez l’état des lieux avant de télécharger son PDF.'); }
        $bytes = is_resource($inspection->pdf) ? stream_get_contents($inspection->pdf) : $inspection->pdf;
        return new Response($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="etat-des-lieux-'.$inspection->id.'.pdf"', 'Cache-Control' => 'private, no-store']);
    }
    #[AdminRoute('/etats-des-lieux/{id}/copier', name: 'inspection_copy', options: ['methods' => ['GET', 'POST']])]
    public function copy(Inspection $inspection, Request $request, InspectionService $service): Response
    {
        $form = $this->createFormBuilder()->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $copy = $service->copy($inspection);
            $this->addFlash('success', 'Nouvelle version brouillon #'.$copy->id.' créée. Modifiez-la dans les états des lieux.');
            return $this->redirectToRoute('admin');
        }
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Créer une nouvelle version', 'description' => 'L’original et ses photos restent conservés. Les pièces et observations sont copiées dans un nouveau brouillon.']);
    }
    #[AdminRoute('/etats-des-lieux/comparer', name: 'inspection_compare', options: ['methods' => ['GET', 'POST']])]
    public function compare(Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createFormBuilder()->add('entry', EntityType::class, ['class' => Inspection::class, 'label' => 'Entrée'])
            ->add('exit', EntityType::class, ['class' => Inspection::class, 'label' => 'Sortie'])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            ['entry' => $entry, 'exit' => $exit] = $form->getData();
            if ($entry->lease !== $exit->lease || $entry->type !== 'entrée' || $exit->type !== 'sortie' || $exit->date < $entry->date) {
                throw new \DomainException('Choisissez une entrée puis une sortie du même bail, dans l’ordre chronologique.');
            }
            return $this->render('inspection/compare.html.twig', ['entry' => $entry, 'exit' => $exit,
                'entryRooms' => $em->getRepository(InspectionRoom::class)->findBy(['inspection' => $entry]),
                'exitRooms' => $em->getRepository(InspectionRoom::class)->findBy(['inspection' => $exit])]);
        }
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Comparer entrée / sortie', 'description' => 'Sélectionnez deux états des lieux du même bail.']);
    }
}
