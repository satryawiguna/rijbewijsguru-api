<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Category;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Source;
use App\Repositories\Contracts\ICategoryRepository;
use App\Repositories\Contracts\IExamRepository;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ScrappedQuestionImportService
{
    protected ICategoryRepository $categoryRepository;
    protected IExamRepository $examRepository;

    public function __construct(
        ICategoryRepository $categoryRepository,
        IExamRepository $examRepository
    ) {
        $this->categoryRepository = $categoryRepository;
        $this->examRepository = $examRepository;
    }

    /**
     * Import scrapped questions from parsed Excel data
     *
     * @param array $data The parsed Excel data
     * @return array Import statistics
     */
    public function import(array $data): array
    {
        $stats = [
            'categories_created' => 0,
            'sources_created' => 0,
            'exams_created' => 0,
            'questions_created' => 0,
            'questions_updated' => 0,
            'answers_created' => 0,
            'errors' => [],
            'skipped_rows' => 0,
        ];

        DB::beginTransaction();

        try {
            foreach ($data as $index => $row) {
                $rowNumber = $index + 2; // Excel rows start from 2 (1 is header)

                try {
                    if ($this->isEmptyRow($row)) {
                        $stats['skipped_rows']++;
                        continue;
                    }

                    // Parse category
                    $category = null;
                    $categoryName = trim($row['Category'] ?? '');
                    if (!empty($categoryName)) {
                        $category = $this->findOrCreateCategory($categoryName);
                        if ($category->wasRecentlyCreated) {
                            $stats['categories_created']++;
                        }
                    }

                    // Parse source
                    $source = null;
                    $sourceName = trim($row['Source'] ?? '');
                    if (!empty($sourceName)) {
                        $sourceResult = $this->findOrCreateSource($sourceName);
                        $source = $sourceResult['source'];
                        if ($sourceResult['created']) {
                            $stats['sources_created']++;
                        }
                    }

                    $sourceId = $source ? $source->id : null;
                    $categoryId = $category ? $category->id : null;

                    // Process EXTERNAL question (Question original)
                    if (!empty($row['Question original'])) {
                        $questionStats = $this->processExternalQuestion($row, $sourceId, $categoryId);
                        $stats['exams_created'] += $questionStats['exams_created'];
                        $stats['questions_created'] += $questionStats['questions_created'];
                        $stats['questions_updated'] += $questionStats['questions_updated'];
                        $stats['answers_created'] += $questionStats['answers_created'];
                    }

                    // Process BUILT_IN question (Question rewritten)
                    if (!empty($row['Question rewritten'])) {
                        $questionStats = $this->processBuiltInQuestion($row, $sourceId, $categoryId);
                        $stats['exams_created'] += $questionStats['exams_created'];
                        $stats['questions_created'] += $questionStats['questions_created'];
                        $stats['questions_updated'] += $questionStats['questions_updated'];
                        $stats['answers_created'] += $questionStats['answers_created'];
                    }

                } catch (\Exception $e) {
                    $stats['errors'][] = "Row $rowNumber: " . $e->getMessage();
                    Log::error("Scrapped question import error at row $rowNumber", [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                        'row' => $row
                    ]);
                }
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Scrapped question import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }

        return $stats;
    }

    /**
     * Process EXTERNAL question from row data
     */
    private function processExternalQuestion(array $row, ?int $sourceId, ?int $categoryId): array
    {
        $stats = ['exams_created' => 0, 'questions_created' => 0, 'questions_updated' => 0, 'answers_created' => 0];

        // Create exam name: "External {Exam id}"
        $examIdValue = trim($row['Exam id'] ?? '');
        if (empty($examIdValue)) {
            throw new \Exception('Exam id is required for EXTERNAL questions');
        }
        $examName = "External {$examIdValue}";

        // Find or create EXTERNAL exam
        $examResult = $this->findOrCreateExam($examName, 'EXTERNAL', $sourceId, $categoryId);
        if ($examResult['created']) {
            $stats['exams_created']++;
        }
        $exam = $examResult['exam'];

        // Parse question data
        $questionText = trim($row['Question original']);
        $explanation = trim($row['Explanation original'] ?? '');
        $sequence = !empty($row['Question Order']) ? (int)$row['Question Order'] : 1;
        $excelQuestionType = $this->normalizeQuestionType(trim($row['Question type'] ?? 'multiple_choice'));
        $questionImage = trim($row['Question image'] ?? '');
        $questionVideo = trim($row['Question video'] ?? '');
        $correctAnswer = trim($row['Correct answer'] ?? '');

        // Parse answers from A1-A8 original columns (text, x, y, image)
        $answerData = $this->parseAnswerData($row, 'original');

        // Parse correct answer indices
        $correctIndices = $this->parseCorrectAnswer($correctAnswer, $excelQuestionType);

        // Map to database question type
        $dbQuestionType = $this->mapQuestionType($excelQuestionType, $answerData, $correctIndices);

        // Find or create question
        $questionResult = $this->findOrCreateQuestion($exam->id, $sequence, 'EXTERNAL');
        $isUpdate = !$questionResult['created'];
        
        // Delete existing answers before creating/updating question
        if ($questionResult['question']) {
            $this->deleteExistingAnswers($questionResult['question']->id);
        }
        
        // Create or update question
        $question = $this->createOrUpdateQuestion(
            $questionResult['question'],
            $questionText,
            $explanation,
            'EXTERNAL',
            $exam->id,
            $categoryId,
            $sourceId,
            $sequence,
            $dbQuestionType,
            $questionImage,
            $questionVideo
        );

        if ($isUpdate) {
            $stats['questions_updated']++;
        } else {
            $stats['questions_created']++;
        }

        // Set Dutch translation
        $question->setTranslation('question_text', 'nl', $questionText);
        if (!empty($explanation)) {
            $question->setTranslation('explanation', 'nl', $explanation);
        }

        // Generate answers
        $answerCount = $this->generateAnswers(
            $excelQuestionType,
            $dbQuestionType,
            $answerData,
            $correctIndices,
            $correctAnswer,
            $question->id,
            $row
        );
        $stats['answers_created'] += $answerCount;

        return $stats;
    }

    /**
     * Process BUILT_IN question from row data
     */
    private function processBuiltInQuestion(array $row, ?int $sourceId, ?int $categoryId): array
    {
        $stats = ['exams_created' => 0, 'questions_created' => 0, 'questions_updated' => 0, 'answers_created' => 0];

        // Use "Our exam id" value as exam name
        $ourExamId = trim($row['Our exam id'] ?? '');
        if (empty($ourExamId)) {
            throw new \Exception('Our exam id is required for BUILT_IN questions');
        }
        $examName = $ourExamId;

        // Find or create BUILT_IN exam
        $examResult = $this->findOrCreateExam($examName, 'BUILT_IN', $sourceId, $categoryId);
        if ($examResult['created']) {
            $stats['exams_created']++;
        }
        $exam = $examResult['exam'];

        // Parse question data
        $questionText = trim($row['Question rewritten']);
        $explanation = trim($row['Explanation rewritten'] ?? '');
        // Use "Our exam id" value as sequence (parse to int if numeric, otherwise use 1)
        $sequence = is_numeric($ourExamId) ? (int)$ourExamId : 1;
        $excelQuestionType = $this->normalizeQuestionType(trim($row['Question type'] ?? 'multiple_choice'));
        $questionImage = trim($row['Question image'] ?? '');
        $questionVideo = trim($row['Question video'] ?? '');
        $correctAnswer = trim($row['Correct answer'] ?? '');

        // Parse answers from A1-A8 rewritten columns (text, x, y, image)
        $answerData = $this->parseAnswerData($row, 'rewritten');

        // Parse correct answer indices (same as original)
        $correctIndices = $this->parseCorrectAnswer($correctAnswer, $excelQuestionType);

        // Map to database question type
        $dbQuestionType = $this->mapQuestionType($excelQuestionType, $answerData, $correctIndices);

        // Find or create question
        $questionResult = $this->findOrCreateQuestion($exam->id, $sequence, 'BUILT_IN');
        $isUpdate = !$questionResult['created'];
        
        // Delete existing answers before creating/updating question
        if ($questionResult['question']) {
            $this->deleteExistingAnswers($questionResult['question']->id);
        }
        
        // Create or update question
        $question = $this->createOrUpdateQuestion(
            $questionResult['question'],
            $questionText,
            $explanation,
            'BUILT_IN',
            $exam->id,
            $categoryId,
            $sourceId,
            $sequence,
            $dbQuestionType,
            $questionImage,
            $questionVideo
        );

        if ($isUpdate) {
            $stats['questions_updated']++;
        } else {
            $stats['questions_created']++;
        }

        // Set Dutch translation
        $question->setTranslation('question_text', 'nl', $questionText);
        if (!empty($explanation)) {
            $question->setTranslation('explanation', 'nl', $explanation);
        }

        // Generate answers
        $answerCount = $this->generateAnswers(
            $excelQuestionType,
            $dbQuestionType,
            $answerData,
            $correctIndices,
            $correctAnswer,
            $question->id,
            $row
        );
        $stats['answers_created'] += $answerCount;

        return $stats;
    }

    /**
     * Find or create a source by name
     */
    private function findOrCreateSource(string $sourceName): array
    {
        $source = Source::where('name', $sourceName)->first();
        $created = false;

        if (!$source) {
            $source = Source::create(['name' => $sourceName]);
            $created = true;
            Log::info("Created source: {$sourceName}");
        }

        return ['source' => $source, 'created' => $created];
    }

    /**
     * Find or create a category by name
     */
    private function findOrCreateCategory(string $categoryName): Category
    {
        $category = $this->categoryRepository->findByName($categoryName);

        if (!$category) {
            $category = $this->categoryRepository->create([
                'name' => $categoryName,
                'description' => '',
                'type' => 'QUESTION',
            ]);
            
            // Set Dutch translation
            $category->setTranslation('name', 'nl', $categoryName);
            
            Log::info("Created category: {$categoryName}");
        }

        return $category;
    }

    /**
     * Find or create an exam
     */
    private function findOrCreateExam(string $examName, string $sourceType, ?int $sourceId, ?int $categoryId): array
    {
        $exam = $this->examRepository->findByName($examName);
        $created = false;

        if (!$exam) {
            $exam = $this->examRepository->create([
                'name' => $examName,
                'description' => '',
                'image_url' => null,
                'sequence' => 0,
                'passed_minimum_score' => 70,
                'category_id' => $categoryId,
                'limit_time_duration' => 40,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]);
            
            // Set Dutch translation
            $exam->setTranslation('name', 'nl', $examName);
            
            $created = true;
            Log::info("Created exam: {$examName} (source_type: {$sourceType})");
        }

        return ['exam' => $exam, 'created' => $created];
    }

    /**
     * Find existing question by exam_id, sequence, and source_type
     * Removed sequence check to allow duplicate questions with same sequence across different exam imports
     */
    private function findOrCreateQuestion(int $examId, int $sequence, string $sourceType): array
    {
        // Always create new questions to allow duplicates across different exam IDs
        return [
            'question' => null,
            'created' => true
        ];
    }

    /**
     * Create or update a question
     */
    private function createOrUpdateQuestion(
        ?Question $existingQuestion,
        string $questionText,
        string $explanation,
        string $sourceType,
        int $examId,
        ?int $categoryId,
        ?int $sourceId,
        int $sequence,
        string $dbQuestionType,
        string $questionImage,
        string $questionVideo
    ): Question {
        $questionData = [
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'exam_id' => $examId,
            'category_id' => $categoryId,
            'question_text' => $questionText,
            'explanation' => $explanation,
            'type' => $dbQuestionType,
            'image_url' => !empty($questionImage) ? $questionImage : null,
            'video_url' => !empty($questionVideo) ? $questionVideo : null,
            'sequence' => $sequence,
            // 'passed_count' => 0,
        ];

        if ($existingQuestion) {
            // Update existing question
            $existingQuestion->update($questionData);
            return $existingQuestion;
        } else {
            // Create new question
            $questionData['id'] = (string) Str::uuid();
            return Question::create($questionData);
        }
    }

    /**
     * Delete all existing answers for a question
     */
    private function deleteExistingAnswers(string $questionId): void
    {
        // Force delete to remove soft-deleted records that might conflict with new UUIDs
        Answer::where('question_id', $questionId)->forceDelete();
    }

    /**
     * Normalize question type string to handle various formats
     */
    private function normalizeQuestionType(string $questionType): string
    {
        // Convert to lowercase
        $normalized = strtolower($questionType);
        
        // Replace spaces and hyphens with underscores
        $normalized = str_replace([' ', '-'], '_', $normalized);
        
        // Remove any non-alphanumeric characters except underscores
        $normalized = preg_replace('/[^a-z0-9_]/', '', $normalized);
        
        return $normalized;
    }

    /**
     * Map Excel question type to database question type
     */
    private function mapQuestionType(string $excelType, array $answerData, array $correctIndices): string
    {
        $dbType = '';
        
        switch ($excelType) {
            case 'multiple_response':
                $dbType = 'MULTIPLE_SELECT';
                break;

            case 'multiple_choice':
                $dbType = 'MULTIPLE_OPTION';
                break;

            case 'yes_no':
                $dbType = 'MULTIPLE_OPTION';
                break;

            case 'click_image':
                // Multiple correct answers -> MULTIPLE_SELECT, single -> MULTIPLE_OPTION
                $dbType = count($correctIndices) > 1 ? 'MULTIPLE_SELECT' : 'MULTIPLE_OPTION';
                break;

            case 'open_input':
                $dbType = 'INPUT';
                break;

            case 'drag_drop':
                // Both option and order types use DRAG_AND_DROP, difference is in answer structure
                $dbType = 'DRAG_AND_DROP';
                break;

            default:
                $dbType = 'MULTIPLE_OPTION';
                break;
        }
        
        return $dbType;
    }

    /**
     * Parse answer data from Excel row including text, x, y coordinates, and image
     */
    private function parseAnswerData(array $row, string $type): array
    {
        $answers = [];
        $suffix = $type === 'original' ? ' original' : ' rewritten';

        for ($i = 1; $i <= 8; $i++) {
            $textKey = "A{$i}{$suffix}";
            $text = isset($row[$textKey]) ? trim($row[$textKey]) : '';
            
            if ($text !== '') {
                $answers[] = [
                    'text' => $text,
                    'x' => isset($row["A{$i} x"]) ? trim($row["A{$i} x"]) : null,
                    'y' => isset($row["A{$i} y"]) ? trim($row["A{$i} y"]) : null,
                    'image' => isset($row["A{$i} image"]) ? trim($row["A{$i} image"]) : null,
                ];
            }
        }

        return $answers;
    }

    /**
     * Parse answer texts from Excel row (deprecated - use parseAnswerData instead)
     */
    private function parseAnswerTexts(array $row, string $type): array
    {
        $answers = [];
        $suffix = $type === 'original' ? ' original' : ' rewritten';

        for ($i = 1; $i <= 8; $i++) {
            $key = "A{$i}{$suffix}";
            if (isset($row[$key]) && trim($row[$key]) !== '') {
                $answers[] = trim($row[$key]);
            }
        }

        return $answers;
    }

    /**
     * Parse correct answer string to array of indices
     */
    private function parseCorrectAnswer(string $correctAnswer, string $questionType): array
    {
        if (empty($correctAnswer)) {
            return [1]; // Default to first answer
        }

        $correctAnswer = trim($correctAnswer);
        $indices = [];

        // Handle "All correct"
        if (stripos($correctAnswer, 'all correct') !== false) {
            return [1, 2, 3, 4, 5, 6, 7, 8]; // All possible answers
        }

        // Handle "Symbool X" format (for click_image)
        if (preg_match_all('/Symbool\s+(\d+)/i', $correctAnswer, $matches)) {
            return array_map('intval', $matches[1]);
        }

        // Handle range format "1 - 3" or "1-3"
        if (preg_match('/(\d+)\s*-\s*(\d+)/', $correctAnswer, $matches)) {
            $start = (int)$matches[1];
            $end = (int)$matches[2];
            return range($start, $end);
        }

        // Handle comma-separated "1,2,3"
        if (strpos($correctAnswer, ',') !== false) {
            $parts = explode(',', $correctAnswer);
            foreach ($parts as $part) {
                if (is_numeric(trim($part))) {
                    $indices[] = (int)trim($part);
                }
            }
            return $indices;
        }

        // Handle ampersand-separated "1 & 2" or "1&2"
        if (strpos($correctAnswer, '&') !== false) {
            $parts = explode('&', $correctAnswer);
            foreach ($parts as $part) {
                if (is_numeric(trim($part))) {
                    $indices[] = (int)trim($part);
                }
            }
            return $indices;
        }

        // Single number
        if (is_numeric($correctAnswer)) {
            return [(int)$correctAnswer];
        }

        // Default to first answer if can't parse
        return [1];
    }

    /**
     * Generate answers based on question type
     */
    private function generateAnswers(
        string $excelQuestionType,
        string $dbQuestionType,
        array $answerData,
        array $correctIndices,
        string $correctAnswerRaw,
        string $questionId,
        array $row
    ): int {
        $answers = [];

        switch ($excelQuestionType) {
            case 'yes_no':
                $answers = $this->generateYesNoAnswers($correctIndices, $questionId);
                break;

            case 'click_image':
                $answers = $this->generateClickImageAnswers($answerData, $correctIndices, $questionId);
                break;

            case 'drag_drop':
                if (empty($answerData)) {
                    // DRAG_AND_DROP: 3 items
                    $answers = $this->generateDragDropOptionAnswers($correctIndices, $questionId, $row);
                } else {
                    // DRAG_AND_DROP: draggable items with zones
                    $answers = $this->generateDragDropOrderAnswers($answerData, $correctIndices, $questionId);
                }
                break;

            case 'open_input':
                $answers = $this->generateInputAnswers($correctAnswerRaw, $questionId);
                break;

            default:
                // Standard multiple choice/select
                $answers = $this->generateStandardAnswers($answerData, $correctIndices, $questionId);
                break;
        }

        // Create all answers
        foreach ($answers as $answerData) {
            $answer = Answer::create($answerData);
            
            // Set Dutch translation if provided
            if (isset($answerData['answer_text_nl'])) {
                $answer->setTranslation('answer_text', 'nl', $answerData['answer_text_nl']);
            }
        }

        return count($answers);
    }

    /**
     * Generate yes/no answers
     */
    private function generateYesNoAnswers(array $correctIndices, string $questionId): array
    {
        $answers = [];
        $yesNoTexts = ['Ja', 'Nee'];

        foreach ($yesNoTexts as $index => $text) {
            $answerData = [
                'text' => $text,
                'image_url' => null,
                'video_url' => null,
                'x' => null,
                'y' => null,
                'drop_zone' => null,
                'is_dragable' => false
            ];

            $answers[] = [
                'id' => (string) Str::uuid(),
                'question_id' => $questionId,
                'answer_text' => json_encode($answerData),
                'answer_text_nl' => json_encode($answerData),
                'sequence' => $index + 1,
                'is_correct' => in_array($index + 1, $correctIndices),
            ];
        }

        return $answers;
    }

    /**
     * Generate click image answers
     */
    private function generateClickImageAnswers(array $answerData, array $correctIndices, string $questionId): array
    {
        $answers = [];

        foreach ($answerData as $index => $data) {
            $jsonData = [
                'text' => $data['text'],
                'image_url' => !empty($data['image']) ? $data['image'] : null,
                'video_url' => null,
                'x' => !empty($data['x']) ? $data['x'] : null,
                'y' => !empty($data['y']) ? $data['y'] : null,
                'drop_zone' => null,
                'is_dragable' => false
            ];

            $answers[] = [
                'id' => (string) Str::uuid(),
                'question_id' => $questionId,
                'answer_text' => json_encode($jsonData),
                'answer_text_nl' => json_encode($jsonData),
                'sequence' => $index + 1,
                'is_correct' => in_array($index + 1, $correctIndices),
            ];
        }

        return $answers;
    }

    /**
     * Generate drag and drop answers without A1-A8 (3 draggable items)
     */
    private function generateDragDropOptionAnswers(array $correctIndices, string $questionId, array $row): array
    {
        $answers = [];
        $correctZoneIndex = !empty($correctIndices) ? $correctIndices[0] : 1;

        // Create 3 items - only the correct one is dragable
        for ($i = 1; $i <= 3; $i++) {
            $isCorrect = $i === $correctZoneIndex;
            
            // Read x, y coordinates from Excel
            $x = isset($row["A{$i} x"]) ? trim($row["A{$i} x"]) : null;
            $y = isset($row["A{$i} y"]) ? trim($row["A{$i} y"]) : null;
            
            $answerData = [
                'text' => "Item {$i}",
                'image_url' => null,
                'video_url' => null,
                'x' => !empty($x) ? $x : null,
                'y' => !empty($y) ? $y : null,
                'drop_zone' => $isCorrect ? (string)$correctZoneIndex : null,
                'is_dragable' => $isCorrect
            ];

            $answers[] = [
                'id' => (string) Str::uuid(),
                'question_id' => $questionId,
                'answer_text' => json_encode($answerData),
                'answer_text_nl' => json_encode($answerData),
                'sequence' => $i,
                'is_correct' => $isCorrect,
            ];
        }

        return $answers;
    }

    /**
     * Generate drag and drop answers with A1-A8 (draggable items with zones)
     */
    private function generateDragDropOrderAnswers(array $answerData, array $correctIndices, string $questionId): array
    {
        $answers = [];

        // Create draggable items with zone set to answer text
        foreach ($answerData as $index => $data) {
            $jsonData = [
                'text' => $data['text'],
                'image_url' => !empty($data['image']) ? $data['image'] : null,
                'video_url' => null,
                'x' => !empty($data['x']) ? $data['x'] : null,
                'y' => !empty($data['y']) ? $data['y'] : null,
                'drop_zone' => $data['text'], // Drop zone is the answer text itself
                'is_dragable' => true
            ];

            $answers[] = [
                'id' => (string) Str::uuid(),
                'question_id' => $questionId,
                'answer_text' => json_encode($jsonData),
                'answer_text_nl' => json_encode($jsonData),
                'sequence' => 0, // Will be randomized below
                'is_correct' => in_array($index + 1, $correctIndices),
            ];
        }

        // Randomize sequence
        shuffle($answers);
        foreach ($answers as $index => &$answer) {
            $answer['sequence'] = $index + 1;
        }

        return $answers;
    }

    /**
     * Generate INPUT type answers
     */
    private function generateInputAnswers(string $correctAnswer, string $questionId): array
    {
        $answers = [];

        // For INPUT type, use the correct answer from "Correct answer" column
        $correctText = trim($correctAnswer);

        $answerData = [
            'text' => $correctText,
            'image_url' => null,
            'video_url' => null,
            'x' => null,
            'y' => null,
            'drop_zone' => null,
            'is_dragable' => false
        ];

        $answers[] = [
            'id' => (string) Str::uuid(),
            'question_id' => $questionId,
            'answer_text' => json_encode($answerData),
            'answer_text_nl' => json_encode($answerData),
            'sequence' => 1,
            'is_correct' => true,
        ];

        return $answers;
    }

    /**
     * Generate standard multiple choice/select answers
     */
    private function generateStandardAnswers(array $answerData, array $correctIndices, string $questionId): array
    {
        $answers = [];

        foreach ($answerData as $index => $data) {
            $jsonData = [
                'text' => $data['text'],
                'image_url' => !empty($data['image']) ? $data['image'] : null,
                'video_url' => null,
                'x' => !empty($data['x']) ? $data['x'] : null,
                'y' => !empty($data['y']) ? $data['y'] : null,
                'drop_zone' => null,
                'is_dragable' => false
            ];

            $answers[] = [
                'id' => (string) Str::uuid(),
                'question_id' => $questionId,
                'answer_text' => json_encode($jsonData),
                'answer_text_nl' => json_encode($jsonData),
                'sequence' => $index + 1,
                'is_correct' => in_array($index + 1, $correctIndices),
            ];
        }

        return $answers;
    }

    /**
     * Check if a row is empty
     */
    private function isEmptyRow(array $row): bool
    {
        return empty(array_filter($row, fn($value) => !is_null($value) && trim($value) !== ''));
    }
}
