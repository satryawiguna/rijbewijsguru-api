<?php

namespace App\Models;

use App\Enums\StudentExamStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class StudentExam extends Model
{
    protected $table = 'student_exam';
    
    public $incrementing = false;
    
    protected $keyType = 'string';
    
    protected $fillable = [
        'id',
        'user_id',
        'exam_id',
        'taken_start_date',
        'taken_end_date',
        'taken_time_duration',
        'correct_answer_count',
        'incorrect_answer_count',
        'score',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'user_id' => 'string',
            'exam_id' => 'integer',
            'taken_start_date' => 'datetime',
            'taken_end_date' => 'datetime',
            'correct_answer_count' => 'integer',
            'incorrect_answer_count' => 'integer',
            'score' => 'decimal:2',
            'status' => StudentExamStatus::class,
        ];
    }

    /**
     * Get the user that owns the student exam.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the exam that owns the student exam.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Get the student answers for the student exam.
     */
    public function studentAnswers()
    {
        return $this->hasMany(StudentAnswer::class);
    }

    /**
     * Global scope to ensure only student exams linked to an exam are returned by default.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('has_exam', function (Builder $builder) {
            $builder->whereNotNull('exam_id');
        });
    }
}
