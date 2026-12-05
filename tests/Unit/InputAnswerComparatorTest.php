<?php

namespace Tests\Unit;

use App\Services\InputAnswerComparator;
use PHPUnit\Framework\TestCase;

class InputAnswerComparatorTest extends TestCase
{
    private InputAnswerComparator $comparator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->comparator = new InputAnswerComparator();
    }

    // ─── Exact match ───────────────────────────────────────────────

    public function test_exact_match(): void
    {
        $this->assertTrue($this->comparator->compare('50', '50'));
    }

    // ─── Case insensitivity ─────────────────────────────────────────

    public function test_case_insensitive(): void
    {
        $this->assertTrue($this->comparator->compare('STOP', 'stop'));
        $this->assertTrue($this->comparator->compare('Stop', 'stop'));
        $this->assertTrue($this->comparator->compare('STOPPED', 'stopped'));
    }

    public function test_case_insensitive_with_units(): void
    {
        $this->assertTrue($this->comparator->compare('50 KM/U', '50 km/u'));
        $this->assertTrue($this->comparator->compare('50 Km/H', '50 km/u'));
    }

    // ─── Whitespace ─────────────────────────────────────────────────

    public function test_trim_whitespace(): void
    {
        $this->assertTrue($this->comparator->compare('  50  ', '50'));
        $this->assertTrue($this->comparator->compare('50 ', '50'));
        $this->assertTrue($this->comparator->compare("\t50\n", '50'));
    }

    public function test_internal_whitespace(): void
    {
        $this->assertTrue($this->comparator->compare('50  km/h', '50 km/u'));
        $this->assertTrue($this->comparator->compare('50   km/u', '50 km/u'));
    }

    // ─── Unit abbreviation normalization ───────────────────────────

    public function test_kmh_to_kmu(): void
    {
        $this->assertTrue($this->comparator->compare('50 km/h', '50 km/u'));
        $this->assertTrue($this->comparator->compare('50km/h', '50 km/u'));
        $this->assertTrue($this->comparator->compare('50 kmh', '50 km/u'));
    }

    public function test_kph_to_kmu(): void
    {
        $this->assertTrue($this->comparator->compare('50 kph', '50 km/u'));
    }

    public function test_meter_to_m(): void
    {
        $this->assertTrue($this->comparator->compare('12 meter', '12 m'));
        $this->assertTrue($this->comparator->compare('12 meters', '12 m'));
    }

    public function test_kilogram_to_kg(): void
    {
        $this->assertTrue($this->comparator->compare('3500 kilogram', '3500 kg'));
        $this->assertTrue($this->comparator->compare('3500 kilograms', '3500 kg'));
        $this->assertTrue($this->comparator->compare('3500 kilo', '3500 kg'));
    }

    // ─── Missing space between number and unit ─────────────────────

    public function test_no_space_before_unit(): void
    {
        $this->assertTrue($this->comparator->compare('50km/u', '50 km/u'));
        $this->assertTrue($this->comparator->compare('20m', '20 m'));
        $this->assertTrue($this->comparator->compare('3500kg', '3500 kg'));
        $this->assertTrue($this->comparator->compare('50kmh', '50 km/u'));
    }

    // ─── Trailing punctuation ──────────────────────────────────────

    public function test_trailing_period(): void
    {
        $this->assertTrue($this->comparator->compare('50.', '50'));
        $this->assertTrue($this->comparator->compare('50 km/u.', '50 km/u'));
    }

    // ─── Decimal separator ─────────────────────────────────────────

    public function test_decimal_comma_to_point(): void
    {
        $this->assertTrue($this->comparator->compare('2,55', '2.55'));
        $this->assertTrue($this->comparator->compare('2.55', '2,55'));
    }

    // ─── Dutch characters ──────────────────────────────────────────

    public function test_dutch_characters(): void
    {
        $this->assertTrue($this->comparator->compare('GËVÄAR', 'gëväar'));
    }

    // ─── Real data from the database ───────────────────────────────

    public function test_real_answers_numeric_only(): void
    {
        // Questions that ask for number only
        $this->assertTrue($this->comparator->compare('30', '30'));
        $this->assertTrue($this->comparator->compare('40', '40'));
        $this->assertTrue($this->comparator->compare('90', '90'));
        $this->assertTrue($this->comparator->compare('15', '15'));
        $this->assertTrue($this->comparator->compare('45', '45'));
        $this->assertTrue($this->comparator->compare('60', '60'));
    }

    public function test_real_answers_with_units(): void
    {
        $this->assertTrue($this->comparator->compare('50 km/u', '50 km/u'));
        $this->assertTrue($this->comparator->compare('70 km/u', '70 km/u'));
        $this->assertTrue($this->comparator->compare('12 meter', '12 meter'));
        $this->assertTrue($this->comparator->compare('3500 kg', '3500 kg'));
    }

    public function test_real_answers_student_variations(): void
    {
        // Students may type units differently
        $this->assertTrue($this->comparator->compare('50 km/h', '50 km/u'));
        $this->assertTrue($this->comparator->compare('50kmh', '50 km/u'));
        $this->assertTrue($this->comparator->compare('12 m', '12 meter'));
        $this->assertTrue($this->comparator->compare('3500 kilo', '3500 kg'));
        $this->assertTrue($this->comparator->compare('2.55', '2,55'));
    }

    // ─── Non-matches should be rejected ────────────────────────────

    public function test_non_match_rejected(): void
    {
        $this->assertFalse($this->comparator->compare('50', '60'));
        $this->assertFalse($this->comparator->compare('stop', 'go'));
        $this->assertFalse($this->comparator->compare('100', '50'));
    }

    // ─── Normalize method ──────────────────────────────────────────

    public function test_normalize_method(): void
    {
        $this->assertSame('50 km/u', $this->comparator->normalize('50 KM/H'));
        $this->assertSame('50 km/u', $this->comparator->normalize('  50  KM/H  '));
        $this->assertSame('50 km/u', $this->comparator->normalize('50KM/H'));
        $this->assertSame('12 m', $this->comparator->normalize('12 METER'));
        $this->assertSame('2.55', $this->comparator->normalize('2,55'));
    }
}
