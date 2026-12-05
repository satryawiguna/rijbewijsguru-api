<?php

namespace App\Models;

use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes, Translatable;

    protected $fillable = [
        'name',
        'description',
        'type',
        'icon',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'type' => 'string',
            'icon' => 'string',
        ];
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
     * Get the questions for the category.
     */
    public function questions()
    {
        return $this->hasMany(Question::class);
    }
}
