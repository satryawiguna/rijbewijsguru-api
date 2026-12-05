<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomSubscriptionRequestResource extends JsonResource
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
            'request_code' => $this->request_code,
            'email' => $this->email,
            'partner_name' => $this->partner_name,
            'kvk' => $this->kvk,
            'requested_slots' => $this->requested_slots,
            'notes' => $this->notes,
            'status' => $this->status,
            'user' => $this->when($this->user, [
                'id' => $this->user?->id,
                'email' => $this->user?->email,
                'email_verified_at' => $this->user?->email_verified_at,
                'profile' => $this->when($this->user?->profile, [
                    'id' => $this->user?->profile?->id,
                    'partner_name' => $this->user?->profile?->partner_name,
                    'kvk' => $this->user?->profile?->kvk,
                    'first_name' => $this->user?->profile?->first_name,
                    'last_name' => $this->user?->profile?->last_name,
                ]),
            ]),
            'plan' => $this->when($this->plan, [
                'id' => $this->plan?->id,
                'name' => $this->plan?->name,
                'type' => $this->plan?->type,
                'slot' => $this->plan?->slot,
                'base_price' => $this->plan?->base_price,
            ]),
            'subscription' => $this->when($this->subscription, [
                'id' => $this->subscription?->id,
                'status' => $this->subscription?->status,
                'start_date' => $this->subscription?->start_date,
                'end_date' => $this->subscription?->end_date,
            ]),
            'approved_slots' => $this->approved_slots,
            'approved_price' => $this->approved_price,
            'approved_by' => $this->when($this->approver, [
                'id' => $this->approver?->id,
                'email' => $this->approver?->email,
                'profile' => $this->when($this->approver?->profile, [
                    'first_name' => $this->approver?->profile?->first_name,
                    'last_name' => $this->approver?->profile?->last_name,
                ]),
            ]),
            'approved_at' => $this->approved_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
