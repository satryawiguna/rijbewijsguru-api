<?php

namespace App\Models;

use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Answer extends Model
{
    use SoftDeletes, Translatable;

    public $incrementing = false;
    
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'question_id',
        'answer_text',
        'image_url',
        'sequence',
        'is_correct',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'question_id' => 'string',
            'sequence' => 'integer',
            'is_correct' => 'boolean',
        ];
    }

    /**
     * Define translatable fields for this model.
     *
     * @return array<int, string>
     */
    public function translatableFields(): array
    {
        return ['answer_text'];
    }

    /**
     * Get the question that owns the answer.
     */
    public function question()
    {
        return $this->belongsTo(Question::class);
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
     * Get the answer text with full URLs for image/video inside JSON.
     */
    protected function answerText(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$value) {
                    return null;
                }
                
                // Try to decode JSON
                $decoded = json_decode($value, true);
                
                // If it's not JSON, return as is
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    return $value;
                }
                
                // Convert image_url if exists and is relative
                if (isset($decoded['image_url']) && $decoded['image_url']) {
                    if (!str_starts_with($decoded['image_url'], 'http://') && 
                        !str_starts_with($decoded['image_url'], 'https://')) {
                        $decoded['image_url'] = Storage::url($decoded['image_url']);
                    }
                }
                
                // Convert video_url if exists and is relative
                if (isset($decoded['video_url']) && $decoded['video_url']) {
                    if (!str_starts_with($decoded['video_url'], 'http://') && 
                        !str_starts_with($decoded['video_url'], 'https://')) {
                        $decoded['video_url'] = Storage::url($decoded['video_url']);
                    }
                }
                
                // Return as JSON string
                return json_encode($decoded);
            }
        );
    }
}
