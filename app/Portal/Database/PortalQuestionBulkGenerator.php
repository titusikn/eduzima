<?php

namespace App\Portal\Database;

use App\Portal\Enums\PortalQuestionDifficulty;
use App\Portal\Enums\PortalQuestionType;
use Illuminate\Support\Str;

class PortalQuestionBulkGenerator
{
    /**
     * @return array{question: array<string, mixed>, options: list<array<string, mixed>>}
     */
    public static function make(int $packId, int $subjectId, int $sortOrder): array
    {
        $a = fake()->numberBetween(2, 99);
        $b = fake()->numberBetween(2, 99);
        $correctIndex = fake()->numberBetween(0, 3);
        $labels = ['A', 'B', 'C', 'D'];

        $templates = [
            ['body' => "What is {$a} + {$b}?", 'options' => [$a + $b, $a + $b + 1, $a + $b - 1, $a * $b]],
            ['body' => "What is {$a} × {$b}?", 'options' => [$a * $b, $a + $b, $a - $b, (int) ($a / max(1, $b))]],
            ['body' => "Solve for x: 2x + {$a} = ".($a + $b * 2), 'options' => [$b, $a, $b + 1, $b - 1]],
            ['body' => 'Which fraction is equivalent to '.$a.'/'.$b.'?', 'options' => [round($a / max(1, $b), 2), round($b / max(1, $a), 2), $a + $b, abs($a - $b)]],
            ['body' => 'The square root of '.($a * $a).' is:', 'options' => [$a, $a + 1, $a - 1, $a * 2]],
            ['body' => fake()->sentence(8).'?', 'options' => [
                fake()->word(), fake()->word(), fake()->word(), fake()->word(),
            ]],
        ];

        $picked = fake()->randomElement($templates);
        $values = $picked['options'];
        shuffle($values);
        $correctValue = $picked['options'][$correctIndex] ?? $values[0];
        $valueIndex = array_search($correctValue, $values, true);
        if ($valueIndex === false) {
            $values[0] = $correctValue;
            $valueIndex = 0;
        }

        $now = now();

        $question = [
            'uuid' => (string) Str::uuid(),
            'pack_id' => $packId,
            'subject_id' => $subjectId,
            'sort_order' => $sortOrder,
            'question_type' => fake()->randomElement(PortalQuestionType::cases())->value,
            'difficulty' => fake()->randomElement(PortalQuestionDifficulty::cases())->value,
            'body' => $picked['body'],
            'explanation' => fake()->optional(0.8)->sentence(10),
            'image_path' => null,
            'marks' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $options = [];
        foreach ($labels as $i => $label) {
            $options[] = [
                'label' => $label,
                'body' => (string) $values[$i],
                'is_correct' => $i === $valueIndex,
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return ['question' => $question, 'options' => $options];
    }
}
