<?php

namespace App\Controller\Admin;

use App\Entity\{ChargeSettlement, DepositMovement, Document, Expense, ExpenseAllocation, Inspection, InspectionRoom, Investor, Lease, Meter, MeterReading, Payment, Property, Receipt, RentDue, RentRevision, Task, Tenant};
use App\Service\DashboardService;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Assets, Dashboard, MenuItem};
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private DashboardService $summary) {}
    public function index(): Response { return $this->render('admin/dashboard.html.twig', ['summary' => $this->summary->summary()]); }
    public function configureDashboard(): Dashboard { return Dashboard::new()->setTitle('Pilota')->setLocales(['fr'])->setDefaultColorScheme('light'); }
    public function configureAssets(): Assets { return Assets::new()->addCssFile('css/pilota.css')->addJsFile('js/pilota.js'); }
    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-chart-line');
        yield MenuItem::section('Patrimoine et locations');
        yield MenuItem::linkTo(PropertyCrudController::class, 'Biens', 'fa fa-house');
        yield MenuItem::linkTo(TenantCrudController::class, 'Locataires', 'fa fa-users');
        yield MenuItem::linkTo(LeaseCrudController::class, 'Baux', 'fa fa-file-contract');
        yield MenuItem::section('Finances');
        yield MenuItem::linkToRoute('Échéances et paiements', 'fa fa-calendar', 'admin_finance_index');
        yield MenuItem::linkTo(PaymentCrudController::class, 'Historique des paiements', 'fa fa-coins');
        yield MenuItem::linkTo(ReceiptCrudController::class, 'Quittances et reçus', 'fa fa-file-invoice');
        yield MenuItem::linkTo(DepositMovementCrudController::class, 'Dépôts de garantie', 'fa fa-vault');
        yield MenuItem::linkTo(RentRevisionCrudController::class, 'Révisions de loyers', 'fa fa-arrow-trend-up');
        yield MenuItem::section('Charges et consommations');
        yield MenuItem::linkTo(ExpenseCrudController::class, 'Dépenses', 'fa fa-receipt');
        yield MenuItem::linkTo(ExpenseAllocationCrudController::class, 'Affectation des charges', 'fa fa-list');
        yield MenuItem::linkTo(ChargeSettlementCrudController::class, 'Régularisations', 'fa fa-scale-balanced');
        yield MenuItem::linkToRoute('Régulariser une période', 'fa fa-calculator', 'admin_finance_settlement');
        yield MenuItem::linkTo(MeterCrudController::class, 'Compteurs', 'fa fa-gauge');
        yield MenuItem::linkTo(MeterReadingCrudController::class, 'Relevés', 'fa fa-droplet');
        yield MenuItem::linkToRoute('Consommations mensuelles', 'fa fa-chart-column', 'admin_meter_consumption');
        yield MenuItem::section('Gestion courante');
        yield MenuItem::linkTo(InspectionCrudController::class, 'États des lieux', 'fa fa-clipboard-check');
        yield MenuItem::linkTo(InspectionRoomCrudController::class, 'Pièces et équipements', 'fa fa-door-open');
        yield MenuItem::linkToRoute('Comparer entrée / sortie', 'fa fa-columns', 'admin_inspection_compare');
        yield MenuItem::linkTo(DocumentCrudController::class, 'Documents', 'fa fa-folder');
        yield MenuItem::linkToRoute('Ajouter un document', 'fa fa-upload', 'admin_document_upload');
        yield MenuItem::linkTo(TaskCrudController::class, 'Tâches et interventions', 'fa fa-screwdriver-wrench');
        yield MenuItem::linkTo(InvestorCrudController::class, 'Profil bailleur', 'fa fa-user');
        yield MenuItem::linkToRoute('Changer le mot de passe', 'fa fa-lock', 'admin_account_password');
        yield MenuItem::linkToRoute('Déconnexion', 'fa fa-right-from-bracket', 'app_logout', ['_csrf_token' => $this->container->get('security.csrf.token_manager')->getToken('logout')->getValue()]);
    }
}
