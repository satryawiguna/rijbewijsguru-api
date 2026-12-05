<?php

namespace App\Services\Contracts;

interface IPdfExportService
{
    /**
     * Generate a PDF from a Blade view and return it as a download response.
     *
     * @param string $view  The Blade view name (e.g. 'pdf.student-list')
     * @param array  $data  Data to pass to the view
     * @param string $filename  The downloaded filename (e.g. 'student-list.pdf')
     * @param string $paper  Paper size (a4, letter, etc.)
     * @param string $orientation  portrait or landscape
     * @return \Illuminate\Http\Response
     */
    public function generate(
        string $view,
        array $data,
        string $filename,
        string $paper = 'a4',
        string $orientation = 'portrait'
    ): \Illuminate\Http\Response;

    /**
     * Generate a PDF, save it to temporary storage, and return the safe filename.
     * The file can be downloaded via the temp-download route and will be deleted after download.
     *
     * @param string $view  The Blade view name (e.g. 'pdf.student-list')
     * @param array  $data  Data to pass to the view
     * @param string $filename  The original filename for display (e.g. 'student-list.pdf')
     * @param string $paper  Paper size (a4, letter, etc.)
     * @param string $orientation  portrait or landscape
     * @return string  The safe filename including the token (e.g. 'abc123..._student-list.pdf')
     */
    public function generateAndSave(
        string $view,
        array $data,
        string $filename,
        string $paper = 'a4',
        string $orientation = 'portrait'
    ): string;
}
