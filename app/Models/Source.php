<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Source extends Model
{
    protected $fillable = [
        'name'
    ];

    /**
     * Get the exams for the source.
     */
    public function exams()
    {
        return $this->hasMany(Exam::class, 'source_id');
    }

    /**
     * Get the questions for the source.
     */
    public function questions()
    {
        return $this->hasMany(Question::class, 'source_id');
    }
}
