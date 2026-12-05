<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\IBadgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentBadgeController extends Controller
{
    protected IBadgeService $badgeService;

    public function __construct(IBadgeService $badgeService)
    {
        $this->badgeService = $badgeService;
    }

    /**
     * List all badges with earned status for the current student.
     *
     * @group Student Badges
     *
     * Returns all active badges with their details and whether the current
     * authenticated student has earned each badge.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Get earned badges
            $earnedBadges = $this->badgeService->getEarnedBadges($user->id);

            // Get all available badges
            $availableBadges = $this->badgeService->getAvailableBadges();

            // Merge data: mark each available badge as earned or not
            $earnedBadgeIds = $earnedBadges->pluck('id')->toArray();

            $result = $availableBadges->map(function ($badge) use ($earnedBadges, $earnedBadgeIds) {
                $earnedBadge = $earnedBadges->firstWhere('id', $badge->id);

                return [
                    'id' => $badge->id,
                    'name' => $badge->name,
                    'description' => $badge->description,
                    'badge_image_url' => $badge->badge_image_url,
                    'sequence_threshold' => $badge->sequence_threshold,
                    'threshold_type' => $badge->threshold_type ?? 'exam_count',
                    'earned' => in_array($badge->id, $earnedBadgeIds),
                    'earned_at' => $earnedBadge['earned_at'] ?? null,
                ];
            });

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => $result,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to retrieve badges: ' . $e->getMessage(),
            ], 500);
        }
    }
}
