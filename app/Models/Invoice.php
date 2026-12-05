<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public $incrementing = false;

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
        'subscription_id',
        'noi',
        'amount',
        'tax',
        'amount_w_tax',
        'due_date',
        'status',
        'stripe_payment_intent_id',
        'stripe_checkout_session_id',
        'stripe_invoice_id',
        'payment_url',
        'payment_gateway_metadata',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'subscription_id' => 'string',
            'amount' => 'decimal:2',
            'tax' => 'float',
            'amount_w_tax' => 'decimal:2',
            'due_date' => 'date',
            'status' => 'string',
            'payment_gateway_metadata' => 'array',
        ];
    }

    /**
     * Get the subscription that owns the invoice.
     */
    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get the payments for the invoice.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
