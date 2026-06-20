<?php

namespace App\Models;

use App\Enums\StudentStatus;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Student extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = [
        'school_id', 'user_id', 'section_id', 'parent_id', 'admission_id', 'admission_number', 'roll_number',
        'first_name', 'other_name', 'last_name', 'email', 'phone', 'date_of_birth', 'gender',
        'address', 'passport_photo', 'nationality', 'country', 'state_of_origin', 'lga_of_origin',
        'current_address', 'home_address', 'religion', 'blood_group',
        'allergies', 'medical_conditions', 'medical_notes', 'previous_school',
        'status', 'registration_source', 'admission_date',
        'suspended_at', 'graduated_at', 'archived_at', 'transfer_notes', 'transferred_to_school_id',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'admission_date' => 'date',
            'status' => StudentStatus::class,
            'suspended_at' => 'datetime',
            'graduated_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ParentModel::class, 'parent_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function transferredToSchool(): BelongsTo
    {
        return $this->belongsTo(School::class, 'transferred_to_school_id');
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(StudentEmergencyContact::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(StudentPromotion::class)->latest('effective_date');
    }

    public function hostelAllocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class);
    }

    public function activeHostelAllocation(): HasOne
    {
        return $this->hasOne(HostelAllocation::class)
            ->where('status', \App\Enums\HostelAllocationStatus::Active->value);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->other_name,
            $this->last_name,
        ])));
    }

    public function passportUrl(): ?string
    {
        if (! $this->passport_photo || ! Storage::disk('public')->exists($this->passport_photo)) {
            return null;
        }

        return asset('storage/'.$this->passport_photo);
    }

    public function initials(): string
    {
        return strtoupper(substr($this->first_name, 0, 1).substr($this->last_name, 0, 1));
    }

    public function schoolClass(): ?SchoolClass
    {
        return $this->section?->schoolClass;
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class);
    }
}
