<?php

namespace App\Service;

use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

final class PdfService
{
    public function __construct(private Environment $twig) {}
    public function render(string $template, array $data): string
    {
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot(dirname(__DIR__, 2).'/templates/pdf');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($this->twig->render($template, $data), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        return $pdf->output();
    }
}
