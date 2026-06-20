<?php

namespace App\Services;

use App\Enums\GradingSystem;

class GradingCalculator
{
    public function __construct(
        protected SchoolConfigurationService $configuration,
    ) {}

    public function gradingConfig(\App\Models\School $school): array
    {
        $config = $this->configuration->getCachedConfiguration($school);

        return $config['grading'] ?? $this->configuration->defaultGrading();
    }

    public function computeSubjectTotal(?float $ca, ?float $exam, int $caMax, int $examMax): ?float
    {
        if ($ca === null && $exam === null) {
            return null;
        }

        return round((float) ($ca ?? 0) + (float) ($exam ?? 0), 2);
    }

    public function percentage(?float $total, int $caMax, int $examMax): ?float
    {
        if ($total === null) {
            return null;
        }

        $max = $caMax + $examMax;

        return $max > 0 ? round(($total / $max) * 100, 2) : null;
    }

    public function letterGrade(float $percentage, array $grading): string
    {
        $scale = $grading['grade_scale'] ?? ['A' => 90, 'B' => 80, 'C' => 70, 'D' => 60, 'F' => 0];
        arsort($scale);

        foreach ($scale as $letter => $min) {
            if ($percentage >= (float) $min) {
                return (string) $letter;
            }
        }

        return 'F';
    }

    public function gradePoint(string $letter, array $grading): float
    {
        $system = $grading['system'] ?? GradingSystem::Percentage->value;

        if ($system === GradingSystem::Gpa->value) {
            return match (strtoupper($letter)) {
                'A' => 4.0, 'B' => 3.0, 'C' => 2.0, 'D' => 1.0,
                default => 0.0,
            };
        }

        return round($this->letterToNumeric($letter) / 25, 2);
    }

    protected function letterToNumeric(string $letter): float
    {
        return match (strtoupper($letter)) {
            'A' => 100, 'B' => 80, 'C' => 70, 'D' => 60,
            default => 40,
        };
    }

    public function overallGrade(float $average, array $grading): string
    {
        return $this->letterGrade($average, $grading);
    }

    public function computeGpa(array $gradePoints): ?float
    {
        if (empty($gradePoints)) {
            return null;
        }

        return round(array_sum($gradePoints) / count($gradePoints), 2);
    }
}
