<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'slot' => $this->slot,
            'duration' => $this->duration,
            'free_trial_duration' => $this->free_trial_duration,
            'base_price' => $this->base_price,
            'description' => $this->description,
            'is_enable' => $this->is_enable,
            'is_built_in' => $this->is_built_in,
        ];
    }
}