<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Profile extends Model
{
    use SoftDeletes;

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
        'user_id',
        'first_name',
        'last_name',
        'partner_name',
        'birth_date',
        'exam_date',
        'kvk',
        'address_one',
        'address_two',
        'city',
        'country',
        'contact_name',
        'contact_email',
        'contact_phone',
        'mobile',
        'avatar_url',
        'logo_url',
        'student_progress_update_period',
        'locale',
        'phone_number',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'user_id' => 'string',
            'birth_date' => 'date',
            'exam_date' => 'date',
            'student_progress_update_period' => \App\Enums\StudentProgressUpdatePeriod::class,
        ];
    }

    /**
     * Get the user that owns the profile.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
