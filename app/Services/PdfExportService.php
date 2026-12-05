<?php

namespace App\Services;

use App\Services\Contracts\IPdfExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PdfExportService implements IPdfExportService
{
    /**
     * Generate a PDF from a Blade view and return it as a download response.
     *
     * @param string $view
     * @param array  $data
     * @param string $filename
     * @param string $paper
     * @param string $orientation
     * @return \Illuminate\Http\Response
     */
    public function generate(
        string $view,
        array $data,
        string $filename,
        string $paper = 'a4',
        string $orientation = 'portrait'
    ): \Illuminate\Http\Response {
        $pdf = Pdf::loadView($view, $data);

        $pdf->setPaper($paper, $orientation);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        return $pdf->download($filename);
    }

    /**
     * Generate a PDF, save it to temporary storage, and return the safe filename.
     *
     * @param string $view
     * @param array  $data
     * @param string $filename
     * @param string $paper
     * @param string $orientation
     * @return string
     */
    public function generateAndSave(
        string $view,
        array $data,
        string $filename,
        string $paper = 'a4',
        string $orientation = 'portrait'
    ): string {
        $pdf = Pdf::loadView($view, $data);

        $pdf->setPaper($paper, $orientation);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $token = Str::random(32);
        $safeName = $token . '_' . Str::slug(pathinfo($filename, PATHINFO_FILENAME)) . '.pdf';
        $path = 'temp-pdf/' . $safeName;

        Storage::disk('local')->put($path, $pdf->output());

        return $safeName;
    }
}
