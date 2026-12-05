<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportScrappedQuestionsRequest;
use App\Services\ScrappedQuestionImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ScrappedQuestionImportController extends Controller
{
    protected ScrappedQuestionImportService $importService;

    public function __construct(ScrappedQuestionImportService $importService)
    {
        $this->importService = $importService;
    }

    /**
     * Import scrapped questions from Excel/CSV file
     *
     * @param ImportScrappedQuestionsRequest $request
     * @return JsonResponse
     */
    public function importScrapped(ImportScrappedQuestionsRequest $request): JsonResponse
    {
        try {
            $file = $request->file('file');

            // Parse the Excel file
            $data = $this->parseExcelFile($file);

            if (empty($data)) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 422,
                    'message' => 'No data found in the uploaded file.',
                    'result' => null,
                ], 422);
            }

            // Import the data
            $stats = $this->importService->import($data);

            // Determine response status
            $hasImports = $stats['categories_created'] > 0 
                || $stats['sources_created'] > 0 
                || $stats['exams_created'] > 0 
                || $stats['questions_created'] > 0 
                || $stats['questions_updated'] > 0;
            
            $statusCode = $hasImports ? 200 : 422;

            // Build success message
            $message = [];
            if ($stats['categories_created'] > 0) {
                $message[] = "{$stats['categories_created']} categories created";
            }
            if ($stats['sources_created'] > 0) {
                $message[] = "{$stats['sources_created']} sources created";
            }
            if ($stats['exams_created'] > 0) {
                $message[] = "{$stats['exams_created']} exams created";
            }
            if ($stats['questions_created'] > 0) {
                $message[] = "{$stats['questions_created']} questions created";
            }
            if ($stats['questions_updated'] > 0) {
                $message[] = "{$stats['questions_updated']} questions updated";
            }
            if ($stats['answers_created'] > 0) {
                $message[] = "{$stats['answers_created']} answers created";
            }

            $responseMessage = $hasImports 
                ? "Successfully imported " . implode(', ', $message) . "."
                : 'Import failed. Please check the errors.';

            return response()->json([
                'type' => $hasImports ? 'SUCCESS' : 'ERROR',
                'code_status' => $statusCode,
                'message' => $responseMessage,
                'result' => $stats,
            ], $statusCode);

        } catch (\Exception $e) {
            Log::error('Scrapped question import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Import failed: ' . $e->getMessage(),
                'result' => null,
            ], 500);
        }
    }

    /**
     * Parse Excel file and return array of data
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @return array
     */
    private function parseExcelFile($file): array
    {
        $spreadsheet = IOFactory::load($file->getPathname());
        
        // Try to get the first sheet (or a sheet named "Scrapped Questions")
        $worksheet = $spreadsheet->getSheetByName('Scrapped Questions');
        if (!$worksheet) {
            // Fall back to first sheet if specific sheet not found
            $worksheet = $spreadsheet->getActiveSheet();
        }

        return $this->parseSheet($worksheet);
    }

    /**
     * Parse a single worksheet and return array of data
     *
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $worksheet
     * @return array
     */
    private function parseSheet($worksheet): array
    {
        $rows = $worksheet->toArray();

        if (empty($rows)) {
            return [];
        }

        // First row contains headers
        $headers = array_shift($rows);
        
        // Normalize headers (remove special characters, trim)
        $headers = array_map(function($header) {
            // Remove BOM if present
            $header = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header);
            return trim($header);
        }, $headers);

        // Convert rows to associative arrays
        $data = [];
        foreach ($rows as $row) {
            $rowData = [];
            foreach ($headers as $index => $header) {
                $rowData[$header] = $row[$index] ?? null;
            }
            $data[] = $rowData;
        }

        return $data;
    }
}
