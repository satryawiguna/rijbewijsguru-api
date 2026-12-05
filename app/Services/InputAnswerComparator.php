<?php

namespace App\Services;

class InputAnswerComparator
{
    /**
     * Map of unit abbreviation variants to their canonical form.
     * Keys are regex patterns, values are the canonical form.
     *
     * Patterns use negative lookbehind (?<![a-z]) instead of \b so they can
     * match when the unit is directly adjacent to a number (e.g. "50kmh").
     */
    private array $unitNormalizations = [
        // Speed: km/h, kmh, kph, km/uur -> km/u
        '/(?<![a-z])km\s*\/?\s*h\b/'    => 'km/u',
        '/(?<![a-z])km\s*\/?\s*uur\b/'  => 'km/u',
        '/(?<![a-z])kph\b/'              => 'km/u',

        // Distance: meter(s), m. -> m
        '/(?<![a-z])meters?\b/'          => 'm',
        '/(?<![a-z])m\.\b/'              => 'm',

        // Weight: kilogram(s), kilo, kg. -> kg
        '/(?<![a-z])kilograms?\b/'       => 'kg',
        '/(?<![a-z])kilo\b/'             => 'kg',
        '/(?<![a-z])kg\.\b/'             => 'kg',

        // Time: minute(s), min. -> min
        '/(?<![a-z])minutes?\b/'         => 'min',
        '/(?<![a-z])min\.\b/'            => 'min',
        // second(s), sec. -> s
        '/(?<![a-z])seconds?\b/'         => 's',
        '/(?<![a-z])sec\.\b/'            => 's',
        // hour(s), uur -> u (Dutch: uur)
        '/(?<![a-z])hours?\b/'           => 'u',
        '/(?<![a-z])uur\b/'              => 'u',

        // Percentage: procent -> %
        '/(?<![a-z])procent\b/'          => '%',
    ];

    /**
     * Normalize a string for comparison.
     *
     * Applies transformations to make student answers comparable
     * to stored answer keys regardless of superficial differences.
     *
     * @param string $input
     * @return string
     */
    public function normalize(string $input): string
    {
        $str = $input;

        // 1. Trim leading/trailing whitespace
        $str = trim($str);

        // 2. Lowercase FIRST so all subsequent patterns work case-insensitively
        $str = mb_strtolower($str);

        // 3. Add space between digit and adjacent unit (e.g. "20m" -> "20 m", "50km/h" -> "50 km/h")
        //    Uses negative lookbehind to avoid splitting inside larger words
        $str = preg_replace('/(?<=\d)(?=[a-z%])/m', ' ', $str);

        // 4. Normalize unit abbreviations to canonical form
        foreach ($this->unitNormalizations as $pattern => $canonical) {
            $str = preg_replace($pattern, $canonical, $str);
        }

        // 5. Collapse multiple internal whitespace to single space
        $str = preg_replace('/\s+/', ' ', $str);

        // 6. Remove trailing period
        $str = rtrim($str, '.');

        // 7. Normalize Dutch decimal comma to decimal point: "2,55" -> "2.55"
        $str = preg_replace('/(\d),(\d)/', '$1.$2', $str);

        return trim($str);
    }

    /**
     * Compare a student's answer against the correct answer key.
     *
     * Applies normalization to both sides before performing an exact string comparison.
     * This handles:
     * - Case differences ("Stop" vs "stop")
     * - Unit abbreviation variations ("km/h" vs "km/u", "meter" vs "m")
     * - Whitespace variations ("  50  " vs "50")
     * - Missing space between number and unit ("50km/u" vs "50 km/u")
     * - Trailing punctuation ("50." vs "50")
     * - Decimal separator differences ("2,55" vs "2.55")
     *
     * @param string $studentAnswer The answer submitted by the student
     * @param string $correctAnswer The correct answer from the answer key
     * @return bool True if the answers match after normalization
     */
    public function compare(string $studentAnswer, string $correctAnswer): bool
    {
        return $this->normalize($studentAnswer) === $this->normalize($correctAnswer);
    }
}
