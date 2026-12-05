<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CustomSubscriptionRequest extends Model
{
    public $incrementing = false;
    
    protected $keyType = 'string';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->request_code)) {
                $model->request_code = 'CSR-' . strtoupper(Str::random(10));
            }
        });
    }
    
    protected $fillable = [
        'id',
        'request_code',
        'email',
        'partner_name',
        'kvk',
        'requested_slots',
        'notes',
        'status',
        'user_id',
        'plan_id',
        'subscription_id',
        'approved_slots',
        'approved_price',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'user_id' => 'string',
            'plan_id' => 'string',
            'subscription_id' => 'string',
            'approved_by' => 'string',
            'requested_slots' => 'integer',
            'approved_slots' => 'integer',
            'approved_price' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Get the user associated with the request.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the plan associated with the request.
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Get the subscription associated with the request.
     */
    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get the admin who approved the request.
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
