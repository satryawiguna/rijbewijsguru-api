<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportQuestionsRequest;
use App\Services\QuestionImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
// Note: Requires phpoffice/phpspreadsheet package
// Install with: composer require phpoffice/phpspreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;

class QuestionImportController extends Controller
{
    protected QuestionImportService $importService;

    public function __construct(QuestionImportService $importService)
    {
        $this->importService = $importService;
    }

    /**
     * Import questions from Excel/CSV file
     *
     * @param ImportQuestionsRequest $request
     * @return JsonResponse
     */
    public function import(ImportQuestionsRequest $request): JsonResponse
    {
        try {
            $file = $request->file('file');

            // Parse the Excel file with all sheets
            $data = $this->parseExcelFile($file);

            if (empty($data)) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.import.no_data_found'),
                ], 422);
            }

            // Import the data
            $stats = $this->importService->import($data);

            // Determine response status
            $hasImports = $stats['categories_imported'] > 0 || $stats['exams_imported'] > 0 || $stats['questions_imported'] > 0;
            $statusCode = $hasImports ? 200 : 422;

            $message = [];
            if ($stats['categories_imported'] > 0) {
                $message[] = "{$stats['categories_imported']} categories";
            }
            if ($stats['exams_imported'] > 0) {
                $message[] = "{$stats['exams_imported']} exams";
            }
            if ($stats['questions_imported'] > 0) {
                $message[] = "{$stats['questions_imported']} questions with {$stats['answers_imported']} answers";
            }

            $responseMessage = $hasImports 
                ? "Successfully imported " . implode(', ', $message) . "."
                : 'Import failed. Please check the errors.';

            return response()->json([
                'success' => $hasImports,
                'message' => $responseMessage,
                'data' => $stats,
            ], $statusCode);

        } catch (\Exception $e) {
            Log::error('Question import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download the Excel template for importing questions
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function downloadTemplate()
    {
        $templatePath = storage_path('app/templates/questions_import_template.xlsx');

        if (!file_exists($templatePath)) {
            return response()->json([
                'success' => false,
                'message' => __('messages.import.template_not_found'),
            ], 404);
        }

        return response()->download($templatePath, 'questions_import_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Parse Excel file and return array of data with multiple sheets
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @return array
     */
    private function parseExcelFile($file): array
    {
        $spreadsheet = IOFactory::load($file->getPathname());
        $result = [];

        // Parse Categories sheet
        if ($spreadsheet->getSheetByName('Categories')) {
            $worksheet = $spreadsheet->getSheetByName('Categories');
            $result['categories'] = $this->parseSheet($worksheet);
        }

        // Parse Exams sheet
        if ($spreadsheet->getSheetByName('Exams')) {
            $worksheet = $spreadsheet->getSheetByName('Exams');
            $result['exams'] = $this->parseSheet($worksheet);
        }

        // Parse Questions sheet
        if ($spreadsheet->getSheetByName('Questions')) {
            $worksheet = $spreadsheet->getSheetByName('Questions');
            $result['questions'] = $this->parseSheet($worksheet);
        }

        return $result;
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

        // Remove header row
        $headers = array_shift($rows);
        
        // Normalize headers (remove BOM, trim, lowercase)
        $headers = array_map(function($header) {
            // Remove BOM if present
            $header = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header);
            return strtolower(trim($header));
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

    /**
     * Upload question or answer image to S3
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadImage(Request $request)
    {
        try {
            $request->validate([
                'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg,webp|max:10240', // Max 10MB
                'type' => 'sometimes|string|in:question,answer', // Optional: categorize the upload
            ]);

            $image = $request->file('image');
            $type = $request->input('type', 'question');
            
            // Define the folder path based on type
            $directory = "{$type}s";
            
            // Upload file using the same method as ProfileController
            $url = $this->handleFileUpload($image, $directory);
            
            Log::info('Image uploaded successfully', [
                'url' => $url,
                'type' => $type,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Image uploaded successfully.',
                'data' => [
                    'url' => $url,
                    'type' => $type,
                ],
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Image upload failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Image upload failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle file upload to storage (local or S3).
     * Automatically uses the default disk configured in config/filesystems.php.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $directory
     * @return string The public URL of the uploaded file
     */
    private function handleFileUpload($file, string $directory): string
    {
        // Get the default disk (local, public, or s3)
        $disk = config('filesystems.default');

        // Generate unique filename
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $path = $directory . '/' . $filename;

        // Store file with public visibility
        Storage::disk($disk)->put($path, file_get_contents($file), 'public');

        // Return the public URL based on disk type
        if ($disk === 's3') {
            $bucket = config('filesystems.disks.s3.bucket');
            $region = config('filesystems.disks.s3.region');
            $baseUrl = config('filesystems.disks.s3.url');
            
            if ($baseUrl) {
                return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
            }
            return sprintf('https://%s.s3.%s.amazonaws.com/%s', $bucket, $region, $path);
        }
        
        // For local/public disk
        return config('app.url') . '/storage/' . $path;
    }

    /**
     * Get import instructions and field descriptions
     *
     * @return JsonResponse
     */
    public function getInstructions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'instructions' => [
                    '1. Download the Excel template using the /api/questions/import/template endpoint',
                    '2. Fill in the Categories sheet first with your categories',
                    '3. Fill in the Exams sheet next, linking to categories by name',
                    '4. Fill in the Questions sheet last, linking to exams and categories by name',
                    '5. Each question can have multiple answer rows',
                    '6. The first row with exam_name and question_text starts a new question',
                    '7. Subsequent rows with only answer data belong to the previous question',
                    '8. Upload the completed file to /api/questions/import',
                ],
                'import_order' => [
                    '1. Categories are imported first',
                    '2. Exams are imported second (linked to categories)',
                    '3. Questions are imported last (linked to exams and categories)',
                ],
                'question_types' => [
                    'MULTIPLE_OPTION' => 'Single correct answer from multiple choices',
                    'MULTIPLE_SELECT' => 'Multiple correct answers can be selected',
                    'DRAG_AND_DROP' => 'Drag items to correct drop zones',
                    'INPUT' => 'Text input answer',
                ],
                'category_fields' => [
                    'required' => [
                        'name' => 'Category name in Dutch (must be unique)',
                    ],
                    'optional' => [
                        'name_en' => 'English translation of name',
                        'description' => 'Category description in Dutch',
                        'description_en' => 'English translation of description',
                        'type' => 'Category type (e.g., THEORY, PRACTICAL)',
                        'icon' => 'Icon identifier',
                        'color' => 'Hex color code (e.g., #FF5722)',
                    ],
                ],
                'exam_fields' => [
                    'required' => [
                        'name' => 'Exam name in Dutch (must be unique)',
                        'category_name' => 'Category name (must match a name from Categories sheet)',
                    ],
                    'optional' => [
                        'name_en' => 'English translation of name',
                        'description' => 'Exam description in Dutch',
                        'description_en' => 'English translation of description',
                        'image_url' => 'URL for exam image',
                        'sequence' => 'Display order (numeric)',
                        'passed_minimum_score' => 'Minimum score to pass (percentage, default: 80)',
                        'limit_time_duration' => 'Time limit in minutes',
                    ],
                ],
                'question_fields' => [
                    'required' => [
                        'exam_name' => 'Exam name (must match name from Exams sheet)',
                        'question_text' => 'Question text in Dutch',
                        'question_type' => 'Type (MULTIPLE_OPTION, MULTIPLE_SELECT, DRAG_AND_DROP, INPUT)',
                        'answer_text' => 'Answer option text',
                        'is_correct' => 'Whether answer is correct (1 or 0)',
                    ],
                    'optional' => [
                        'category_name' => 'Category name (must match name from Categories sheet)',
                        'explanation' => 'Explanation for the correct answer',
                        'image_url' => 'URL for question image',
                        'video_url' => 'URL for question video',
                        'answer_image_url' => 'URL for answer image',
                        'question_text_en' => 'English translation of question',
                        'explanation_en' => 'English translation of explanation',
                        'answer_text_en' => 'English translation of answer',
                        'x' => 'X coordinate for drag-and-drop items',
                        'y' => 'Y coordinate for drag-and-drop items',
                        'drop_zone' => 'Drop zone identifier for drag-and-drop',
                        'is_dragable' => 'Whether item is dragable (1 or 0)',
                    ],
                ],
                'example_request' => [
                    'endpoint' => 'POST /api/questions/import',
                    'method' => 'POST',
                    'content_type' => 'multipart/form-data',
                    'parameters' => [
                        'file' => 'The Excel file (required)',
                    ],
                ],
            ],
        ]);
    }
}
