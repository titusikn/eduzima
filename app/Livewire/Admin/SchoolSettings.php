<?php

namespace App\Livewire\Admin;

use App\Enums\GradingSystem;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\School;
use App\Services\SchoolConfigurationService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('School Settings')]
class SchoolSettings extends Component
{
    use WithFileUploads;

    public string $activeTab = 'general';

    public ?int $selectedSchoolId = null;

    // General
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $website = '';

    public string $address = '';

    public string $city = '';

    public string $state = '';

    public string $country = 'US';

    public string $postal_code = '';

    public $logoUpload;

    // Grading
    public string $grading_system = 'percentage';

    public int $pass_mark = 40;

    public int $max_grade = 100;

    public int $decimal_places = 2;

    public string $grade_scale_json = '';

    // SMS
    public bool $sms_enabled = false;

    public string $sms_provider = 'twilio';

    public string $sms_api_key = '';

    public string $sms_api_secret = '';

    public string $sms_sender_id = '';

    public string $sms_country_code = '+1';

    // Email
    public bool $email_enabled = false;

    public string $email_from_name = '';

    public string $email_from_address = '';

    public string $smtp_host = '';

    public int $smtp_port = 587;

    public string $smtp_username = '';

    public string $smtp_password = '';

    public string $smtp_encryption = 'tls';

    // Currency
    public string $currency_code = 'USD';

    public string $currency_symbol = '$';

    public string $currency_position = 'before';

    public string $decimal_separator = '.';

    public string $thousands_separator = ',';

    // Landing page SEO
    public string $landing_page_title = '';

    public string $landing_meta_description = '';

    // Session form
    public ?string $editingSessionUuid = null;

    public string $session_name = '';

    public string $session_start_time = '';

    public string $session_end_time = '';

    public string $session_description = '';

    public bool $session_is_active = true;

    // Term form
    public ?string $editingTermUuid = null;

    public ?int $term_academic_year_id = null;

    public string $term_name = '';

    public string $term_start_date = '';

    public string $term_end_date = '';

    public string $term_description = '';

    public bool $term_is_current = false;

    public function mount(SchoolSettingsService $portal, SchoolConfigurationService $config): void
    {
        $user = auth()->user();
        abort_unless($user->can('settings.manage') || $user->isSuperAdmin() || $user->hasRole('school-admin'), 403);

        $this->selectedSchoolId = $user->school_id;

        if ($user->isSuperAdmin() && request()->has('school')) {
            $this->selectedSchoolId = (int) request('school');
        }

        $this->loadSettings($config);
    }

    public function updatedSelectedSchoolId(SchoolConfigurationService $config): void
    {
        if ($this->selectedSchoolId) {
            session(['branding_school_id' => $this->selectedSchoolId]);
        }

        $this->loadSettings($config);
    }

    public function loadSettings(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        if (! $school) {
            return;
        }

        $this->authorize('manageSettings', $school);

        $data = $config->getCachedConfiguration($school);

        $this->name = $school->name;
        $this->email = $school->email ?? '';
        $this->phone = $school->phone ?? '';
        $this->website = $school->website ?? '';
        $this->address = $school->address ?? '';
        $this->city = $school->city ?? '';
        $this->state = $school->state ?? '';
        $this->country = $school->country ?? 'US';
        $this->postal_code = $school->postal_code ?? '';

        $grading = array_merge($config->defaultGrading(), $data['grading'] ?? []);
        $this->grading_system = $grading['system'] ?? 'percentage';
        $this->pass_mark = (int) ($grading['pass_mark'] ?? 40);
        $this->max_grade = (int) ($grading['max_grade'] ?? 100);
        $this->decimal_places = (int) ($grading['decimal_places'] ?? 2);
        $this->grade_scale_json = json_encode($grading['grade_scale'] ?? [], JSON_PRETTY_PRINT);

        $sms = array_merge($config->defaultSms(), $data['sms'] ?? []);
        $this->sms_enabled = (bool) ($sms['enabled'] ?? false);
        $this->sms_provider = $sms['provider'] ?? 'twilio';
        $this->sms_api_key = $sms['api_key'] ?? '';
        $this->sms_api_secret = $sms['api_secret'] ?? '';
        $this->sms_sender_id = $sms['sender_id'] ?? '';
        $this->sms_country_code = $sms['country_code'] ?? '+1';

        $email = array_merge($config->defaultEmail(), $data['email'] ?? []);
        $this->email_enabled = (bool) ($email['enabled'] ?? false);
        $this->email_from_name = $email['from_name'] ?? $school->name;
        $this->email_from_address = $email['from_address'] ?? $school->email ?? '';
        $this->smtp_host = $email['smtp_host'] ?? '';
        $this->smtp_port = (int) ($email['smtp_port'] ?? 587);
        $this->smtp_username = $email['smtp_username'] ?? '';
        $this->smtp_password = $email['smtp_password'] ?? '';
        $this->smtp_encryption = $email['smtp_encryption'] ?? 'tls';

        $currency = array_merge($config->defaultCurrency(), $data['currency'] ?? []);
        $this->currency_code = $currency['code'] ?? 'USD';
        $this->currency_symbol = $currency['symbol'] ?? '$';
        $this->currency_position = $currency['position'] ?? 'before';
        $this->decimal_separator = $currency['decimal_separator'] ?? '.';
        $this->thousands_separator = $currency['thousands_separator'] ?? ',';

        $landing = array_merge($config->defaultLanding($school), $data['landing'] ?? []);
        $this->landing_page_title = $landing['page_title'] ?? '';
        $this->landing_meta_description = $landing['meta_description'] ?? '';
    }

    public function saveGeneral(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $this->authorize('manageSettings', $school);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'logoUpload' => ['nullable', 'image', 'max:2048'],
        ]);

        $config->updateGeneral($school, [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'postal_code' => $this->postal_code,
        ], $this->logoUpload);

        $this->reset('logoUpload');

        if (auth()->user()->isSuperAdmin() && $school->id) {
            session(['branding_school_id' => $school->id]);
        }

        $this->dispatch('toast', type: 'success', message: 'General settings saved.');
        $this->dispatch('school-logo-updated');
    }

    public function saveGrading(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $this->authorize('manageSettings', $school);

        $this->validate([
            'grading_system' => ['required', 'in:'.implode(',', array_column(GradingSystem::cases(), 'value'))],
            'pass_mark' => ['required', 'integer', 'min:0', 'max:100'],
            'max_grade' => ['required', 'integer', 'min:1', 'max:1000'],
            'decimal_places' => ['required', 'integer', 'min:0', 'max:4'],
            'grade_scale_json' => ['nullable', 'string'],
        ]);

        $scale = json_decode($this->grade_scale_json ?: '{}', true) ?? [];

        $config->updateGrading($school, [
            'system' => $this->grading_system,
            'pass_mark' => $this->pass_mark,
            'max_grade' => $this->max_grade,
            'decimal_places' => $this->decimal_places,
            'grade_scale' => $scale,
        ]);

        $this->dispatch('toast', type: 'success', message: 'Grading settings saved.');
    }

    public function saveSms(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $this->authorize('manageSettings', $school);

        $this->validate([
            'sms_provider' => ['required', 'string', 'max:50'],
            'sms_api_key' => ['nullable', 'string', 'max:255'],
            'sms_sender_id' => ['nullable', 'string', 'max:50'],
            'sms_country_code' => ['nullable', 'string', 'max:10'],
        ]);

        $config->updateSms($school, [
            'enabled' => $this->sms_enabled,
            'provider' => $this->sms_provider,
            'api_key' => $this->sms_api_key,
            'api_secret' => $this->sms_api_secret,
            'sender_id' => $this->sms_sender_id,
            'country_code' => $this->sms_country_code,
        ]);

        $this->dispatch('toast', type: 'success', message: 'SMS settings saved.');
    }

    public function saveEmail(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $this->authorize('manageSettings', $school);

        $this->validate([
            'email_from_name' => ['nullable', 'string', 'max:255'],
            'email_from_address' => ['nullable', 'email', 'max:255'],
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['required', 'in:tls,ssl,none'],
        ]);

        $config->updateEmail($school, [
            'enabled' => $this->email_enabled,
            'from_name' => $this->email_from_name,
            'from_address' => $this->email_from_address,
            'smtp_host' => $this->smtp_host,
            'smtp_port' => $this->smtp_port,
            'smtp_username' => $this->smtp_username,
            'smtp_password' => $this->smtp_password,
            'smtp_encryption' => $this->smtp_encryption,
        ]);

        $this->dispatch('toast', type: 'success', message: 'Email settings saved.');
    }

    public function saveCurrency(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $this->authorize('manageSettings', $school);

        $this->validate([
            'currency_code' => ['required', 'string', 'size:3'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'currency_position' => ['required', 'in:before,after'],
            'decimal_separator' => ['required', 'string', 'size:1'],
            'thousands_separator' => ['required', 'string', 'size:1'],
        ]);

        $config->updateCurrency($school, [
            'code' => strtoupper($this->currency_code),
            'symbol' => $this->currency_symbol,
            'position' => $this->currency_position,
            'decimal_separator' => $this->decimal_separator,
            'thousands_separator' => $this->thousands_separator,
        ]);

        $this->dispatch('toast', type: 'success', message: 'Currency settings saved.');
    }

    public function saveLanding(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $this->authorize('manageSettings', $school);

        $this->validate([
            'landing_page_title' => ['required', 'string', 'max:70'],
            'landing_meta_description' => ['required', 'string', 'max:160'],
        ]);

        $config->updateLanding($school, [
            'page_title' => $this->landing_page_title,
            'meta_description' => $this->landing_meta_description,
        ]);

        $this->dispatch('toast', type: 'success', message: 'Landing page SEO saved.');
    }

    public function saveSession(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $this->authorize('manageSettings', $school);

        $this->validate([
            'session_name' => ['required', 'string', 'max:100'],
            'session_start_time' => ['nullable', 'date_format:H:i'],
            'session_end_time' => [
                'nullable',
                'date_format:H:i',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value && $this->session_start_time && $value <= $this->session_start_time) {
                        $fail('End time must be after start time.');
                    }
                },
            ],
        ]);

        $session = $this->editingSessionUuid
            ? AcademicSession::withoutGlobalScopes()->where('uuid', $this->editingSessionUuid)->where('school_id', $school->id)->firstOrFail()
            : null;

        $config->saveSession($school, [
            'name' => $this->session_name,
            'start_time' => $this->session_start_time ?: null,
            'end_time' => $this->session_end_time ?: null,
            'description' => $this->session_description,
            'is_active' => $this->session_is_active,
        ], $session);

        $this->resetSessionForm();
        $this->dispatch('toast', type: 'success', message: 'Session saved.');
    }

    public function editSession(string $uuid): void
    {
        $session = AcademicSession::withoutGlobalScopes()->where('uuid', $uuid)->firstOrFail();
        $this->editingSessionUuid = $uuid;
        $this->session_name = $session->name;
        $this->session_start_time = $session->formattedStartTime() ?? '';
        $this->session_end_time = $session->formattedEndTime() ?? '';
        $this->session_description = $session->description ?? '';
        $this->session_is_active = $session->is_active;
        $this->activeTab = 'sessions';
    }

    public function deleteSession(string $uuid, SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $session = AcademicSession::withoutGlobalScopes()->where('uuid', $uuid)->where('school_id', $school->id)->firstOrFail();
        $config->deleteSession($school, $session);
        $this->dispatch('toast', type: 'success', message: 'Session deleted.');
    }

    public function saveTerm(SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $this->authorize('manageSettings', $school);

        $this->validate([
            'term_academic_year_id' => ['required', 'exists:academic_years,id'],
            'term_name' => ['required', 'string', 'max:100'],
            'term_start_date' => ['required', 'date'],
            'term_end_date' => ['required', 'date', 'after:term_start_date'],
        ]);

        $term = $this->editingTermUuid
            ? AcademicTerm::withoutGlobalScopes()->where('uuid', $this->editingTermUuid)->where('school_id', $school->id)->firstOrFail()
            : null;

        $config->saveTerm($school, [
            'academic_year_id' => $this->term_academic_year_id,
            'name' => $this->term_name,
            'start_date' => $this->term_start_date,
            'end_date' => $this->term_end_date,
            'description' => $this->term_description,
            'is_current' => $this->term_is_current,
        ], $term);

        $this->resetTermForm();
        $this->dispatch('toast', type: 'success', message: 'Academic term saved.');
    }

    public function editTerm(string $uuid): void
    {
        $term = AcademicTerm::withoutGlobalScopes()->where('uuid', $uuid)->firstOrFail();
        $this->editingTermUuid = $uuid;
        $this->term_academic_year_id = $term->academic_year_id;
        $this->term_name = $term->name;
        $this->term_start_date = $term->startDateForInput();
        $this->term_end_date = $term->endDateForInput();
        $this->term_description = $term->description ?? '';
        $this->term_is_current = $term->is_current;
        $this->activeTab = 'terms';
    }

    public function deleteTerm(string $uuid, SchoolConfigurationService $config): void
    {
        $school = $this->resolveSchool();
        $term = AcademicTerm::withoutGlobalScopes()->where('uuid', $uuid)->where('school_id', $school->id)->firstOrFail();
        $config->deleteTerm($school, $term);
        $this->dispatch('toast', type: 'success', message: 'Term deleted.');
    }

    public function resetSessionForm(): void
    {
        $this->reset(['editingSessionUuid', 'session_name', 'session_start_time', 'session_end_time', 'session_description']);
        $this->session_is_active = true;
    }

    public function resetTermForm(): void
    {
        $this->reset(['editingTermUuid', 'term_name', 'term_start_date', 'term_end_date', 'term_description']);
        $this->term_is_current = false;
    }

    protected function resolveSchool(): ?School
    {
        if (! $this->selectedSchoolId) {
            return null;
        }

        return School::query()->find($this->selectedSchoolId);
    }

    public function render(SchoolConfigurationService $config)
    {
        $school = $this->resolveSchool();
        $configuration = $school ? $config->getCachedConfiguration($school) : null;

        return view('livewire.admin.school-settings', [
            'school' => $school,
            'configuration' => $configuration,
            'schools' => auth()->user()->isSuperAdmin() ? School::orderBy('name')->get() : collect(),
            'gradingSystems' => GradingSystem::cases(),
        ]);
    }
}
