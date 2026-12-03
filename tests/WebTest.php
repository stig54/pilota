<?php

namespace App\Tests;

use App\Entity\{AuditEvent, DepositMovement, Investor, Lease, Property, Tenant};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class WebTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Investor $owner;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        if ($this->em->getConnection()->getDatabase() !== 'pilota_test') { throw new \RuntimeException('Base de test isolée obligatoire.'); }
        $this->em->beginTransaction();
        $this->owner = new Investor();
        $this->owner->name = 'Bailleur synthétique';
        $this->owner->email = 'web-'.bin2hex(random_bytes(5)).'@example.invalid';
        $this->owner->address = 'Adresse de test';
        $this->owner->password = static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($this->owner, 'synthetic-test-password');
        $this->em->persist($this->owner);
        $this->em->flush();
    }
    protected function tearDown(): void
    {
        while ($this->em->getConnection()->isTransactionActive()) { $this->em->getConnection()->rollBack(); }
        parent::tearDown();
    }
    public function testPrivatePagesAndFilesRedirectAnonymousVisitors(): void
    {
        foreach (['/', '/finances', '/property', '/documents/1', '/finances/document/1'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseRedirects('/connexion');
        }
        $this->client->request('GET', '/connexion');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_csrf_token"]');
    }
    public function testAllPrivateScreensRenderAndReadOnlyRoutesCannotCreate(): void
    {
        $this->client->loginUser($this->owner);
        foreach (['/', '/property', '/tenant', '/lease', '/expense', '/meter', '/meter-reading', '/inspection', '/inspection-room', '/task', '/investor', '/receipt', '/payment', '/document', '/charge-settlement', '/deposit-movement', '/expense-allocation', '/rent-revision', '/finances', '/finances/generer', '/finances/regularisation', '/etats-des-lieux/comparer', '/documents/ajouter', '/consommations'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseIsSuccessful('Écran '.$path);
        }
        $this->client->request('GET', '/payment/new');
        self::assertResponseStatusCodeSame(403);
    }
    public function testCreatePropertyWithFrenchDecimals(): void
    {
        $this->client->loginUser($this->owner);
        $crawler = $this->client->request('GET', '/property/new');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="Property"]')->form([
            'Property[name]' => 'Maison test',
            'Property[type]' => 'Maison',
            'Property[address]' => '2 rue Exemple',
            'Property[city]' => 'Kraków',
            'Property[postalCode]' => '30-001',
            'Property[country]' => 'PL',
            'Property[currency]' => 'PLN',
            'Property[acquisitionPrice]' => '250000,50',
            'Property[estimatedValue]' => '275000,75',
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects();
        $this->em->clear();
        $property = $this->em->getRepository(Property::class)->findOneBy(['name' => 'Maison test']);
        self::assertSame('250000.50', $property->acquisitionPrice);
        self::assertSame('275000.75', $property->estimatedValue);
        self::assertSame('Kraków', $property->city);

        $propertyId = $property->id;
        $this->client->request('GET', '/property/'.$propertyId);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#main', 'Valeur actuelle estimée');

        $editPath = '/property/'.$propertyId.'/edit';
        foreach (['-1,01', '1000000000000,00'] as $invalidEstimate) {
            $crawler = $this->client->request('GET', $editPath);
            $this->client->submit($crawler->filter('form[name="Property"]')->form(['Property[estimatedValue]' => $invalidEstimate]));
            self::assertResponseIsUnprocessable();
            $this->em->clear();
            self::assertSame('275000.75', $this->em->find(Property::class, $propertyId)->estimatedValue);
        }

        $crawler = $this->client->request('GET', $editPath);
        $this->client->submit($crawler->filter('form[name="Property"]')->form(['Property[estimatedValue]' => '']));
        self::assertResponseRedirects();
        $this->em->clear();
        $property = $this->em->find(Property::class, $propertyId);
        self::assertNull($property->estimatedValue);
        self::assertSame('250000.50', $property->acquisitionPrice);
    }

    public function testDashboardSummarizesActivePortfolioByCurrencyAndLocation(): void
    {
        $this->em->createQuery('UPDATE '.Property::class.' p SET p.archived = true WHERE p.archived = false')->execute();
        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#portfolio-heading + p', 'Aucun bien non archivé à afficher.');

        foreach ([
            ['PL', 'Warszawa', 'PLN', '400000.00', null, false],
            ['FR', 'Paris', 'EUR', '100000.10', '130000.20', false],
            ['FR', 'Bordeaux', 'EUR', null, '0.00', false],
            ['FR', 'Paris', 'PLN', '70000.00', '80000.00', false],
            ['PL', 'Kraków', 'PLN', '200000.25', '250000.50', false],
            ['FR', 'Paris', 'EUR', '200000.20', '250000.15', false],
            ['FR', 'Paris', 'EUR', null, null, false],
            ['FR', 'Annecy', 'EUR', '900000.00', '950000.00', true],
        ] as [$country, $city, $currency, $purchasePrice, $estimate, $archived]) {
            $property = new Property();
            $property->name = 'Bien de test à '.$city;
            $property->address = '1 rue Exemple';
            $property->city = $city;
            $property->postalCode = '00000';
            $property->country = $country;
            $property->currency = $currency;
            $property->acquisitionPrice = $purchasePrice;
            $property->estimatedValue = $estimate;
            $property->archived = $archived;
            $this->em->persist($property);
        }
        $this->em->flush();

        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $cells = static fn (Crawler $row) => $row->children()->each(static fn (Crawler $cell) => $cell->text());
        self::assertSame([
            ['EUR', '4', '300 000,30', '380 000,35', '1'],
            ['PLN', '3', '670 000,25', '330 000,50', '1'],
        ], $crawler->filter('#portfolio-totals tbody tr')->each($cells));
        self::assertSame([
            ['France', 'Bordeaux', 'EUR', '1', 'Non renseigné', '0,00', '0'],
            ['France', 'Paris', 'EUR', '3', '300 000,30', '380 000,35', '1'],
            ['France', 'Paris', 'PLN', '1', '70 000,00', '80 000,00', '0'],
            ['Pologne', 'Kraków', 'PLN', '1', '200 000,25', '250 000,50', '0'],
            ['Pologne', 'Warszawa', 'PLN', '1', '400 000,00', 'Non renseignée', '1'],
        ], $crawler->filter('#portfolio-locations tbody tr')->each($cells));
    }
    public function testCustomPagesKeepTheDashboardNavigation(): void
    {
        $this->client->loginUser($this->owner);
        $crawler = $this->client->request('GET', '/');
        $navigation = $crawler->filter('.sidebar')->text();
        $links = $crawler->filter('.sidebar .menu-item a')->each(static fn ($link) => $link->attr('href'));
        foreach (['Échéances et paiements', 'Régulariser une période', 'Consommations mensuelles', 'Comparer entrée / sortie', 'Ajouter un document', 'Changer le mot de passe'] as $label) {
            $this->client->request('GET', '/');
            $crawler = $this->client->clickLink($label);
            self::assertResponseIsSuccessful($label);
            self::assertSelectorCount(1, '.sidebar');
            self::assertSame($navigation, $crawler->filter('.sidebar')->text(), $label);
            self::assertSame($links, $crawler->filter('.sidebar .menu-item a')->each(static fn ($link) => $link->attr('href')), $label);
            self::assertSelectorNotExists('.pilota-header');
            self::assertSelectorExists('meta[name="generator"][content="EasyAdmin"]');
            self::assertSelectorExists('#main h1');
            self::assertSelectorCount(1, 'h1');
            self::assertSelectorTextContains('.sidebar .menu-item.active', $label);
        }
        $this->client->request('GET', '/finances/generer');
        self::assertSelectorExists('.sidebar');
        self::assertSelectorExists('#main form');
        $this->client->request('GET', '/consommations?month=invalid');
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.sidebar');
        self::assertSelectorExists('#main [role="alert"]');
    }
    public function testCsrfIsRequiredForGeneration(): void
    {
        $this->client->loginUser($this->owner);
        $this->client->request('POST', '/finances/generer', ['form' => ['month' => '2026-12']]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'CSRF');
    }
    public function testAllCreationFormsRender(): void
    {
        $this->client->loginUser($this->owner);
        foreach (['property', 'tenant', 'lease', 'expense', 'meter', 'meter-reading', 'deposit-movement', 'rent-revision', 'expense-allocation', 'inspection', 'inspection-room', 'task'] as $entity) {
            $this->client->request('GET', '/'.$entity.'/new');
            self::assertResponseIsSuccessful('Création '.$entity);
            self::assertSelectorExists('form');
        }
    }
    public function testPrivatePdfUploadAndDownload(): void
    {
        $this->client->loginUser($this->owner);
        $tenant = new \App\Entity\Tenant();
        $tenant->firstName = 'Document';
        $tenant->lastName = 'Test';
        $this->em->persist($tenant);
        $this->em->flush();
        $temporary = tempnam(sys_get_temp_dir(), 'pilota-upload-');
        file_put_contents($temporary, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $storagePath = null;
        try {
            $crawler = $this->client->request('GET', '/documents/ajouter');
            $form = $crawler->filter('form')->form([
                'form[name]' => 'Pièce de test',
                'form[category]' => 'Justificatif',
                'form[tenant]' => $tenant->id,
            ]);
            $form['form[file]']->upload($temporary);
            $this->client->submit($form);
            self::assertResponseRedirects();
            $document = $this->em->getRepository(\App\Entity\Document::class)->findOneBy(['tenant' => $tenant]);
            self::assertSame('application/pdf', $document->mimeType);
            $storagePath = static::getContainer()->get(\App\Service\DocumentStorage::class)->path($document);
            self::assertFileExists($storagePath);
            $this->client->request('GET', '/documents/'.$document->id);
            self::assertResponseIsSuccessful();
            self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=document-'.$document->id.'.pdf');
        } finally {
            if (is_file($temporary)) { unlink($temporary); }
            if ($storagePath && is_file($storagePath)) { unlink($storagePath); }
        }
    }
    public function testDepositMovementsCanBeEditedAndDeletedWithinTheLeaseDeposit(): void
    {
        $property = new Property();
        $property->name = 'Bien pour dépôt de test';
        $property->address = '3 rue Exemple';
        $property->city = 'Lyon';
        $property->postalCode = '69001';
        $tenant = new Tenant();
        $tenant->firstName = 'Dépôt';
        $tenant->lastName = 'Test';
        $lease = new Lease();
        $lease->property = $property;
        $lease->tenants->add($tenant);
        $lease->startsAt = new \DateTimeImmutable('2026-01-01');
        $lease->rent = '700.00';
        $lease->deposit = '800.00';
        $lease->status = 'actif';
        $collected = new DepositMovement();
        $collected->lease = $lease;
        $collected->amount = '800.00';
        $collected->date = new \DateTimeImmutable('2026-01-10');
        $returned = new DepositMovement();
        $returned->lease = $lease;
        $returned->type = 'restitution';
        $returned->amount = '300.00';
        $returned->date = new \DateTimeImmutable('2026-06-01');
        foreach ([$property, $tenant, $lease, $collected, $returned] as $entity) { $this->em->persist($entity); }
        $this->em->flush();
        $collectedId = $collected->id;
        $returnedId = $returned->id;

        $this->client->loginUser($this->owner);
        $crawler = $this->client->request('GET', '/deposit-movement');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.action-edit');
        self::assertSelectorExists('.action-delete');
        $token = $crawler->filter('#action-confirmation-form input[name="token"]')->attr('value');

        $editPath = '/deposit-movement/'.$collectedId.'/edit';
        $crawler = $this->client->request('GET', $editPath);
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->filter('form[name="DepositMovement"]')->form(['DepositMovement[amount]' => '600,00']));
        self::assertResponseRedirects();
        $this->em->clear();
        self::assertSame('600.00', $this->em->find(DepositMovement::class, $collectedId)->amount);

        $crawler = $this->client->request('GET', $editPath);
        $this->client->submit($crawler->filter('form[name="DepositMovement"]')->form(['DepositMovement[amount]' => '200,00']));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role="alert"]', 'solde du dépôt');
        $this->em->clear();
        self::assertSame('600.00', $this->em->find(DepositMovement::class, $collectedId)->amount);

        $this->client->request('POST', '/deposit-movement/'.$collectedId.'/delete', ['token' => $token]);
        self::assertResponseStatusCodeSame(422);
        $this->em->clear();
        self::assertNotNull($this->em->find(DepositMovement::class, $collectedId));

        $this->client->request('POST', '/deposit-movement/'.$returnedId.'/delete', ['token' => $token]);
        self::assertResponseRedirects();
        $this->em->clear();
        self::assertNull($this->em->find(DepositMovement::class, $returnedId));
        self::assertNotNull($this->em->find(DepositMovement::class, $collectedId));
        $audit = $this->em->getRepository(AuditEvent::class)->findOneBy(['action' => 'dossier.suppression'], ['id' => 'DESC']);
        self::assertEquals(['class' => DepositMovement::class, 'id' => $returnedId, 'lease' => $lease->id, 'type' => 'restitution', 'amount' => '300.00'], $audit->details);

        $this->client->request('POST', '/property/'.$property->id.'/delete', ['token' => $token]);
        self::assertResponseStatusCodeSame(403);
    }
    public function testLeaseFormCreatesTenantAssociation(): void
    {
        $this->client->loginUser($this->owner);
        $property = new \App\Entity\Property();
        $property->name = 'Bien pour bail de test';
        $property->address = '1 rue Exemple';
        $property->city = 'Paris';
        $property->postalCode = '75001';
        $tenant = new \App\Entity\Tenant();
        $tenant->firstName = 'Bail';
        $tenant->lastName = 'Test';
        $this->em->persist($property);
        $this->em->persist($tenant);
        $this->em->flush();
        $crawler = $this->client->request('GET', '/lease/new');
        $this->client->submit($crawler->filter('form[name="Lease"]')->form([
            'Lease[property]' => $property->id, 'Lease[tenants]' => [$tenant->id],
            'Lease[type]' => 'Vide', 'Lease[startsAt]' => '2026-12-01', 'Lease[dueDay]' => '5',
            'Lease[currency]' => 'EUR', 'Lease[rent]' => '800,00', 'Lease[charges]' => '100,00',
            'Lease[chargeMode]' => 'provisions', 'Lease[deposit]' => '800,00', 'Lease[status]' => 'actif',
        ]));
        self::assertResponseRedirects();
        $lease = $this->em->getRepository(\App\Entity\Lease::class)->findOneBy(['property' => $property]);
        self::assertSame('800.00', $lease->rent);
        self::assertSame([$tenant->id], array_map(static fn (\App\Entity\Tenant $linked) => $linked->id, $lease->tenants->toArray()));

        $crawler = $this->client->request('GET', '/lease');
        $row = $crawler->filter('tr[data-id="'.$lease->id.'"]');
        self::assertCount(1, $row);
        self::assertStringContainsString('Bail Test', $row->filter('td[data-column="tenantNames"]')->text());
        self::assertCount(0, $row->filter('td[data-column="tenants"]'));
    }
}
