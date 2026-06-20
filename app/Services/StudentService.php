<?php

namespace App\Services;

use App\Enums\AdmissionStatus;
use App\Enums\RoleName;
use App\Enums\StudentStatus;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\ParentModel;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentEmergencyContact;
use App\Models\StudentPromotion;
use App\Models\User;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentService
{
    public function __construct(
        protected StudentRepositoryInterface $students,
        protected AcademicService $academic,
    ) {}

    public function generateAdmissionNumber(School $school): string
    {
        $year = now()->format('Y');
        $prefix = "STU-{$school->id}-{$year}-";

        $last = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('admission_number', 'like', $prefix.'%')
            ->orderByDesc('admission_number')
            ->value('admission_number');

        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $matches)) {
            $seq = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function create(array $data, School $school, ?UploadedFile $passport = null): Student
    {
        app(PlanLimitService::class)->assertCanAdd($school, 'students');

        return DB::transaction(function () use ($data, $school, $passport) {
            $accountPassword = $data['account_password'] ?? null;
            unset($data['account_password']);

            if ($passport) {
                $data['passport_photo'] = $passport->store("schools/{$school->id}/students/passports", 'public');
            }

            $data['school_id'] = $school->id;
            $data['admission_number'] = $data['admission_number'] ?? $this->generateAdmissionNumber($school);
            $data['status'] = $data['status'] ?? StudentStatus::Active;
            $data['registration_source'] = $data['registration_source'] ?? 'admin';
            $data['admission_date'] = $data['admission_date'] ?? now();

            $student = $this->students->create($data);
            $this->syncStudentUserAccount($student, array_merge($data, ['account_password' => $accountPassword]));

            if (! empty($data['emergency_contacts'])) {
                $this->syncEmergencyContacts($student, $data['emergency_contacts']);
            }

            activity()->performedOn($student)->log('Student created');

            return $student->fresh(['section.schoolClass', 'emergencyContacts']);
        });
    }

    public function update(Student $student, array $data, ?UploadedFile $passport = null): Student
    {
        return DB::transaction(function () use ($student, $data, $passport) {
            $accountPassword = $data['account_password'] ?? null;
            unset($data['account_password']);

            if ($passport) {
                if ($student->passport_photo) {
                    Storage::disk('public')->delete($student->passport_photo);
                }
                $data['passport_photo'] = $passport->store("schools/{$student->school_id}/students/passports", 'public');
            }

            $student = $this->students->update($student, $data);
            $this->syncStudentUserAccount($student, array_merge($data, ['account_password' => $accountPassword]));

            if (array_key_exists('emergency_contacts', $data)) {
                $this->syncEmergencyContacts($student, $data['emergency_contacts'] ?? []);
            }

            activity()->performedOn($student)->log('Student profile updated');

            return $student->fresh(['section.schoolClass', 'emergencyContacts', 'documents', 'parent.user']);
        });
    }

    public function approveRegistration(Student $student): Student
    {
        return DB::transaction(function () use ($student) {
            $school = School::findOrFail($student->school_id);

            if (! $student->admission_number) {
                $student->admission_number = $this->generateAdmissionNumber($school);
            }

            $student->update([
                'status' => StudentStatus::Active,
                'admission_date' => $student->admission_date ?? now(),
            ]);

            activity()->performedOn($student)->log('Student registration approved');

            return $student->fresh();
        });
    }

    public function rejectRegistration(Student $student, ?string $reason = null): void
    {
        DB::transaction(function () use ($student, $reason) {
            activity()
                ->performedOn($student)
                ->withProperties(['reason' => $reason])
                ->log('Student registration rejected');

            $student->delete();
        });
    }

    public function enrollFromAdmission(Admission $admission, int $reviewerId, ?int $sectionId = null): Student
    {
        return DB::transaction(function () use ($admission, $reviewerId, $sectionId) {
            $school = School::findOrFail($admission->school_id);
            $admission->load('documents');

            if (! $sectionId && $admission->class_id) {
                $sectionId = Section::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('class_id', $admission->class_id)
                    ->value('id');
            }

            $student = $this->students->create([
                'school_id' => $school->id,
                'admission_id' => $admission->id,
                'section_id' => $sectionId,
                'admission_number' => $this->generateAdmissionNumber($school),
                'first_name' => $admission->first_name,
                'other_name' => $admission->other_name,
                'last_name' => $admission->last_name,
                'email' => $admission->email,
                'phone' => $admission->phone,
                'date_of_birth' => $admission->date_of_birth,
                'gender' => $admission->gender,
                'address' => $admission->address,
                'previous_school' => $admission->previous_school,
                'status' => StudentStatus::Active,
                'registration_source' => 'admission',
                'admission_date' => now(),
            ]);

            $this->importDocumentsFromAdmission($admission, $student, $reviewerId);

            $admission->update([
                'status' => AdmissionStatus::Approved,
                'workflow_step' => AdmissionStatus::Approved->value,
                'admission_number' => $admission->admission_number ?? $student->admission_number,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'student_id' => $student->id,
            ]);

            activity()->performedOn($student)->log('Student enrolled from admission');

            return $student->fresh(['section.schoolClass', 'documents']);
        });
    }

    public function importDocumentsFromAdmission(Admission $admission, Student $student, ?int $uploadedBy = null): void
    {
        $documents = $admission->relationLoaded('documents')
            ? $admission->documents
            : AdmissionDocument::withoutGlobalScopes()->where('admission_id', $admission->id)->get();

        $disk = Storage::disk('public');

        foreach ($documents as $doc) {
            if (! $doc->file_path || ! $disk->exists($doc->file_path)) {
                continue;
            }

            if ($doc->type === 'passport_photo') {
                if ($student->passport_photo && $disk->exists($student->passport_photo)) {
                    continue;
                }

                $extension = $this->fileExtensionFromPath($doc->file_path, $doc->mime_type);
                $dest = "schools/{$student->school_id}/students/passports/".Str::uuid().".{$extension}";
                $disk->copy($doc->file_path, $dest);
                $student->update(['passport_photo' => $dest]);

                continue;
            }

            if (in_array($doc->type, ['birth_certificate', 'report_card'], true)) {
                $exists = StudentDocument::withoutGlobalScopes()
                    ->where('student_id', $student->id)
                    ->where('type', $doc->type)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $extension = $this->fileExtensionFromPath($doc->file_path, $doc->mime_type);
                $dest = "schools/{$student->school_id}/students/{$student->id}/documents/{$doc->type}-".Str::uuid().".{$extension}";
                $disk->copy($doc->file_path, $dest);

                StudentDocument::withoutGlobalScopes()->create([
                    'school_id' => $student->school_id,
                    'student_id' => $student->id,
                    'title' => $doc->title,
                    'type' => $doc->type,
                    'file_path' => $dest,
                    'mime_type' => $doc->mime_type,
                    'file_size' => $doc->file_size,
                    'uploaded_by' => $uploadedBy,
                ]);
            }
        }
    }

    protected function fileExtensionFromPath(string $path, ?string $mimeType = null): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension !== '') {
            return $extension;
        }

        return match (true) {
            str_contains((string) $mimeType, 'png') => 'png',
            str_contains((string) $mimeType, 'webp') => 'webp',
            str_contains((string) $mimeType, 'pdf') => 'pdf',
            default => 'jpg',
        };
    }

    public function suspend(Student $student, ?string $reason = null): Student
    {
        return DB::transaction(function () use ($student, $reason) {
            $student->update([
                'status' => StudentStatus::Suspended,
                'suspended_at' => now(),
            ]);

            if ($student->user_id) {
                User::where('id', $student->user_id)->update(['status' => 'suspended']);
            }

            activity()->performedOn($student)->withProperties(['reason' => $reason])->log('Student suspended');

            return $student->fresh();
        });
    }

    public function reactivate(Student $student): Student
    {
        return DB::transaction(function () use ($student) {
            $student->update([
                'status' => StudentStatus::Active,
                'suspended_at' => null,
            ]);

            if ($student->user_id) {
                User::where('id', $student->user_id)->update(['status' => 'active']);
            }

            activity()->performedOn($student)->log('Student reactivated');

            return $student->fresh();
        });
    }

    public function graduate(Student $student): Student
    {
        return DB::transaction(function () use ($student) {
            $student->update([
                'status' => StudentStatus::Graduated,
                'graduated_at' => now(),
            ]);

            activity()->performedOn($student)->log('Student graduated');

            return $student->fresh();
        });
    }

    public function restoreFromGraduation(Student $student): Student
    {
        return DB::transaction(function () use ($student) {
            $student->update([
                'status' => StudentStatus::Active,
                'graduated_at' => null,
            ]);

            if ($student->user_id) {
                User::where('id', $student->user_id)->update(['status' => 'active']);
            }

            activity()->performedOn($student)->log('Student restored from graduation');

            return $student->fresh(['section.schoolClass', 'parent.user']);
        });
    }

    public function archive(Student $student): Student
    {
        return DB::transaction(function () use ($student) {
            $student->update([
                'status' => StudentStatus::Archived,
                'archived_at' => now(),
            ]);

            activity()->performedOn($student)->log('Student archived');

            $student->delete();

            return $student;
        });
    }

    public function permanentlyDelete(Student $student): void
    {
        DB::transaction(function () use ($student) {
            $student->load('documents');

            foreach ($student->documents as $document) {
                $this->deleteDocument($document);
            }

            $student->emergencyContacts()->delete();
            $student->promotions()->delete();

            if ($student->user_id) {
                User::withoutGlobalScopes()->where('id', $student->user_id)->forceDelete();
            }

            activity()->performedOn($student)->log('Student permanently deleted');

            $student->forceDelete();
        });
    }

    public function restoreFromArchive(Student $student): Student
    {
        return DB::transaction(function () use ($student) {
            if ($student->trashed()) {
                $student->restore();
            }

            $student->update([
                'status' => StudentStatus::Active,
                'archived_at' => null,
            ]);

            if ($student->user_id) {
                User::where('id', $student->user_id)->update(['status' => 'active']);
            }

            activity()->performedOn($student)->log('Student restored from archive');

            return $student->fresh(['section.schoolClass', 'parent.user']);
        });
    }

    public function transfer(Student $student, ?int $sectionId, ?int $toSchoolId = null, ?string $notes = null): Student
    {
        return DB::transaction(function () use ($student, $sectionId, $toSchoolId, $notes) {
            $fromSectionId = $student->section_id;

            if ($toSchoolId && $toSchoolId !== $student->school_id) {
                $student->update([
                    'status' => StudentStatus::Transferred,
                    'transferred_to_school_id' => $toSchoolId,
                    'transfer_notes' => $notes,
                    'section_id' => null,
                ]);
            } else {
                $student->update([
                    'section_id' => $sectionId,
                    'transfer_notes' => $notes,
                ]);
            }

            StudentPromotion::withoutGlobalScopes()->create([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'from_section_id' => $fromSectionId,
                'to_section_id' => $sectionId,
                'promotion_type' => 'transfer',
                'notes' => $notes,
                'promoted_by' => auth()->id(),
                'effective_date' => now(),
            ]);

            activity()->performedOn($student)->log('Student transferred');

            return $student->fresh(['section.schoolClass']);
        });
    }

    public function promote(Student $student, int $toSectionId, ?int $academicYearId = null, ?string $notes = null, string $promotionType = 'promotion'): Student
    {
        return DB::transaction(function () use ($student, $toSectionId, $academicYearId, $notes, $promotionType) {
            $fromSectionId = $student->section_id;

            $student->update(['section_id' => $toSectionId]);

            StudentPromotion::withoutGlobalScopes()->create([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'from_section_id' => $fromSectionId,
                'to_section_id' => $toSectionId,
                'academic_year_id' => $academicYearId,
                'promotion_type' => $promotionType,
                'notes' => $notes,
                'promoted_by' => auth()->id(),
                'effective_date' => now(),
            ]);

            activity()->performedOn($student)->log(match ($promotionType) {
                'demotion' => 'Student demoted',
                default => 'Student promoted',
            });

            return $student->fresh(['section.schoolClass', 'promotions']);
        });
    }

    public function promoteToNextClass(Student $student, ?string $notes = null): Student
    {
        $targetSection = $this->academic->resolveAdjacentClassSection($student, 1);

        if (! $targetSection) {
            throw ValidationException::withMessages([
                'section' => ['This student cannot be promoted further — already in the highest class or has no class assigned.'],
            ]);
        }

        if ($targetSection->id === $student->section_id) {
            throw ValidationException::withMessages([
                'section' => ['Student is already in the target class.'],
            ]);
        }

        $targetSection->loadMissing('schoolClass');
        $label = $targetSection->schoolClass
            ? "{$targetSection->schoolClass->name} — {$targetSection->name}"
            : $targetSection->name;

        return $this->promote(
            $student,
            $targetSection->id,
            notes: $notes ?? "Promoted to {$label}",
            promotionType: 'promotion',
        );
    }

    public function demoteToPreviousClass(Student $student, ?string $notes = null): Student
    {
        $targetSection = $this->academic->resolveAdjacentClassSection($student, -1);

        if (! $targetSection) {
            throw ValidationException::withMessages([
                'section' => ['This student cannot be demoted further — already in the lowest class or has no class assigned.'],
            ]);
        }

        if ($targetSection->id === $student->section_id) {
            throw ValidationException::withMessages([
                'section' => ['Student is already in the target class.'],
            ]);
        }

        $targetSection->loadMissing('schoolClass');
        $label = $targetSection->schoolClass
            ? "{$targetSection->schoolClass->name} — {$targetSection->name}"
            : $targetSection->name;

        return $this->promote(
            $student,
            $targetSection->id,
            notes: $notes ?? "Demoted to {$label}",
            promotionType: 'demotion',
        );
    }

    public function linkParent(Student $student, int $parentUserId, string $relation = 'guardian', ?string $occupation = null): Student
    {
        return DB::transaction(function () use ($student, $parentUserId, $relation, $occupation) {
            $user = User::withoutGlobalScopes()->find($parentUserId);

            if (! $user) {
                throw ValidationException::withMessages([
                    'parent_user_id' => ['The selected parent account could not be found.'],
                ]);
            }

            app(UserEmailService::class)->assertBelongsToSchool($user, $student->school_id, 'parent_user_id');

            $existingParent = ParentModel::withoutGlobalScopes()
                ->where('user_id', $parentUserId)
                ->first();

            if ($existingParent && (int) $existingParent->school_id !== (int) $student->school_id) {
                throw ValidationException::withMessages([
                    'parent_user_id' => ['This parent account belongs to another school.'],
                ]);
            }

            $parent = ParentModel::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $student->school_id, 'user_id' => $parentUserId],
                ['relation' => $relation, 'occupation' => $occupation]
            );

            $parent->update([
                'relation' => $relation,
                'occupation' => $occupation ?? $parent->occupation,
            ]);

            $student->update(['parent_id' => $parent->id]);

            activity()->performedOn($student)->log('Parent linked to student');

            return $student->fresh(['parent.user']);
        });
    }

    public function unlinkParent(Student $student): Student
    {
        $student->update(['parent_id' => null]);

        return $student->fresh();
    }

    public function uploadDocument(Student $student, UploadedFile $file, string $title, string $type = 'other'): StudentDocument
    {
        $path = $file->store("schools/{$student->school_id}/students/{$student->id}/documents", 'public');

        return StudentDocument::withoutGlobalScopes()->create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'title' => $title,
            'type' => $type,
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
    }

    public function deleteDocument(StudentDocument $document): void
    {
        Storage::disk('public')->delete($document->file_path);
        $document->delete();
    }

    public function syncEmergencyContacts(Student $student, array $contacts): void
    {
        $student->emergencyContacts()->delete();

        foreach ($contacts as $contact) {
            if (empty($contact['name']) || empty($contact['phone'])) {
                continue;
            }

            StudentEmergencyContact::withoutGlobalScopes()->create([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'name' => $contact['name'],
                'relationship' => $contact['relationship'] ?? null,
                'phone' => $contact['phone'],
                'email' => $contact['email'] ?? null,
                'address' => $contact['address'] ?? null,
                'is_primary' => (bool) ($contact['is_primary'] ?? false),
            ]);
        }
    }

    public function importFromCsv(School $school, string $csvPath): array
    {
        $handle = fopen($csvPath, 'r');
        $header = fgetcsv($handle);
        $imported = 0;
        $errors = [];

        if (! $header) {
            fclose($handle);

            return ['imported' => 0, 'errors' => ['Empty CSV file']];
        }

        $header = array_map(fn ($h) => strtolower(trim(str_replace(' ', '_', $h))), $header);
        $rowNum = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            $data = array_combine($header, array_pad($row, count($header), null));

            try {
                $sectionId = null;
                if (! empty($data['section'])) {
                    $sectionId = Section::withoutGlobalScopes()
                        ->where('school_id', $school->id)
                        ->where('name', $data['section'])
                        ->value('id');
                }

                $this->create([
                    'first_name' => $data['first_name'] ?? '',
                    'other_name' => $data['other_name'] ?? null,
                    'last_name' => $data['last_name'] ?? '',
                    'email' => $data['email'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'gender' => $data['gender'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'address' => $data['address'] ?? null,
                    'blood_group' => $data['blood_group'] ?? null,
                    'section_id' => $sectionId,
                    'roll_number' => $data['roll_number'] ?? null,
                    'registration_source' => 'import',
                ], $school);

                $imported++;
            } catch (\Throwable $e) {
                $errors[] = "Row {$rowNum}: {$e->getMessage()}";
            }
        }

        fclose($handle);

        return ['imported' => $imported, 'errors' => $errors];
    }

    public function exportToCsv(School $school): string
    {
        $students = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->with('section.schoolClass')
            ->orderBy('admission_number')
            ->get();

        $path = storage_path('app/temp/students-export-'.$school->id.'-'.time().'.csv');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $handle = fopen($path, 'w');
        fputcsv($handle, [
            'admission_number', 'roll_number', 'first_name', 'other_name', 'last_name', 'email', 'phone',
            'gender', 'date_of_birth', 'class', 'section', 'status', 'blood_group', 'address',
        ]);

        foreach ($students as $student) {
            fputcsv($handle, [
                $student->admission_number,
                $student->roll_number,
                $student->first_name,
                $student->other_name,
                $student->last_name,
                $student->email,
                $student->phone,
                $student->gender,
                $student->date_of_birth?->format('Y-m-d'),
                $student->schoolClass()?->name,
                $student->section?->name,
                $student->status->value,
                $student->blood_group,
                $student->address,
            ]);
        }

        fclose($handle);

        return $path;
    }

    protected function syncStudentUserAccount(Student $student, array $data): void
    {
        $userEmail = app(UserEmailService::class);
        $email = $userEmail->normalize((string) ($data['email'] ?? ''));
        if ($email === '') {
            return;
        }

        $passwordSource = trim((string) ($data['account_password'] ?? ''));
        if ($passwordSource === '') {
            $passwordSource = $email;
        }

        $user = $student->user_id
            ? User::withoutGlobalScopes()->find($student->user_id)
            : $userEmail->findForSchool($email, $student->school_id);

        if ($user) {
            $userEmail->assertBelongsToSchool($user, $student->school_id);
            $userEmail->assertAvailable($email, $user->id);

            $updates = [
                'school_id' => $student->school_id,
                'name' => $student->fullName(),
                'email' => $email,
                'status' => 'active',
            ];

            if (array_key_exists('account_password', $data) && trim((string) ($data['account_password'] ?? '')) !== '') {
                $updates['password'] = Hash::make($data['account_password']);
            }

            $user->update($updates);
            if (! $user->hasRole(RoleName::Student->value)) {
                $user->assignRole(RoleName::Student->value);
            }
        } else {
            $userEmail->assertAvailable($email);

            $user = User::withoutGlobalScopes()->create([
                'school_id' => $student->school_id,
                'name' => $student->fullName(),
                'email' => $email,
                'password' => Hash::make($passwordSource),
                'status' => 'active',
            ]);
            $user->assignRole(RoleName::Student->value);
        }

        if ($student->user_id !== $user->id) {
            $student->update(['user_id' => $user->id, 'email' => $email]);
        }
    }
}
