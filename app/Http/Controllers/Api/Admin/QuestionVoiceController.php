<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class QuestionVoiceController extends Controller
{
    /**
     * Generate TTS voice files.
     *
     * Request body (all optional):
     *   question_id  string  – single question UUID
     *   exam         string  – exam ID (all questions in that exam)
     *   locale       string  – "nl" | "en" (omit to use command default: nl)
     *   force        bool    – overwrite existing tts_url rows
     *
     * When neither question_id nor exam is provided, all questions are processed.
     */
    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['nullable', 'string'],
            'exam'        => ['nullable', 'string'],
            'locale'      => ['nullable', 'string', 'in:nl,en'],
            'force'       => ['nullable', 'boolean'],
        ]);

        $args = $this->buildArgs($validated, command: 'tts:generate');

        $exitCode = Artisan::call('tts:generate', $args);
        $output   = Artisan::output();

        return response()->json([
            'success' => $exitCode === 0,
            'output'  => trim($output),
        ], $exitCode === 0 ? 200 : 500);
    }

    /**
     * Clean (delete) TTS voice files and their translation rows.
     *
     * Request body (all optional):
     *   question_id  string  – single question UUID  (maps to --exam with single question fallback)
     *   exam         string  – exam ID
     *   locale       string  – "nl" | "en" (omit for all locales)
     *
     * NOTE: the tts:clean command requires interactive confirmation; we bypass
     * that by not using --exam without question_id.  For safety the clean
     * endpoint requires at least one scope (question_id or exam).
     */
    public function clean(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['nullable', 'string'],
            'exam'        => ['nullable', 'string'],
            'locale'      => ['nullable', 'string', 'in:nl,en'],
        ]);

        if (empty($validated['question_id']) && empty($validated['exam'])) {
            return response()->json([
                'message' => 'Provide at least question_id or exam to scope the clean operation.',
            ], 422);
        }

        $args = $this->buildArgs($validated, command: 'tts:clean');

        // Pass --force to bypass the interactive confirmation prompt.
        $exitCode = Artisan::call('tts:clean', array_merge($args, ['--force' => true]));
        $output   = Artisan::output();

        return response()->json([
            'success' => $exitCode === 0,
            'output'  => trim($output),
        ], $exitCode === 0 ? 200 : 500);
    }

    // -------------------------------------------------------------------------

    private function buildArgs(array $validated, string $command): array
    {
        $args = [];

        if (!empty($validated['question_id'])) {
            // Both generate and clean accept a positional question_id argument
            $args['question_id'] = $validated['question_id'];
        }

        if (!empty($validated['exam'])) {
            $args['--exam'] = $validated['exam'];
        }

        if (!empty($validated['locale'])) {
            $args['--locale'] = $validated['locale'];
        }

        if ($command === 'tts:generate' && !empty($validated['force'])) {
            $args['--force'] = true;
        }

        return $args;
    }
}
