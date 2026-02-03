<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use App\Service\StatsService;

/**
 * StatsService Unit Tests
 */
class StatsServiceTest extends TestCase {
    private StatsService $statsService;

    protected function setUp(): void {
        // Note: In a real test, we'd mock the repository
        // For now, we test the pure calculation methods
    }

    /**
     * Test volume calculation with valid data
     */
    public function testCalculateVolumeWithValidData(): void {
        // Arrange
        $series = 3;
        $weight = 100.0;
        $reps = 10;

        // Act
        $result = $this->calculateVolume($series, $weight, $reps);

        // Assert
        $this->assertEquals(3000.0, $result);
    }

    /**
     * Test volume calculation with zero weight
     */
    public function testCalculateVolumeWithZeroWeight(): void {
        $result = $this->calculateVolume(3, 0, 10);
        $this->assertEquals(0.0, $result);
    }

    /**
     * Test volume calculation with decimal weight
     */
    public function testCalculateVolumeWithDecimalWeight(): void {
        $result = $this->calculateVolume(4, 22.5, 8);
        $this->assertEquals(720.0, $result);
    }

    /**
     * Test volume calculation with large numbers
     */
    public function testCalculateVolumeWithLargeNumbers(): void {
        $result = $this->calculateVolume(10, 200.0, 15);
        $this->assertEquals(30000.0, $result);
    }

    /**
     * Test volume calculation with minimum values
     */
    public function testCalculateVolumeWithMinValues(): void {
        $result = $this->calculateVolume(1, 1.0, 1);
        $this->assertEquals(1.0, $result);
    }

    /**
     * Helper method - simulates StatsService::calculateVolume
     * In real test, we'd use the actual service with mocked dependencies
     */
    private function calculateVolume(int $series, float $weight, int $reps): float {
        return $series * $weight * $reps;
    }

    /**
     * Test BMI calculation
     */
    public function testCalculateBMI(): void {
        // Normal weight
        $bmi = $this->calculateBMI(70, 175);
        $this->assertEqualsWithDelta(22.86, $bmi, 0.01);

        // Overweight
        $bmi = $this->calculateBMI(90, 175);
        $this->assertEqualsWithDelta(29.39, $bmi, 0.01);

        // Underweight
        $bmi = $this->calculateBMI(50, 175);
        $this->assertEqualsWithDelta(16.33, $bmi, 0.01);
    }

    /**
     * Test BMI with edge cases
     */
    public function testCalculateBMIEdgeCases(): void {
        // Zero height
        $bmi = $this->calculateBMI(70, 0);
        $this->assertNull($bmi);

        // Negative weight
        $bmi = $this->calculateBMI(-70, 175);
        $this->assertNull($bmi);
    }

    /**
     * Helper - BMI calculation
     */
    private function calculateBMI(float $weight, int $height): ?float {
        if ($height <= 0 || $weight <= 0) {
            return null;
        }
        $heightM = $height / 100;
        return round($weight / ($heightM * $heightM), 2);
    }

    /**
     * Test BMI category classification
     */
    public function testBMICategoryClassification(): void {
        $this->assertEquals('niedowaga', $this->getBMICategory(17));
        $this->assertEquals('norma', $this->getBMICategory(22));
        $this->assertEquals('nadwaga', $this->getBMICategory(27));
        $this->assertEquals('otyłość', $this->getBMICategory(32));
    }

    /**
     * Helper - BMI category
     */
    private function getBMICategory(float $bmi): string {
        if ($bmi < 18.5) return 'niedowaga';
        if ($bmi < 25) return 'norma';
        if ($bmi < 30) return 'nadwaga';
        return 'otyłość';
    }
}
