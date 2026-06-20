<?php

namespace App\Portal\Services;

use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalQuestion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

class PortalQuestionImportService
{
    /**
     * Column order shared by import and export so files round-trip cleanly.
     *
     * @var list<string>
     */
    public const COLUMNS = [
        'question', 'option_a', 'option_b', 'option_c', 'option_d',
        'correct_answer', 'explanation', 'difficulty', 'marks', 'question_type', 'image',
    ];

    public function __construct(protected PortalCbtExamService $exams) {}

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importFromJson(UploadedFile $file, int $subjectId, ?int $packId = null): array
    {
        $content = file_get_contents($file->getRealPath());
        $rows = json_decode($content, true);

        if (! is_array($rows)) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['Invalid JSON file. Expected an array of questions.']];
        }

        return $this->importRows($rows, $subjectId, $packId);
    }

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importFromXlsx(UploadedFile $file, int $subjectId, ?int $packId = null): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        if ($rows === []) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['Empty spreadsheet.']];
        }

        $header = array_map(fn ($v) => strtolower(trim((string) $v)), array_shift($rows));
        $mapped = [];

        foreach ($rows as $row) {
            $item = [];
            foreach ($header as $col => $key) {
                $item[$key] = trim((string) ($row[$col] ?? ''));
            }
            $mapped[] = $item;
        }

        return $this->importRows($mapped, $subjectId, $packId);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importRows(array $rows, int $subjectId, ?int $packId = null): array
    {
        abort_unless(PortalExamSubject::query()->whereKey($subjectId)->exists(), 422);

        $imported = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 1;
            $body = trim((string) ($row['question'] ?? $row['body'] ?? $row['stem'] ?? ''));

            if ($body === '') {
                $skipped++;
                continue;
            }

            $options = [
                ['label' => 'A', 'body' => trim((string) ($row['option_a'] ?? $row['a'] ?? ''))],
                ['label' => 'B', 'body' => trim((string) ($row['option_b'] ?? $row['b'] ?? ''))],
                ['label' => 'C', 'body' => trim((string) ($row['option_c'] ?? $row['c'] ?? ''))],
                ['label' => 'D', 'body' => trim((string) ($row['option_d'] ?? $row['d'] ?? ''))],
            ];

            $correct = strtoupper(trim((string) ($row['correct_answer'] ?? $row['correct'] ?? 'A')));
            if (! in_array($correct, ['A', 'B', 'C', 'D'], true)) {
                $errors[] = "Row {$line}: invalid correct answer.";
                $skipped++;
                continue;
            }

            if (collect($options)->contains(fn ($o) => $o['body'] === '')) {
                $errors[] = "Row {$line}: all four options are required.";
                $skipped++;
                continue;
            }

            $imagePath = null;
            if (! empty($row['image']) && is_string($row['image']) && Storage::disk('public')->exists($row['image'])) {
                $imagePath = $row['image'];
            }

            $this->exams->saveQuestion([
                'subject_id' => $subjectId,
                'pack_id' => $packId,
                'body' => $body,
                'explanation' => $row['explanation'] ?? null,
                'question_type' => $row['question_type'] ?? $row['type'] ?? 'text',
                'difficulty' => $row['difficulty'] ?? 'medium',
                'marks' => (int) ($row['marks'] ?? 1),
                'image_path' => $imagePath,
                'options' => $options,
                'correct_label' => $correct,
            ]);

            $imported++;
        }

        return compact('imported', 'skipped', 'errors');
    }

    /**
     * Normalize questions into flat rows keyed by the shared column names.
     *
     * @param  iterable<int, PortalQuestion>  $questions
     * @return list<array<string, mixed>>
     */
    public function rowsFromQuestions(iterable $questions): array
    {
        $rows = [];

        foreach ($questions as $question) {
            $options = $question->options->keyBy('label');

            $rows[] = [
                'question' => (string) $question->body,
                'option_a' => (string) ($options->get('A')?->body ?? ''),
                'option_b' => (string) ($options->get('B')?->body ?? ''),
                'option_c' => (string) ($options->get('C')?->body ?? ''),
                'option_d' => (string) ($options->get('D')?->body ?? ''),
                'correct_answer' => (string) ($question->options->firstWhere('is_correct', true)?->label ?? ''),
                'explanation' => (string) ($question->explanation ?? ''),
                'difficulty' => $question->difficulty->value,
                'marks' => (int) $question->marks,
                'question_type' => $question->question_type->value,
                'image' => (string) ($question->image_path ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @param  iterable<int, PortalQuestion>  $questions
     */
    public function exportToJson(iterable $questions): string
    {
        return (string) json_encode(
            $this->rowsFromQuestions($questions),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    /**
     * Build an .xlsx file on disk and return its temporary path.
     *
     * @param  iterable<int, PortalQuestion>  $questions
     */
    public function exportToXlsx(iterable $questions): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach (self::COLUMNS as $i => $header) {
            $sheet->setCellValue([$i + 1, 1], $header);
        }

        $rowNumber = 2;
        foreach ($this->rowsFromQuestions($questions) as $row) {
            foreach (self::COLUMNS as $i => $header) {
                $sheet->setCellValue([$i + 1, $rowNumber], $row[$header]);
            }
            $rowNumber++;
        }

        $path = tempnam(sys_get_temp_dir(), 'pq_export_').'.xlsx';
        (new XlsxWriter($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }
}
