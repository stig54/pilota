<?php

namespace App\Service;

use App\Entity\{AuditEvent, Document, Inspection, InspectionRoom, MeterReading};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class InspectionService
{
    public function __construct(private EntityManagerInterface $em, private PdfService $pdf, private DocumentStorage $storage) {}
    public function finalize(Inspection $inspection): void
    {
        $this->em->wrapInTransaction(function () use ($inspection): void {
            $this->em->lock($inspection, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($inspection);
            if ($inspection->finalizedAt) { throw new \DomainException('Cet état des lieux est déjà finalisé.'); }
            $rooms = $this->em->getRepository(InspectionRoom::class)->findBy(['inspection' => $inspection]);
            if (!$rooms || !$inspection->date || trim($inspection->participants) === '') {
                throw new \DomainException('Date, participants et au moins une pièce sont obligatoires.');
            }
            $readings = $this->em->createQuery('SELECT r, m FROM App\Entity\MeterReading r JOIN r.meter m WHERE m.property = :property AND r.readAt = :date')
                ->setParameters(['property' => $inspection->lease->property, 'date' => $inspection->date])->getResult();
            $inspection->finalizedAt = new \DateTimeImmutable();
            $documents = [];
            $photos = [];
            foreach ($this->em->getRepository(Document::class)->findBy(['inspection' => $inspection]) as $document) {
                $path = $this->storage->path($document);
                if (!is_file($path)) {
                    throw new \DomainException('Une pièce jointe est indisponible. Rétablissez le stockage avant finalisation.');
                }
                $documents[] = ['id' => $document->id, 'name' => $document->name, 'sha256' => hash_file('sha256', $path)];
                if (in_array($document->mimeType, ['image/jpeg', 'image/png'], true)) {
                    $image = imagecreatefromstring(file_get_contents($path));
                    if (!$image) { throw new \DomainException('Une photographie est illisible.'); }
                    $width = imagesx($image);
                    $height = imagesy($image);
                    $ratio = min(1, 1000 / max($width, $height));
                    $scaled = imagescale($image, max(1, (int) ($width * $ratio)), max(1, (int) ($height * $ratio)));
                    if (!$scaled) { throw new \RuntimeException('Impossible de préparer la photographie.'); }
                    ob_start();
                    if (!imagejpeg($scaled, null, 80)) {
                        ob_end_clean();
                        throw new \RuntimeException('Impossible d’encoder la photographie.');
                    }
                    $bytes = ob_get_clean();
                    $photos[] = ['name' => $document->name, 'data' => 'data:image/jpeg;base64,'.base64_encode($bytes)];
                    unset($image, $scaled);
                }
            }
            $inspection->snapshot = [
                'type' => $inspection->type, 'date' => $inspection->date->format('d/m/Y'), 'participants' => $inspection->participants,
                'property' => (string) $inspection->lease->property, 'address' => $inspection->lease->property->address,
                'tenants' => array_map(static fn ($tenant) => (string) $tenant, $inspection->lease->tenants->toArray()),
                'keys' => $inspection->keys, 'notes' => $inspection->notes,
                'rooms' => array_map(static fn (InspectionRoom $room) => ['name' => $room->name, 'condition' => $room->condition, 'equipment' => $room->equipment, 'notes' => $room->notes], $rooms),
                'readings' => array_map(static fn (MeterReading $reading) => ['serial' => $reading->meter->serial, 'value' => $reading->value, 'unit' => $reading->meter->unit], $readings),
                'version' => $inspection->id, 'finalized' => $inspection->finalizedAt->format('d/m/Y H:i'),
                'previousVersion' => $inspection->previousVersion?->id, 'documents' => $documents,
            ];
            $inspection->pdf = $this->pdf->render('pdf/inspection.html.twig', ['data' => $inspection->snapshot, 'photos' => $photos]);
            $this->em->persist(new AuditEvent('état-des-lieux.finalisation', ['inspection' => $inspection->id]));
        });
    }
    public function copy(Inspection $source): Inspection
    {
        return $this->em->wrapInTransaction(function () use ($source): Inspection {
            $copy = new Inspection();
            $copy->lease = $source->lease;
            $copy->previousVersion = $source;
            $copy->type = $source->type;
            $copy->date = $source->date;
            $copy->participants = $source->participants;
            $copy->keys = $source->keys;
            $copy->notes = 'Nouvelle version de l’état des lieux #'.$source->id."\n".$source->notes;
            $this->em->persist($copy);
            foreach ($this->em->getRepository(InspectionRoom::class)->findBy(['inspection' => $source]) as $room) {
                $new = new InspectionRoom();
                $new->inspection = $copy;
                $new->name = $room->name;
                $new->condition = $room->condition;
                $new->equipment = $room->equipment;
                $new->notes = $room->notes;
                $this->em->persist($new);
            }
            $this->em->persist(new AuditEvent('état-des-lieux.version', ['source' => $source->id]));
            return $copy;
        });
    }
}
