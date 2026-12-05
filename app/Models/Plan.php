<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use SoftDeletes;

    public $incrementing = false;
    
    protected $keyType = 'string';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }

    protected $fillable = [
        'id',
        'name',
        'type',
        'package_type',
        'slot',
        'duration',
        'free_trial_duration',
        'base_price',
        'stripe_price_id',
        'description',
        'is_enable',
        'is_built_in',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'slot' => 'integer',
            'free_trial_duration' => 'integer',
            'base_price' => 'decimal:2',
            'stripe_price_id' => 'string',
            'is_enable' => 'boolean',
            'is_built_in' => 'boolean',
            'type' => 'string',
        ];
    }

    /**
     * Check if this plan has a free trial period.
     */
    public function hasFreeTrial(): bool
    {
        return $this->free_trial_duration > 0;
    }

    /**
     * Get the subscriptions for the plan.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
