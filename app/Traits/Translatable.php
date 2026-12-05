<?php

namespace App\Traits;

use App\Models\Translation;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\App;

trait Translatable
{
    /**
     * Define which fields are translatable.
     * This method must be implemented in the model using this trait.
     *
     * @return array<int, string>
     */
    abstract public function translatableFields(): array;

    /**
     * Check if the given (or current) locale is the default/fallback locale.
     *
     * @param string|null $locale
     * @return bool
     */
    public static function isDefaultLocale(?string $locale = null): bool
    {
        $locale = $locale ?? App::getLocale();
        return $locale === config('app.fallback_locale');
    }

    /**
     * Get all translations for this model.
     *
     * @return MorphMany
     */
    public function translations(): MorphMany
    {
        return $this->morphMany(Translation::class, 'translatable');
    }

    /**
     * Get translation for specific field and locale.
     *
     * @param string $field
     * @param string|null $locale
     * @return string|null
     */
    public function getTranslation(string $field, ?string $locale = null): ?string
    {
        $locale = $locale ?? App::getLocale();
        
        // If requesting fallback locale, try the original attribute first.
        // If it returns null (e.g. field is not a real DB column), fall through
        // to the translations table so virtual fields like tts_url still resolve.
        if ($locale === config('app.fallback_locale')) {
            $value = $this->getAttribute($field);
            if ($value !== null) {
                return $value;
            }
        }

        $translation = $this->translations()
            ->where('field', $field)
            ->where('locale', $locale)
            ->first();

        // Return translation if exists, otherwise fallback to original attribute
        return $translation?->value ?? $this->getAttribute($field);
    }

    /**
     * Set translation for specific field and locale.
     *
     * @param string $field
     * @param string $locale
     * @param string $value
     * @return void
     */
    public function setTranslation(string $field, string $locale, string $value): void
    {
        $this->translations()->updateOrCreate(
            [
                'field' => $field,
                'locale' => $locale,
            ],
            [
                'value' => $value,
            ]
        );
    }

    /**
     * Get all translations for a specific field across all locales.
     *
     * @param string $field
     * @return array<string, string>
     */
    public function getTranslations(string $field): array
    {
        $translations = $this->translations()
            ->where('field', $field)
            ->get()
            ->pluck('value', 'locale')
            ->toArray();

        // Include the original value for fallback locale
        $fallbackLocale = config('app.fallback_locale');
        if (!isset($translations[$fallbackLocale]) && $this->getAttribute($field)) {
            $translations[$fallbackLocale] = $this->getAttribute($field);
        }

        return $translations;
    }

    /**
     * Get all translations for all translatable fields.
     *
     * @return array<string, array<string, string>>
     */
    public function getAllTranslations(): array
    {
        $result = [];
        
        foreach ($this->translatableFields() as $field) {
            $result[$field] = $this->getTranslations($field);
        }

        return $result;
    }

    /**
     * Translate the model's translatable fields to a specific locale.
     * This mutates the model's attributes in memory.
     *
     * @param string|null $locale
     * @return self
     */
    public function translate(?string $locale = null): self
    {
        $locale = $locale ?? App::getLocale();
        
        foreach ($this->translatableFields() as $field) {
            $translation = $this->getTranslation($field, $locale);
            if ($translation !== null) {
                $this->setAttribute($field, $translation);
            }
        }

        return $this;
    }

    /**
     * Set multiple translations at once.
     *
     * @param array<string, array<string, string>> $translations
     * @return void
     */
    public function setTranslations(array $translations): void
    {
        foreach ($translations as $locale => $fields) {
            foreach ($fields as $field => $value) {
                if (in_array($field, $this->translatableFields())) {
                    $this->setTranslation($field, $locale, $value);
                }
            }
        }
    }

    /**
     * Delete all translations for a specific field.
     *
     * @param string $field
     * @return void
     */
    public function deleteTranslations(string $field): void
    {
        $this->translations()->where('field', $field)->delete();
    }

    /**
     * Check if a translation exists for a specific field and locale.
     *
     * @param string $field
     * @param string|null $locale
     * @return bool
     */
    public function hasTranslation(string $field, ?string $locale = null): bool
    {
        $locale = $locale ?? App::getLocale();
        
        return $this->translations()
            ->where('field', $field)
            ->where('locale', $locale)
            ->exists();
    }

    /**
     * Scope to filter models by translated field value.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $field
     * @param string $value
     * @param string|null $locale
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWhereTranslation($query, string $field, string $value, ?string $locale = null)
    {
        $locale = $locale ?? App::getLocale();
        
        return $query->whereHas('translations', function ($q) use ($field, $value, $locale) {
            $q->where('field', $field)
                ->where('locale', $locale)
                ->where('value', 'LIKE', "%{$value}%");
        });
    }

    /**
     * Scope to eager load translations for better performance.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithTranslations($query)
    {
        return $query->with('translations');
    }
}
