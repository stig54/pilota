<?php

namespace App\Controller;

use App\Entity\{ChargeSettlement, DepositMovement, Lease, Payment, Receipt, RentDue};
use App\Service\FinanceService;
use App\Service\Money;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, DateType, NumberType, TextType, TextareaType};
use Symfony\Component\HttpFoundation\{Request, Response, StreamedResponse};
use Symfony\Component\Validator\Constraints as Assert;

final class FinanceController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private FinanceService $finance) {}

    #[AdminRoute('/finances', name: 'finance_index', options: ['methods' => ['GET']])]
    public function index(Request $request): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $month = trim($request->query->getString('month'));
        $currency = $request->query->getString('currency');
        $country = $request->query->getString('country');
        $query = $this->em->createQueryBuilder()->select('d', 'l', 'p')->from(RentDue::class, 'd')
            ->join('d.lease', 'l')->join('l.property', 'p')->orderBy('d.dueAt', 'DESC');
        if ($month !== '') { Money::month($month); $query->andWhere('d.month = :month')->setParameter('month', $month); }
        if (in_array($currency, ['EUR', 'PLN'], true)) { $query->andWhere('d.currency = :currency')->setParameter('currency', $currency); }
        if (in_array($country, ['FR', 'PL'], true)) { $query->andWhere('p.country = :country')->setParameter('country', $country); }
        $dues = $query->setFirstResult(($page - 1) * 25)->setMaxResults(26)->getQuery()->getResult();
        $hasNext = count($dues) > 25;
        $dues = array_slice($dues, 0, 25);
        $balances = [];
        foreach ($dues as $due) { $balances[$due->id] = $this->finance->balance($due); }
        $deposits = [];
        foreach ($this->em->getRepository(DepositMovement::class)->findAll() as $movement) {
            $id = $movement->lease->id;
            $deposits[$id] ??= ['lease' => $movement->lease, 'balance' => '0.00'];
            $deposits[$id]['balance'] = $movement->type === 'encaissement'
                ? bcadd($deposits[$id]['balance'], $movement->amount, 2)
                : bcsub($deposits[$id]['balance'], $movement->amount, 2);
        }
        return $this->render('finance/index.html.twig', [
            'dues' => $dues, 'balanceById' => $balances, 'settlements' => $this->em->getRepository(ChargeSettlement::class)->findBy([], ['id' => 'DESC'], 10),
            'depositBalances' => $deposits, 'page' => $page, 'hasNext' => $hasNext, 'month' => $month, 'currency' => $currency, 'country' => $country,
        ]);
    }

    #[AdminRoute('/finances/generer', name: 'finance_generate', options: ['methods' => ['GET', 'POST']])]
    public function generate(Request $request): Response
    {
        $form = $this->createFormBuilder(['month' => (new \DateTimeImmutable())->format('Y-m')])
            ->add('month', TextType::class, ['label' => 'Mois (AAAA-MM)', 'constraints' => [new Assert\Regex('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/')]])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $count = $this->finance->generate($form->getData()['month']);
            $this->addFlash('success', $count.' échéance(s) créée(s), sans doublon.');
            return $this->redirectToRoute('finance_index');
        }
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Générer les échéances', 'description' => 'Baux non brouillons couvrant le mois. Prorata des premier et dernier mois selon les jours calendaires.']);
    }

    #[AdminRoute('/finances/paiement/{id}', name: 'finance_payment', options: ['methods' => ['GET', 'POST']])]
    public function payment(RentDue $due, Request $request): Response
    {
        $form = $this->createFormBuilder(['amount' => $this->finance->balance($due), 'paidAt' => new \DateTimeImmutable('today')])
            ->add('amount', NumberType::class, ['label' => 'Montant ('.$due->currency.')', 'input' => 'string', 'scale' => 2, 'constraints' => [new Assert\Positive()]])
            ->add('paidAt', DateType::class, ['label' => 'Date du paiement', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('method', ChoiceType::class, ['label' => 'Moyen', 'choices' => ['Virement' => 'Virement', 'Espèces' => 'Espèces', 'Chèque' => 'Chèque', 'Autre' => 'Autre']])
            ->add('reference', TextType::class, ['label' => 'Référence', 'required' => false, 'constraints' => [new Assert\Length(max: 180)]])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $this->finance->pay($due, $data['amount'], $data['paidAt'], $data['method'], $data['reference']);
            $this->addFlash('success', 'Paiement enregistré.');
            return $this->redirectToRoute('finance_index');
        }
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Enregistrer un paiement', 'description' => (string) $due.' — Solde : '.$this->finance->balance($due).' '.$due->currency]);
    }

    #[AdminRoute('/finances/annuler/{id}', name: 'finance_cancel', options: ['methods' => ['GET', 'POST']])]
    public function cancel(Payment $payment, Request $request): Response
    {
        $form = $this->createFormBuilder()->add('reason', TextareaType::class, ['label' => 'Motif de l’annulation', 'constraints' => [new Assert\NotBlank()]])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->finance->cancel($payment, $form->getData()['reason']);
            $this->addFlash('success', 'Paiement annulé, historique conservé et documents associés invalidés.');
            return $this->redirectToRoute('finance_index');
        }
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Annuler le paiement', 'description' => (string) $payment]);
    }

    #[AdminRoute('/finances/quittance/{id}', name: 'finance_receipt', options: ['methods' => ['GET', 'POST']])]
    public function receipt(RentDue $due, Request $request): Response
    {
        $form = $this->createFormBuilder()->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $receipt = $this->finance->receipt($due);
            return $this->redirectToRoute('finance_receipt_pdf', ['id' => $receipt->id]);
        }
        $type = bccomp($this->finance->balance($due), '0', 2) === 0 ? 'quittance' : 'reçu partiel (ne vaut pas quittance)';
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Émettre une '.$type, 'description' => (string) $due.' — Vérifiez votre profil bailleur avant émission.']);
    }

    #[AdminRoute('/finances/document/{id}', name: 'finance_receipt_pdf', options: ['methods' => ['GET']])]
    public function receiptPdf(Receipt $receipt): Response
    {
        if ($receipt->cancelledAt) { throw new \DomainException('Ce document a été annulé. Consultez l’historique et émettez un nouveau document après correction.'); }
        $bytes = is_resource($receipt->pdf) ? stream_get_contents($receipt->pdf) : $receipt->pdf;
        return new Response($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$receipt->number.'.pdf"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    #[AdminRoute('/finances/regularisation', name: 'finance_settlement', options: ['methods' => ['GET', 'POST']])]
    public function settlement(Request $request): Response
    {
        $form = $this->createFormBuilder()
            ->add('lease', EntityType::class, ['class' => Lease::class, 'label' => 'Bail'])
            ->add('from', TextType::class, ['label' => 'Du mois (AAAA-MM)'])
            ->add('to', TextType::class, ['label' => 'Au mois (AAAA-MM)'])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $result = $this->finance->settle($data['lease'], $data['from'], $data['to']);
            $this->addFlash('success', 'Régularisation finalisée. Solde : '.$result->balance.' '.$result->lease->currency.' (+ à réclamer, − à rendre).');
            return $this->redirectToRoute('finance_index');
        }
        return $this->render('finance/form.html.twig', ['form' => $form, 'title' => 'Régulariser les charges', 'description' => 'Affectez d’abord les dépenses récupérables, puis générez et soldez toutes les échéances de la période. Une période finalisée ne peut être régularisée deux fois.']);
    }

    #[AdminRoute('/finances/export.csv', name: 'finance_export', options: ['methods' => ['GET']])]
    public function export(): StreamedResponse
    {
        $response = new StreamedResponse(function (): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Type', 'Bien', 'Pays', 'Période', 'Montant dû', 'Montant payé', 'Solde', 'Devise'], ';', '"', '');
            foreach ($this->em->getRepository(RentDue::class)->findBy([], ['month' => 'ASC']) as $due) {
                $row = ['Échéance', $due->lease->property->name, $due->lease->property->country, $due->month, $due->getTotal(), $this->finance->paid($due), $this->finance->balance($due), $due->currency];
                fputcsv($stream, array_map(self::csvCell(...), $row), ';', '"', '');
            }
            foreach ($this->em->getRepository(\App\Entity\Expense::class)->findAll() as $expense) {
                $row = ['Dépense : '.$expense->category, $expense->property->name, $expense->property->country, $expense->spentAt->format('Y-m'), $expense->amount, '', '', $expense->property->currency];
                fputcsv($stream, array_map(self::csvCell(...), $row), ';', '"', '');
            }
            fclose($stream);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="pilota-finances.csv"');
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
    public static function csvCell(string $value): string { return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'".$value : $value; }
}
