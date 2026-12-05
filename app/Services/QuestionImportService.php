<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Repositories\Contracts\ICategoryRepository;
use App\Repositories\Contracts\IExamRepository;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QuestionImportService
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
     * Import categories, exams, and questions from parsed Excel data
     *
     * @param array $data The parsed Excel data with sheets
     * @return array Import statistics
     */
    public function import(array $data): array
    {
        $stats = [
            'categories_imported' => 0,
            'categories_skipped' => 0,
            'exams_imported' => 0,
            'exams_skipped' => 0,
            'questions_imported' => 0,
            'answers_imported' => 0,
            'errors' => [],
            'skipped_rows' => 0,
        ];

        DB::beginTransaction();

        try {
            // Step 1: Import Categories
            if (isset($data['categories']) && !empty($data['categories'])) {
                $categoryStats = $this->importCategories($data['categories']);
                $stats['categories_imported'] = $categoryStats['imported'];
                $stats['categories_skipped'] = $categoryStats['skipped'];
                $stats['errors'] = array_merge($stats['errors'], $categoryStats['errors']);
            }

            // Step 2: Import Exams
            if (isset($data['exams']) && !empty($data['exams'])) {
                $examStats = $this->importExams($data['exams']);
                $stats['exams_imported'] = $examStats['imported'];
                $stats['exams_skipped'] = $examStats['skipped'];
                $stats['errors'] = array_merge($stats['errors'], $examStats['errors']);
            }

            // Step 3: Import Questions
            if (isset($data['questions']) && !empty($data['questions'])) {
                $questionStats = $this->importQuestions($data['questions']);
                $stats['questions_imported'] = $questionStats['imported'];
                $stats['answers_imported'] = $questionStats['answers'];
                $stats['skipped_rows'] = $questionStats['skipped'];
                $stats['errors'] = array_merge($stats['errors'], $questionStats['errors']);
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Import failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            throw $e;
        }

        return $stats;
    }

    /**
     * Import categories from data
     *
     * @param array $data
     * @return array
     */
    private function importCategories(array $data): array
    {
        $stats = ['imported' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($data as $index => $row) {
            $rowNumber = $index + 2;

            try {
                if ($this->isEmptyRow($row)) {
                    $stats['skipped']++;
                    continue;
                }

                $name = trim($row['name'] ?? '');
                if (empty($name)) {
                    $stats['errors'][] = "Category row $rowNumber: Name is required";
                    $stats['skipped']++;
                    continue;
                }

                // Check if category already exists
                $existing = $this->categoryRepository->findByName($name);
                if ($existing) {
                    $stats['skipped']++;
                    Log::info("Category '$name' already exists, skipping");
                    continue;
                }

                // Create category
                $categoryData = [
                    'name' => $name,
                    'description' => trim($row['description'] ?? ''),
                    'type' => trim($row['type'] ?? ''),
                    'icon' => trim($row['icon'] ?? ''),
                    'color' => trim($row['color'] ?? ''),
                ];

                $category = $this->categoryRepository->create($categoryData);

                // Handle translations
                if (!empty($row['name_nl'])) {
                    $category->setTranslation('name', 'nl', trim($row['name_nl']));
                }
                if (!empty($row['description_nl'])) {
                    $category->setTranslation('description', 'nl', trim($row['description_nl']));
                }

                $stats['imported']++;

            } catch (\Exception $e) {
                $stats['errors'][] = "Category row $rowNumber: " . $e->getMessage();
                Log::error("Category import error at row $rowNumber", [
                    'error' => $e->getMessage(),
                    'row' => $row
                ]);
            }
        }

        return $stats;
    }

    /**
     * Import exams from data
     *
     * @param array $data
     * @return array
     */
    private function importExams(array $data): array
    {
        $stats = ['imported' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($data as $index => $row) {
            $rowNumber = $index + 2;

            try {
                if ($this->isEmptyRow($row)) {
                    $stats['skipped']++;
                    continue;
                }

                $name = trim($row['name'] ?? '');
                if (empty($name)) {
                    $stats['errors'][] = "Exam row $rowNumber: Name is required";
                    $stats['skipped']++;
                    continue;
                }

                // Check if exam already exists
                $existing = $this->examRepository->findByName($name);
                if ($existing) {
                    $stats['skipped']++;
                    Log::info("Exam '$name' already exists, skipping");
                    continue;
                }

                // Find category by name
                $categoryId = null;
                if (!empty($row['category_name'])) {
                    $category = $this->categoryRepository->findByName(trim($row['category_name']));
                    if (!$category) {
                        $stats['errors'][] = "Exam row $rowNumber: Category '{$row['category_name']}' not found";
                        $stats['skipped']++;
                        continue;
                    }
                    $categoryId = $category->id;
                }

                // Create exam
                $examData = [
                    'name' => $name,
                    'description' => trim($row['description'] ?? ''),
                    'category_id' => $categoryId,
                    'image_url' => trim($row['image_url'] ?? '') ?: null,
                    'sequence' => !empty($row['sequence']) ? (int)$row['sequence'] : 0,
                    'passed_minimum_score' => !empty($row['passed_minimum_score']) ? (int)$row['passed_minimum_score'] : 80,
                    'limit_time_duration' => !empty($row['limit_time_duration']) ? (int)$row['limit_time_duration'] : null,
                    'source_id' => 'BUILT_IN',
                ];

                $exam = $this->examRepository->create($examData);

                // Handle translations
                if (!empty($row['name_nl'])) {
                    $exam->setTranslation('name', 'nl', trim($row['name_nl']));
                }
                if (!empty($row['description_nl'])) {
                    $exam->setTranslation('description', 'nl', trim($row['description_nl']));
                }

                $stats['imported']++;

            } catch (\Exception $e) {
                $stats['errors'][] = "Exam row $rowNumber: " . $e->getMessage();
                Log::error("Exam import error at row $rowNumber", [
                    'error' => $e->getMessage(),
                    'row' => $row
                ]);
            }
        }

        return $stats;
    }

    /**
     * Import questions from data
     *
     * @param array $data
     * @return array
     */
    private function importQuestions(array $data): array
    {
        $stats = ['imported' => 0, 'answers' => 0, 'skipped' => 0, 'errors' => []];

        $currentQuestion = null;
        $currentQuestionAnswers = [];
        $examSequences = []; // Track sequence per exam

        foreach ($data as $index => $row) {
            $rowNumber = $index + 2;

            try {
                // Skip empty rows
                if ($this->isEmptyRow($row)) {
                    $stats['skipped']++;
                    continue;
                }

                // Check if this is a new question row (has exam_name and question_text)
                if (!empty($row['exam_name']) && !empty($row['question_text'])) {
                    // Save previous question and its answers
                    if ($currentQuestion) {
                        $this->saveAnswers($currentQuestion, $currentQuestionAnswers);
                        $stats['answers'] += count($currentQuestionAnswers);
                    }

                    // Find exam by name
                    $exam = $this->examRepository->findByName(trim($row['exam_name']));
                    if (!$exam) {
                        $stats['errors'][] = "Question row $rowNumber: Exam '{$row['exam_name']}' not found";
                        $currentQuestion = null;
                        $currentQuestionAnswers = [];
                        continue;
                    }

                    // Find category by name if provided
                    $categoryId = null;
                    if (!empty($row['category_name'])) {
                        $category = $this->categoryRepository->findByName(trim($row['category_name']));
                        if (!$category) {
                            $stats['errors'][] = "Question row $rowNumber: Category '{$row['category_name']}' not found";
                            $currentQuestion = null;
                            $currentQuestionAnswers = [];
                            continue;
                        }
                        $categoryId = $category->id;
                    }

                    // Get sequence for this exam
                    if (!isset($examSequences[$exam->id])) {
                        $examSequences[$exam->id] = Question::where('exam_id', $exam->id)->max('sequence') ?? 0;
                    }
                    $examSequences[$exam->id]++;

                    // Create new question
                    $currentQuestion = $this->createQuestion($row, $exam->id, $categoryId, $examSequences[$exam->id]);
                    $stats['imported']++;

                    // Reset answers array
                    $currentQuestionAnswers = [];
                }

                // Add answer to current question
                if ($currentQuestion && !empty($row['answer_text'])) {
                    $currentQuestionAnswers[] = $this->prepareAnswer($row, $currentQuestion->id);
                }

            } catch (\Exception $e) {
                $stats['errors'][] = "Question row $rowNumber: " . $e->getMessage();
                Log::error("Question import error at row $rowNumber", [
                    'error' => $e->getMessage(),
                    'row' => $row
                ]);
            }
        }

        // Save last question's answers
        if ($currentQuestion && count($currentQuestionAnswers) > 0) {
            $this->saveAnswers($currentQuestion, $currentQuestionAnswers);
            $stats['answers'] += count($currentQuestionAnswers);
        }

        return $stats;
    }

    /**
     * Check if a row is empty
     */
    private function isEmptyRow(array $row): bool
    {
        return empty(array_filter($row, fn($value) => !is_null($value) && $value !== ''));
    }

    /**
     * Create a question from row data
     */
    private function createQuestion(array $row, int $examId, ?int $categoryId, int $sequence): Question
    {
        $questionType = strtoupper(trim($row['question_type'] ?? 'MULTIPLE_OPTION'));
        
        // Validate question type
        $validTypes = ['MULTIPLE_OPTION', 'MULTIPLE_SELECT', 'DRAG_AND_DROP', 'INPUT'];
        if (!in_array($questionType, $validTypes)) {
            $questionType = 'MULTIPLE_OPTION';
        }

        $questionData = [
            'id' => (string) Str::uuid(),
            'source_type' => 'BUILT_IN',
            'source_id' => null,
            'exam_id' => $examId,
            'category_id' => $categoryId ?? $row['category_id'] ?? null,
            'question_text' => trim($row['question_text']),
            'explanation' => trim($row['explanation'] ?? ''),
            'type' => $questionType,
            'image_url' => trim($row['image_url'] ?? '') ?: null,
            'video_url' => trim($row['video_url'] ?? '') ?: null,
            'sequence' => $sequence,
        ];

        $question = Question::create($questionData);

        // Handle translations if provided
        if (!empty($row['question_text_nl'])) {
            $question->setTranslation('question_text', 'nl', trim($row['question_text_nl']));
        }
        if (!empty($row['explanation_nl'])) {
            $question->setTranslation('explanation', 'nl', trim($row['explanation_nl']));
        }

        return $question;
    }

    /**
     * Prepare answer data from row
     */
    private function prepareAnswer(array $row, string $questionId): array
    {
        $answerText = trim($row['answer_text']);
        $answerImageUrl = trim($row['answer_image_url'] ?? '') ?: null;
        $answerVideoUrl = trim($row['answer_video_url'] ?? '') ?: null;
        $isCorrect = strtolower(trim($row['is_correct'] ?? 'false'));
        $isCorrect = in_array($isCorrect, ['true', '1', 'yes', 'y']);

        // For drag and drop questions
        $x = isset($row['x']) && $row['x'] !== '' ? trim($row['x']) : null;
        $y = isset($row['y']) && $row['y'] !== '' ? trim($row['y']) : null;
        $dropZone = trim($row['drop_zone'] ?? '') ?: null;
        $isDragable = isset($row['is_dragable']) ? strtolower(trim($row['is_dragable'])) : null;
        $isDragable = $isDragable ? in_array($isDragable, ['true', '1', 'yes', 'y']) : false;

        // Prepare answer data structure
        $answerData = [
            'text' => $answerText,
            'image_url' => $answerImageUrl,
            'video_url' => $answerVideoUrl,
            'x' => $x,
            'y' => $y,
            'drop_zone' => $dropZone,
            'is_dragable' => $isDragable
        ];

        return [
            'id' => (string) Str::uuid(),
            'question_id' => $questionId,
            'answer_text' => json_encode($answerData),
            'answer_text_nl' => !empty($row['answer_text_nl']) ? trim($row['answer_text_nl']) : null,
            'answer_image_url_nl' => !empty($row['answer_image_url_nl']) ? trim($row['answer_image_url_nl']) : null,
            'is_correct' => $isCorrect,
            'sequence' => 0, // Will be set when saving
        ];
    }

    /**
     * Save answers for a question
     */
    private function saveAnswers(Question $question, array $answers): void
    {
        if (empty($answers)) {
            return;
        }

        // Set sequence numbers
        foreach ($answers as $index => $answerData) {
            $answerData['sequence'] = $index + 1;
            
            // Extract translation data
            $answerTextNl = $answerData['answer_text_nl'] ?? null;
            $answerImageUrlNl = $answerData['answer_image_url_nl'] ?? null;
            unset($answerData['answer_text_nl'], $answerData['answer_image_url_nl']);

            // Create answer
            $answer = Answer::create($answerData);

            // Add Dutch translation if provided
            if ($answerTextNl) {
                $currentAnswerData = json_decode($answer->answer_text, true);
                $currentAnswerData['text'] = $answerTextNl;
                if ($answerImageUrlNl) {
                    $currentAnswerData['image_url'] = $answerImageUrlNl;
                }
                $answer->setTranslation('answer_text', 'nl', json_encode($currentAnswerData));
            }
        }
    }
}
