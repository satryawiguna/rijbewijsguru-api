<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBadgeRequest;
use App\Http\Requests\Admin\UpdateBadgeRequest;
use App\Repositories\Contracts\IBadgeRepository;
use App\Services\Contracts\IBadgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BadgeController extends Controller
{
    protected IBadgeRepository $badgeRepository;
    protected IBadgeService $badgeService;

    public function __construct(
        IBadgeRepository $badgeRepository,
        IBadgeService $badgeService
    ) {
        $this->badgeRepository = $badgeRepository;
        $this->badgeService = $badgeService;
    }

    /**
     * List all badges.
     *
     * @group Admin - Badges
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [];
        if ($request->has('is_active')) {
            $filters['is_active'] = $request->boolean('is_active');
        }

        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);
        $isPaginated = $request->has('page') && $request->has('per_page');

        $badges = $this->badgeRepository->listBadges($filters, $isPaginated ? $perPage : null, $isPaginated ? $page : null);

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $badges,
        ]);
    }

    /**
     * Show a single badge.
     *
     * @group Admin - Badges
     *
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        $badge = $this->badgeRepository->findById($id);

        if (!$badge) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Badge not found',
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $badge,
        ]);
    }

    /**
     * Create a new badge.
     *
     * @group Admin - Badges
     *
     * @param StoreBadgeRequest $request
     * @return JsonResponse
     */
    public function store(StoreBadgeRequest $request): JsonResponse
    {
        try {
            $validatedData = $request->validated();

            // Handle badge image upload
            if ($request->hasFile('badge_image_file')) {
                $imageUrl = $this->handleFileUpload(
                    $request->file('badge_image_file'),
                    'badges'
                );
                $validatedData['badge_image_url'] = $imageUrl;
            }

            // Remove file field from data
            unset($validatedData['badge_image_file']);

            $badge = $this->badgeRepository->create($validatedData);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 201,
                'message' => 'Badge created successfully',
                'result' => $badge,
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to create badge: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a badge.
     *
     * @group Admin - Badges
     *
     * @param string $id
     * @param UpdateBadgeRequest $request
     * @return JsonResponse
     */
    public function update(string $id, UpdateBadgeRequest $request): JsonResponse
    {
        try {
            $badge = $this->badgeRepository->findById($id);

            if (!$badge) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Badge not found',
                ], 404);
            }

            $validatedData = $request->validated();

            // Handle badge image upload
            if ($request->hasFile('badge_image_file')) {
                // Delete old image if exists
                if ($badge->badge_image_url) {
                    $this->deleteFile($badge->badge_image_url);
                }

                $imageUrl = $this->handleFileUpload(
                    $request->file('badge_image_file'),
                    'badges'
                );
                $validatedData['badge_image_url'] = $imageUrl;
            }

            // Remove file field from data
            unset($validatedData['badge_image_file']);

            $badge = $this->badgeRepository->update($id, $validatedData);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Badge updated successfully',
                'result' => $badge,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to update badge: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a badge.
     *
     * @group Admin - Badges
     *
     * @param string $id
     * @return JsonResponse
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $badge = $this->badgeRepository->findById($id);

            if (!$badge) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Badge not found',
                ], 404);
            }

            // Delete associated image if exists
            if ($badge->badge_image_url) {
                $this->deleteFile($badge->badge_image_url);
            }

            $this->badgeRepository->delete($id);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Badge deleted successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to delete badge: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle file upload to storage.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $directory
     * @return string The public URL of the uploaded file
     */
    private function handleFileUpload($file, string $directory): string
    {
        $disk = config('filesystems.default');

        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $path = $directory . '/' . $filename;

        Storage::disk($disk)->put($path, file_get_contents($file), 'public');

        return Storage::disk($disk)->url($path);
    }

    /**
     * Delete a file from storage.
     *
     * @param string $fileUrl
     * @return void
     */
    private function deleteFile(string $fileUrl): void
    {
        try {
            $disk = config('filesystems.default');
            $path = $this->extractPathFromUrl($fileUrl, $disk);

            if ($path && Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        } catch (\Exception $e) {
            \Log::warning('Failed to delete old badge image: ' . $e->getMessage());
        }
    }

    /**
     * Extract storage path from public URL.
     *
     * @param string $url
     * @param string $disk
     * @return string|null
     */
    private function extractPathFromUrl(string $url, string $disk): ?string
    {
        if ($disk === 's3') {
            $bucketUrl = config('filesystems.disks.s3.url');
            if ($bucketUrl && strpos($url, $bucketUrl) === 0) {
                return str_replace($bucketUrl . '/', '', $url);
            }
        }

        if (in_array($disk, ['local', 'public'])) {
            if (preg_match('/\/storage\/(.+)/', $url, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }
}
