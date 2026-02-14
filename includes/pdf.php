<?php

declare(strict_types=1);

function streamPdf(string $html, string $filename = 'document.pdf'): void
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    require_once $autoload;

    $dompdf = new Dompdf\Dompdf([
        'isRemoteEnabled' => true,
        'isHtml5ParserEnabled' => true,
    ]);

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream($filename, ['Attachment' => false]);
    exit;
}
