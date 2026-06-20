<?php

namespace App\Services;

use App\Enums\AdmissionStatus;
use App\Mail\AdmissionStatusChangedMail;
use App\Mail\AdmissionSubmittedMail;
use App\Models\Admission;
use App\Models\AdmissionComment;
use App\Models\AdmissionDocument;
use App\Models\School;
use App\Repositories\Contracts\AdmissionRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdmissionService
{
    public function __construct(
        protected AdmissionRepositoryInterface $admissions,
        protected AdmissionPortalService $portal,
        protected SchoolSettingsService $settings,
        protected StudentService $students,
        protected SchoolMailDispatchService $mailDispatch,
    ) {}

    public function submitApplication(array $data, int $schoolId, array $documents = []): Admission
    {
        $school = School::query()->findOrFail($schoolId);

        if (! $this->portal->isPortalAccessible($school)) {
            throw new \RuntimeException($this->portal->portalClosedReason($school) ?? 'Admission is currently closed.');
        }

        if (! empty($data['class_id'])) {
            $check = $this->portal->canApplyToClass($school, (int) $data['class_id']);
            if (! $check['allowed']) {
                throw new \RuntimeException($check['message']);
            }
        }

        return DB::transaction(function () use ($data, $school, $schoolId, $documents) {
            $data['school_id'] = $schoolId;
            $data['application_number'] = $this->generateApplicationNumber($schoolId);
            $data['status'] = AdmissionStatus::Submitted;
            $data['workflow_step'] = AdmissionStatus::Submitted->value;
            $data['submitted_at'] = now();

            $admission = $this->admissions->create($data);

            foreach ($documents as $doc) {
                if (! empty($doc['file']) && $doc['file'] instanceof UploadedFile) {
                    $this->uploadDocument($admission, $doc['file'], $doc['title'] ?? 'Document', $doc['type'] ?? 'other');
                }
            }

            activity()->performedOn($admission)->log('Admission application submitted');

            try {
                $this->mailDispatch->send(
                    $school,
                    $admission->email,
                    new AdmissionSubmittedMail($admission->load('schoolClass'), $school),
                );
            } catch (\Illuminate\Validation\ValidationException) {
                // Quota exceeded — do not fail submission.
            } catch (\Throwable) {
                // Log but do not fail submission
            }

            return $admission->fresh(['schoolClass', 'documents']);
        });
    }

    public function updateStatus(
        Admission $admission,
        AdmissionStatus $status,
        int $reviewerId,
        ?int $sectionId = null,
        ?string $comment = null,
        ?string $rejectionReason = null,
        bool $notifyApplicant = true,
    ): Admission {
        return DB::transaction(function () use ($admission, $status, $reviewerId, $sectionId, $comment, $rejectionReason, $notifyApplicant) {
            $from = $admission->status;

            if ($status === AdmissionStatus::Approved && ! $admission->student_id) {
                if (! $admission->admission_number) {
                    $admission->update(['admission_number' => $this->generateAdmissionNumber($admission->school_id)]);
                }
                $this->students->enrollFromAdmission($admission->fresh(), $reviewerId, $sectionId);
                $admission = $admission->fresh(['schoolClass', 'student']);
            } else {
                $payload = [
                    'status' => $status,
                    'workflow_step' => $status->value,
                    'reviewed_by' => $reviewerId,
                    'reviewed_at' => now(),
                ];

                if ($status === AdmissionStatus::Rejected) {
                    $payload['rejection_reason'] = $rejectionReason;
                }

                $admission->update($payload);
            }

            if ($comment) {
                $this->addComment($admission, $reviewerId, $comment, true, $from->value, $status->value);
            }

            activity()
                ->performedOn($admission)
                ->withProperties(['status' => $status->value])
                ->log("Admission {$status->label()}");

            $admission = $admission->fresh(['schoolClass', 'student']);

            if ($notifyApplicant && $admission->email) {
                try {
                    $school = School::find($admission->school_id);
                    if ($school) {
                        $this->mailDispatch->send(
                            $school,
                            $admission->email,
                            new AdmissionStatusChangedMail($admission, $school, $status),
                        );
                    }
                } catch (\Illuminate\Validation\ValidationException) {
                } catch (\Throwable) {
                }
            }

            return $admission;
        });
    }

    public function addComment(
        Admission $admission,
        ?int $userId,
        string $body,
        bool $isInternal = true,
        ?string $workflowFrom = null,
        ?string $workflowTo = null,
    ): AdmissionComment {
        return AdmissionComment::withoutGlobalScopes()->create([
            'school_id' => $admission->school_id,
            'admission_id' => $admission->id,
            'user_id' => $userId,
            'body' => $body,
            'is_internal' => $isInternal,
            'workflow_from' => $workflowFrom,
            'workflow_to' => $workflowTo,
        ]);
    }

    public function uploadDocument(Admission $admission, UploadedFile $file, string $title, string $type = 'other'): AdmissionDocument
    {
        $path = $file->store("schools/{$admission->school_id}/admissions/{$admission->id}", 'public');

        return AdmissionDocument::withoutGlobalScopes()->create([
            'school_id' => $admission->school_id,
            'admission_id' => $admission->id,
            'title' => $title,
            'type' => $type,
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }

    public function recordExamScore(Admission $admission, float $score, ?int $reviewerId = null): Admission
    {
        $admission->update(['entrance_exam_score' => $score]);

        if ($reviewerId) {
            $this->addComment($admission, $reviewerId, "Entrance exam score recorded: {$score}", true);
        }

        return $admission->fresh();
    }

    public function markOfferLetterSent(Admission $admission): Admission
    {
        $admission->update(['offer_letter_sent_at' => now()]);

        return $admission->fresh();
    }

    public function findForTracking(string $applicationNumber, string $email, int $schoolId): ?Admission
    {
        return Admission::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('application_number', $applicationNumber)
            ->where('email', $email)
            ->with(['schoolClass', 'documents'])
            ->first();
    }

    public function generateApplicationNumber(int $schoolId): string
    {
        $year = now()->format('Y');
        $prefix = "APP-{$schoolId}-{$year}-";

        $last = Admission::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('application_number', 'like', $prefix.'%')
            ->orderByDesc('application_number')
            ->value('application_number');

        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function generateAdmissionNumber(int $schoolId): string
    {
        $year = now()->format('Y');
        $prefix = "ADM-{$schoolId}-{$year}-";

        $last = Admission::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('admission_number', 'like', $prefix.'%')
            ->orderByDesc('admission_number')
            ->value('admission_number');

        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
