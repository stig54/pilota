<?php

namespace App\Tests;

use App\Entity\Investor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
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
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects();
        $property = $this->em->getRepository(\App\Entity\Property::class)->findOneBy(['name' => 'Maison test']);
        self::assertSame('250000.50', $property->acquisitionPrice);
        self::assertSame('Kraków', $property->city);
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
    }
}
