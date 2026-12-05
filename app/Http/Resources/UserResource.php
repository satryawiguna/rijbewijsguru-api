<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'email' => $this->email,
            'is_enable' => $this->is_enable,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'profile' => $this->whenLoaded('profile', function () {
                return [
                    'id' => $this->profile->id,
                    'first_name' => $this->profile->first_name,
                    'last_name' => $this->profile->last_name,
                    'partner_name' => $this->profile->partner_name,
                    'birth_date' => $this->profile->birth_date?->toDateString(),
                    'exam_date' => $this->profile->exam_date?->toDateString(),
                    'kvk' => $this->profile->kvk,
                    'address_one' => $this->profile->address_one,
                    'address_two' => $this->profile->address_two,
                    'city' => $this->profile->city,
                    'country' => $this->profile->country,
                    'contact_name' => $this->profile->contact_name,
                    'contact_email' => $this->profile->contact_email,
                    'contact_phone' => $this->profile->contact_phone,
                    'mobile' => $this->profile->mobile,
                    'avatar_url' => $this->profile->avatar_url,
                    'logo_url' => $this->profile->logo_url,
                    'student_progress_update_period' => $this->profile->student_progress_update_period,
                    'locale'=> $this->profile->locale,
                ];
            }),
            'roles' => $this->whenLoaded('roles', function () {
                return $this->roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'guard_name' => $role->guard_name,
                    ];
                });
            }),
            'active_students_count' => $this->when(
                array_key_exists('active_students_count', $this->resource->getAttributes()),
                fn () => (int) $this->resource->active_students_count
            ),
            'suspended_students_count' => $this->when(
                array_key_exists('suspended_students_count', $this->resource->getAttributes()),
                fn () => (int) $this->resource->suspended_students_count
            ),
            'pending_students_count' => $this->when(
                array_key_exists('pending_students_count', $this->resource->getAttributes()),
                fn () => (int) $this->resource->pending_students_count
            ),
            'total_students_count' => $this->when(
                array_key_exists('total_students_count', $this->resource->getAttributes()),
                fn () => (int) $this->resource->total_students_count
            ),
        ];
    }
}
