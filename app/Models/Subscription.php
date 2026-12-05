<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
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
        'user_id',
        'plan_id',
        'slot_custom',
        'total_slot',
        'start_date',
        'end_date',
        'free_trial_end_date',
        'price',
        'status',
        'stripe_customer_id',
        'stripe_subscription_id',
        'stripe_metadata',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'user_id' => 'string',
            'plan_id' => 'string',
            'slot_custom' => 'integer',
            'total_slot' => 'integer',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'free_trial_end_date' => 'datetime',
            'price' => 'decimal:2',
            'status' => 'string',
            'stripe_metadata' => 'array',
        ];
    }

    /**
     * Check if the subscription is currently in a free trial period.
     */
    public function isOnFreeTrial(): bool
    {
        return $this->free_trial_end_date !== null && now()->lt($this->free_trial_end_date);
    }

    /**
     * Check if the free trial has expired (had a trial but it's now past).
     */
    public function freeTrialExpired(): bool
    {
        return $this->free_trial_end_date !== null && now()->gte($this->free_trial_end_date);
    }

    /**
     * Get the user that owns the subscription.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the plan that owns the subscription.
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Get the invoices for the subscription.
     */
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
