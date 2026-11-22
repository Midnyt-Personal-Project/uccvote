<?php

/**
 * Builds the nomination manuals as PDFs.
 *
 *   php docs/manuals/build.php
 *
 * Edit the .html files (and manual.css), then run this again.
 */

require __DIR__.'/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$css = file_get_contents(__DIR__.'/manual.css');
$logo = 'data:image/png;base64,'.base64_encode(file_get_contents(__DIR__.'/../../public/images/ucc.png'));
$date = date('j F Y');

$manuals = [
    'staff-manual.html' => ['UCC-Nomination-Manual-Staff.pdf', 'Nomination Manual · EC Staff'],
    'nominee-manual.html' => ['UCC-Nomination-Guide-Nominees.pdf', 'Nomination Guide · Nominees'],
];

foreach ($manuals as $source => [$target, $footer]) {
    $html = strtr(file_get_contents(__DIR__.'/'.$source), ['{{CSS}}' => $css, '{{LOGO}}' => $logo, '{{DATE}}' => $date]);

    $options = new Options();
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('isRemoteEnabled', false);

    $pdf = new Dompdf($options);
    $pdf->loadHtml($html, 'UTF-8');
    $pdf->setPaper('A4');
    $pdf->render();

    // Footer on every page except the cover.
    $canvas = $pdf->getCanvas();
    $font = $pdf->getFontMetrics()->getFont('DejaVu Sans');
    $canvas->page_script(function ($page, $total, $canvas) use ($font, $footer) {
        if ($page === 1) {
            return;
        }
        $canvas->line(51, 800, 544, 800, [0.96, 0.72, 0], 1);
        $canvas->text(51, 806, 'University of Cape Coast · '.$footer, $font, 7.5, [0.39, 0.45, 0.55]);
        $canvas->text(505, 806, "Page {$page} of {$total}", $font, 7.5, [0.39, 0.45, 0.55]);
    });

    file_put_contents(__DIR__.'/'.$target, $pdf->output());
    echo "Wrote docs/manuals/{$target}\n";
}
