<?php

namespace App\Service;

use App\Entity\Document;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class DocumentStorage
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')] private string $projectDirectory,
        #[Autowire('%kernel.environment%')] private string $environment,
    ) {}
    public function directory(): string
    {
        return $this->projectDirectory.'/var/'.($this->environment === 'test' ? 'test-documents' : 'documents');
    }
    public function path(Document $document): string
    {
        if (!preg_match('/^[a-f0-9]{48}$/D', $document->storageName)) {
            throw new \DomainException('Référence de stockage invalide.');
        }
        return $this->directory().'/'.$document->storageName;
    }
}
