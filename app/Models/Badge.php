<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Badge extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'description',
        'sequence_threshold',
        'badge_image_url',
        'required_to_pass',
        'is_active',
        'threshold_type',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'sequence_threshold' => 'integer',
            'required_to_pass' => 'boolean',
            'is_active' => 'boolean',
            'threshold_type' => 'string',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }

    /**
     * Get the student badges for this badge.
     */
    public function studentBadges()
    {
        return $this->hasMany(StudentBadge::class);
    }

    /**
     * Get the badge image URL as a full URL.
     */
    protected function badgeImageUrl(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$value) {
                    return null;
                }
                // Check if it's already a full URL
                if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                    return $value;
                }
                // Convert relative path to full URL
                return Storage::url($value);
            }
        );
    }
}
