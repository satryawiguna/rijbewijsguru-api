<?php

namespace App\Models;

use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use SoftDeletes, Translatable;

    protected $fillable = [
        'name',
        'description',
        'image_url',
        'sequence',
        'passed_minimum_score',
        'category_id',
        'limit_time_duration',
        'source_type',
        'source_id',
        'published',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'passed_minimum_score' => 'integer',
            'category_id' => 'integer',
            'limit_time_duration' => 'integer',
            'published' => 'boolean',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('builtInOnly', function ($builder) {
            // Check if show_external_question setting is enabled
            $showExternal = Setting::where('key', 'show_external_question')->value('value');
            
            // If setting is false (0), only show BUILT_IN questions
            if (!$showExternal || $showExternal === '0') {
                $builder->where('source_type', 'BUILT_IN');
            }
        });
    }

    /**
     * Scope to filter only published exams.
     */
    public function scopePublished($query)
    {
        return $query->where('published', true);
    }

    /**
     * Define translatable fields for this model.
     *
     * @return array<int, string>
     */
    public function translatableFields(): array
    {
        return ['name', 'description'];
    }

    /**
     * Get the category that owns the exam.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the questions for the exam.
     */
    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    /**
     * Get the student exams for the exam.
     */
    public function studentExams()
    {
        return $this->hasMany(StudentExam::class);
    }

    /**
     * Get the source that owns the exam.
     */
    public function source()
    {
        return $this->belongsTo(Source::class, 'source_id');
    }
}
