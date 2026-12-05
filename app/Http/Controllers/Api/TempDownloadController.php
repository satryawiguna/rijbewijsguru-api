<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

class TempDownloadController extends Controller
{
    /**
     * Download a temporary PDF file and delete it immediately after download.
     *
     * @param string $filename
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function download(string $filename)
    {
        $path = 'temp-pdf/' . $filename;

        if (!Storage::disk('local')->exists($path)) {
            abort(404, 'Bestand niet gevonden of is al verlopen.');
        }

        // Reconstruct a human-readable display name from the safe filename
        // Format: {32-char-token}_{slug-original-name}.pdf
        $displayName = preg_replace('/^[a-zA-Z0-9]{32}_/', '', $filename);

        $fullPath = Storage::disk('local')->path($path);

        return response()->stream(function () use ($fullPath) {
            readfile($fullPath);
            @unlink($fullPath);
        }, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $displayName . '"',
        ]);
    }
}
