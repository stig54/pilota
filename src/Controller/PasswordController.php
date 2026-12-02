<?php

namespace App\Controller;

use App\Entity\{AuditEvent, Investor};
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\{PasswordType, RepeatedType};
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;

final class PasswordController extends AbstractController
{
    #[AdminRoute('/compte/mot-de-passe', name: 'account_password', options: ['methods' => ['GET', 'POST']])]
    public function change(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $user = $this->getUser();
        if (!$user instanceof Investor) { throw $this->createAccessDeniedException(); }
        $form = $this->createFormBuilder()
            ->add('current', PasswordType::class, ['label' => 'Mot de passe actuel', 'attr' => ['autocomplete' => 'current-password']])
            ->add('new', RepeatedType::class, ['type' => PasswordType::class,
                'first_options' => ['label' => 'Nouveau mot de passe', 'attr' => ['autocomplete' => 'new-password']],
                'second_options' => ['label' => 'Confirmer le nouveau mot de passe', 'attr' => ['autocomplete' => 'new-password']],
                'constraints' => [new Assert\Length(min: 12, max: 128)], 'invalid_message' => 'Les mots de passe ne correspondent pas.'])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            if (!$hasher->isPasswordValid($user, $data['current'])) { throw new \DomainException('Le mot de passe actuel est incorrect.'); }
            $user->password = $hasher->hashPassword($user, $data['new']);
            $em->persist(new AuditEvent('compte.mot-de-passe', ['investor' => $user->id]));
            $em->flush();
            $this->addFlash('success', 'Mot de passe changé. Le fichier d’accès initial ne contient plus un mot de passe valide.');
            return $this->redirectToRoute('admin');
        }
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Changer le mot de passe', 'description' => '12 caractères minimum. Utilisez un mot de passe unique.']);
    }
}
