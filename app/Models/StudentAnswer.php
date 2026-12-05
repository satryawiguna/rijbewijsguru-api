<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class StudentAnswer extends Model
{
    public $timestamps = false;
    
    public $incrementing = false;
    
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'student_exam_id',
        'question_id',
        'answer_text',
        'result',
        'created_at',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'student_exam_id' => 'string',
            'question_id' => 'string',
            'result' => 'boolean',
        ];
    }

    /**
     * Get the student exam that owns the student answer.
     */
    public function studentExam()
    {
        return $this->belongsTo(StudentExam::class);
    }

    /**
     * Global scope to only include answers whose student exam is linked to an exam.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('student_exam_has_exam', function (Builder $builder) {
            $builder->whereHas('studentExam', function ($q) {
                $q->whereNotNull('exam_id');
            });
        });
    }

    /**
     * Get the question that owns the student answer.
     */
    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
