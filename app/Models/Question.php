<?php

namespace App\Models;

use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    use SoftDeletes, Translatable;

    public $incrementing = false;
    
    protected $keyType = 'string';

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

    protected $fillable = [
        'id',
        'source_type',
        'source_id',
        'exam_id',
        'question_text',
        'explanation',
        'type',
        'category_id',
        'image_url',
        'video_url',
        'sequence',
        'passed_count',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'source' => 'string',
            'source_question_id' => 'string',
            'exam_id' => 'integer',
            'category_id' => 'integer',
            'sequence' => 'integer',
            'passed_count' => 'integer',
            'type' => 'string',
        ];
    }

    /**
     * Define translatable fields for this model.
     *
     * @return array<int, string>
     */
    public function translatableFields(): array
    {
        return ['question_text', 'explanation', 'tts_url'];
    }

    /**
     * Get the exam that owns the question.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Get the category that owns the question.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the answers for the question.
     */
    public function answers()
    {
        return $this->hasMany(Answer::class);
    }

    /**
     * Get the student answers for the question.
     */
    public function studentAnswers()
    {
        return $this->hasMany(StudentAnswer::class);
    }

    /**
     * Get the source that this question is linked to.
     */
    public function source()
    {
        return $this->belongsTo(Source::class, 'source_id');
    }

    /**
     * Get the questions that are linked to this question as source.
     */
    public function linkedQuestions()
    {
        return $this->hasMany(Question::class, 'source_question_id');
    }

    /**
     * Get the image URL as a full URL.
     */
    protected function imageUrl(): Attribute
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

    /**
     * Get the video URL as a full URL.
     */
    protected function videoUrl(): Attribute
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

    /**
     * Get the TTS audio URL as a full URL for the default locale.
     * For locale-aware resolution use getTranslation('tts_url', $locale) + Storage::url().
     */
    protected function ttsUrl(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$value) {
                    return null;
                }
                if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                    return $value;
                }
                return Storage::url($value);
            }
        );
    }
}
