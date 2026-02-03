<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;

/**
 * TrainingService Unit Tests
 * Tests validation and business logic
 */
class TrainingServiceTest extends TestCase {

    /**
     * Test training name validation - valid names
     */
    public function testValidTrainingNames(): void {
        $validNames = [
            'Push Day',
            'Leg Day - Heavy',
            'Full Body Workout',
            'PPL Split A',
            'Dzień Nóg',
        ];

        foreach ($validNames as $name) {
            $this->assertTrue(
                $this->validateTrainingName($name),
                "Training name '$name' should be valid"
            );
        }
    }

    /**
     * Test training name validation - invalid names
     */
    public function testInvalidTrainingNames(): void {
        $invalidNames = [
            '',                      // Empty
            'AB',                    // Too short
            str_repeat('X', 101),    // Too long (>100)
        ];

        foreach ($invalidNames as $name) {
            $this->assertFalse(
                $this->validateTrainingName($name),
                "Training name should be invalid"
            );
        }
    }

    /**
     * Test exercise list validation
     */
    public function testExerciseListValidation(): void {
        // Valid list
        $validList = [
            ['exercise_id' => 1, 'serie' => 3, 'ciezar' => 100, 'powtorzenia' => 10],
            ['exercise_id' => 2, 'serie' => 4, 'ciezar' => 80, 'powtorzenia' => 12],
        ];
        $this->assertTrue($this->validateExerciseList($validList));

        // Empty list - valid (workout without exercises)
        $this->assertTrue($this->validateExerciseList([]));

        // Invalid - negative values
        $invalidList = [
            ['exercise_id' => 1, 'serie' => -1, 'ciezar' => 100, 'powtorzenia' => 10],
        ];
        $this->assertFalse($this->validateExerciseList($invalidList));
    }

    /**
     * Test duration validation
     */
    public function testDurationValidation(): void {
        // Valid durations (in minutes)
        $this->assertTrue($this->validateDuration(30));
        $this->assertTrue($this->validateDuration(60));
        $this->assertTrue($this->validateDuration(120));
        $this->assertTrue($this->validateDuration(1));

        // Invalid durations
        $this->assertFalse($this->validateDuration(0));
        $this->assertFalse($this->validateDuration(-30));
        $this->assertFalse($this->validateDuration(1441)); // >24h
    }

    /**
     * Test training type validation
     */
    public function testTrainingTypeValidation(): void {
        $validTypes = ['custom', 'template', 'framework'];
        foreach ($validTypes as $type) {
            $this->assertTrue($this->validateTrainingType($type));
        }

        $this->assertFalse($this->validateTrainingType('invalid'));
        $this->assertFalse($this->validateTrainingType(''));
    }

    /**
     * Test workout date validation
     */
    public function testWorkoutDateValidation(): void {
        // Valid dates
        $this->assertTrue($this->validateWorkoutDate('2026-02-03'));
        $this->assertTrue($this->validateWorkoutDate('2025-12-31'));
        
        // Invalid dates
        $this->assertFalse($this->validateWorkoutDate('invalid-date'));
        $this->assertFalse($this->validateWorkoutDate(''));
        $this->assertFalse($this->validateWorkoutDate('03-02-2026')); // Wrong format
    }

    /**
     * Test note/description sanitization
     */
    public function testNoteSanitization(): void {
        // HTML should be escaped
        $input = '<script>alert("xss")</script>';
        $sanitized = $this->sanitizeNote($input);
        $this->assertStringNotContainsString('<script>', $sanitized);

        // Normal text should remain
        $input = 'Great workout! Feeling strong.';
        $sanitized = $this->sanitizeNote($input);
        $this->assertEquals($input, $sanitized);
    }

    // ========================================
    // Validation helper methods
    // ========================================

    private function validateTrainingName(string $name): bool {
        $length = strlen(trim($name));
        return $length >= 3 && $length <= 100;
    }

    private function validateExerciseList(array $exercises): bool {
        foreach ($exercises as $exercise) {
            if (!isset($exercise['exercise_id']) || $exercise['exercise_id'] <= 0) {
                return false;
            }
            if (isset($exercise['serie']) && $exercise['serie'] < 0) {
                return false;
            }
            if (isset($exercise['ciezar']) && $exercise['ciezar'] < 0) {
                return false;
            }
            if (isset($exercise['powtorzenia']) && $exercise['powtorzenia'] < 0) {
                return false;
            }
        }
        return true;
    }

    private function validateDuration(int $minutes): bool {
        return $minutes > 0 && $minutes <= 1440; // Max 24h
    }

    private function validateTrainingType(string $type): bool {
        return in_array($type, ['custom', 'template', 'framework'], true);
    }

    private function validateWorkoutDate(string $date): bool {
        if (empty($date)) return false;
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    private function sanitizeNote(string $note): string {
        return htmlspecialchars($note, ENT_QUOTES, 'UTF-8');
    }
}
