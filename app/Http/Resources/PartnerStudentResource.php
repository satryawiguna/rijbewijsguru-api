<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartnerStudentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'partner_id' => $this->partner_id,
            'student_id' => $this->student_id,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student->id,
                    'email' => $this->student->email,
                    'is_enable' => $this->student->is_enable,
                    'profile' => $this->student->profile ? [
                        'id' => $this->student->profile->id,
                        'first_name' => $this->student->profile->first_name,
                        'last_name' => $this->student->profile->last_name,
                        'avatar_url' => $this->student->profile->avatar_url,
                    ] : null,
                ];
            }),
            'partner' => $this->whenLoaded('partner', function () {
                return [
                    'id' => $this->partner->id,
                    'email' => $this->partner->email,
                    'profile' => $this->partner->profile ? [
                        'id' => $this->partner->profile->id,
                        'partner_name' => $this->partner->profile->partner_name,
                        'logo_url' => $this->partner->profile->logo_url,
                    ] : null,
                ];
            }),
            // Student exam statistics
            'statistics' => $this->when(isset($this->statistics), $this->statistics),
            // Suspend eligibility
            'can_suspend' => $this->when(isset($this->can_suspend), $this->can_suspend),
            'can_suspend_days_remaining' => $this->when(isset($this->can_suspend_days_remaining), $this->can_suspend_days_remaining),
        ];
    }
}
