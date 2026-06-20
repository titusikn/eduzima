<?php

namespace App\Services;

use App\Enums\GradingSystem;
use App\Enums\SettingGroup;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Repositories\Contracts\SchoolSettingRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SchoolConfigurationService
{
    public function __construct(
        protected SchoolSettingRepositoryInterface $settings,
    ) {}

    public function settingsCacheKey(int $schoolId): string
    {
        return "school.{$schoolId}.settings";
    }

    public function flushCache(School $school): void
    {
        Cache::forget($this->settingsCacheKey($school->id));
        Cache::forget("school.{$school->id}.configuration");
    }

    public function getCachedSettings(School $school): array
    {
        return Cache::remember($this->settingsCacheKey($school->id), 3600, function () use ($school) {
            return [
                'grading' => $this->settings->getGroup($school, SettingGroup::Grading),
                'sms' => $this->settings->getGroup($school, SettingGroup::Sms),
                'email' => $this->settings->getGroup($school, SettingGroup::Email),
                'currency' => $this->settings->getGroup($school, SettingGroup::Currency),
                'landing' => $this->settings->getGroup($school, SettingGroup::Landing),
                'finance' => $this->settings->getGroup($school, SettingGroup::Finance),
            ];
        });
    }

    public function getLandingPage(School $school): array
    {
        $cached = $this->getCachedSettings($school);

        return array_merge(
            $this->defaultLanding($school),
            $cached['landing'] ?? [],
        );
    }

    public function getCachedConfiguration(School $school): array
    {
        return $this->buildConfiguration($school);
    }

    public function buildConfiguration(School $school): array
    {
        $cached = $this->getCachedSettings($school);

        return [
            'school' => $school->only([
                'id', 'uuid', 'name', 'slug', 'email', 'phone', 'address',
                'city', 'state', 'country', 'postal_code', 'website', 'logo',
            ]) + ['logo_url' => $school->logoUrl()],
            'grading' => array_merge($this->defaultGrading(), $cached['grading'] ?? []),
            'sms' => array_merge($this->defaultSms(), $cached['sms'] ?? []),
            'email' => array_merge($this->defaultEmail(), $cached['email'] ?? []),
            'currency' => array_merge($this->defaultCurrency(), $cached['currency'] ?? []),
            'landing' => array_merge($this->defaultLanding($school), $cached['landing'] ?? []),
            'finance' => array_merge($this->defaultFinance(), $cached['finance'] ?? []),
            'sessions' => AcademicSession::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->orderBy('name')
                ->get(),
            'terms' => AcademicTerm::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->with('academicYear')
                ->orderByDesc('start_date')
                ->get(),
            'academic_years' => AcademicYear::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->orderByDesc('start_date')
                ->get(),
        ];
    }

    public function updateGeneral(School $school, array $data, ?UploadedFile $logo = null): School
    {
        return DB::transaction(function () use ($school, $data, $logo) {
            if ($logo) {
                if ($school->logo) {
                    Storage::disk('public')->delete($school->logo);
                }
                $data['logo'] = $logo->store('schools/'.$school->id.'/logo', 'public');
            }

            if (isset($data['name']) && $data['name'] !== $school->name) {
                $data['slug'] = Str::slug($data['name']);
            }

            $school->update($data);

            activity()->performedOn($school)->log('School general settings updated');
            $this->flushCache($school);

            return $school->fresh();
        });
    }

    public function updateGrading(School $school, array $data): void
    {
        DB::transaction(function () use ($school, $data) {
            $this->settings->setMany($school, SettingGroup::Grading, [
                'system' => $data['system'] ?? GradingSystem::Percentage->value,
                'pass_mark' => $data['pass_mark'] ?? 40,
                'max_grade' => $data['max_grade'] ?? 100,
                'grade_scale' => $data['grade_scale'] ?? [],
                'decimal_places' => $data['decimal_places'] ?? 2,
            ]);
            activity()->performedOn($school)->log('Grading settings updated');
            $this->flushCache($school);
        });
    }

    public function updateSms(School $school, array $data): void
    {
        DB::transaction(function () use ($school, $data) {
            $this->settings->setMany($school, SettingGroup::Sms, [
                'enabled' => (bool) ($data['enabled'] ?? false),
                'provider' => $data['provider'] ?? 'twilio',
                'api_key' => $data['api_key'] ?? '',
                'api_secret' => $data['api_secret'] ?? '',
                'sender_id' => $data['sender_id'] ?? '',
                'country_code' => $data['country_code'] ?? '+1',
            ]);
            activity()->performedOn($school)->log('SMS settings updated');
            $this->flushCache($school);
        });
    }

    public function updateEmail(School $school, array $data): void
    {
        DB::transaction(function () use ($school, $data) {
            $this->settings->setMany($school, SettingGroup::Email, [
                'enabled' => (bool) ($data['enabled'] ?? false),
                'from_name' => $data['from_name'] ?? $school->name,
                'from_address' => $data['from_address'] ?? $school->email,
                'smtp_host' => $data['smtp_host'] ?? '',
                'smtp_port' => $data['smtp_port'] ?? 587,
                'smtp_username' => $data['smtp_username'] ?? '',
                'smtp_password' => $data['smtp_password'] ?? '',
                'smtp_encryption' => $data['smtp_encryption'] ?? 'tls',
            ]);
            activity()->performedOn($school)->log('Email settings updated');
            $this->flushCache($school);
        });
    }

    public function updateCurrency(School $school, array $data): void
    {
        DB::transaction(function () use ($school, $data) {
            $this->settings->setMany($school, SettingGroup::Currency, [
                'code' => $data['code'] ?? 'USD',
                'symbol' => $data['symbol'] ?? '$',
                'position' => $data['position'] ?? 'before',
                'decimal_separator' => $data['decimal_separator'] ?? '.',
                'thousands_separator' => $data['thousands_separator'] ?? ',',
            ]);
            activity()->performedOn($school)->log('Currency settings updated');
            $this->flushCache($school);
        });
    }

    public function updateLanding(School $school, array $data): void
    {
        DB::transaction(function () use ($school, $data) {
            $this->settings->setMany($school, SettingGroup::Landing, [
                'page_title' => $data['page_title'] ?? '',
                'meta_description' => $data['meta_description'] ?? '',
            ]);
            activity()->performedOn($school)->log('Landing page SEO updated');
            $this->flushCache($school);
        });
    }

    public function getFinanceSettings(School $school): array
    {
        $cached = $this->getCachedSettings($school);

        return array_merge($this->defaultFinance(), $cached['finance'] ?? []);
    }

    public function updateFinance(School $school, array $data): void
    {
        DB::transaction(function () use ($school, $data) {
            $this->settings->setMany($school, SettingGroup::Finance, [
                'bank_name' => $data['bank_name'] ?? '',
                'account_name' => $data['account_name'] ?? '',
                'account_number' => $data['account_number'] ?? '',
                'bank_branch' => $data['bank_branch'] ?? '',
                'payment_instructions' => $data['payment_instructions'] ?? '',
                'whatsapp_number' => $data['whatsapp_number'] ?? '',
            ]);
            activity()->performedOn($school)->log('Fee payment settings updated');
            $this->flushCache($school);
        });
    }

    public function financeWhatsappUrl(School $school, string $message): ?string
    {
        $settings = $this->getFinanceSettings($school);
        $digits = preg_replace('/\D/', '', (string) ($settings['whatsapp_number'] ?? ''));

        if ($digits === '') {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    public function defaultFinance(): array
    {
        return [
            'bank_name' => '',
            'account_name' => '',
            'account_number' => '',
            'bank_branch' => '',
            'payment_instructions' => '',
            'whatsapp_number' => '',
        ];
    }

    public function saveSession(School $school, array $data, ?AcademicSession $session = null): AcademicSession
    {
        return DB::transaction(function () use ($school, $data, $session) {
            $payload = [
                'school_id' => $school->id,
                'name' => $data['name'],
                'start_time' => $data['start_time'] ?? null,
                'end_time' => $data['end_time'] ?? null,
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ];

            if ($session) {
                $session->update($payload);
                $record = $session->fresh();
            } else {
                $record = AcademicSession::withoutGlobalScopes()->create($payload);
            }

            activity()->performedOn($school)->log($session ? 'Academic session updated' : 'Academic session created');
            $this->flushCache($school);

            return $record;
        });
    }

    public function deleteSession(School $school, AcademicSession $session): void
    {
        DB::transaction(function () use ($school, $session) {
            $session->delete();
            activity()->performedOn($school)->log('Academic session deleted');
            $this->flushCache($school);
        });
    }

    public function saveTerm(School $school, array $data, ?AcademicTerm $term = null): AcademicTerm
    {
        return DB::transaction(function () use ($school, $data, $term) {
            if (! empty($data['is_current'])) {
                AcademicTerm::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->update(['is_current' => false]);
            }

            $payload = [
                'school_id' => $school->id,
                'academic_year_id' => $data['academic_year_id'],
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_current' => $data['is_current'] ?? false,
                'description' => $data['description'] ?? null,
            ];

            if ($term) {
                $term->update($payload);
                $record = $term->fresh();
            } else {
                $record = AcademicTerm::withoutGlobalScopes()->create($payload);
            }

            activity()->performedOn($school)->log($term ? 'Academic term updated' : 'Academic term created');
            $this->flushCache($school);

            return $record;
        });
    }

    public function deleteTerm(School $school, AcademicTerm $term): void
    {
        DB::transaction(function () use ($school, $term) {
            $term->delete();
            activity()->performedOn($school)->log('Academic term deleted');
            $this->flushCache($school);
        });
    }

    public function defaultGrading(): array
    {
        return [
            'system' => GradingSystem::Percentage->value,
            'pass_mark' => 40,
            'max_grade' => 100,
            'decimal_places' => 2,
            'grade_scale' => ['A' => 90, 'B' => 80, 'C' => 70, 'D' => 60, 'F' => 0],
        ];
    }

    public function defaultSms(): array
    {
        return [
            'enabled' => false,
            'provider' => 'twilio',
            'api_key' => '',
            'api_secret' => '',
            'sender_id' => '',
            'country_code' => '+1',
        ];
    }

    public function defaultEmail(): array
    {
        return [
            'enabled' => false,
            'from_name' => '',
            'from_address' => '',
            'smtp_host' => '',
            'smtp_port' => 587,
            'smtp_username' => '',
            'smtp_password' => '',
            'smtp_encryption' => 'tls',
        ];
    }

    public function defaultCurrency(): array
    {
        return [
            'code' => 'USD',
            'symbol' => '$',
            'position' => 'before',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ];
    }

    public function defaultLanding(?School $school = null): array
    {
        $name = $school?->name ?? config('app.name', 'SchoolSaaS');

        return [
            'page_title' => $name.' — School Management Platform',
            'meta_description' => 'Manage students, admissions, fees, attendance, and more — all in one scalable platform built for schools of every size.',
        ];
    }
}
