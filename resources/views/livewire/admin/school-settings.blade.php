<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">School Settings</h2>
            <p class="text-sm text-slate-500">Manage school profile, sessions, terms, and integrations</p>
        </div>
        @if($schools->isNotEmpty())
            <select wire:model.live="selectedSchoolId" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800 sm:w-64">
                <option value="">Select school…</option>
                @foreach($schools as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    @if(!$school)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
            No school selected. Super admins must pick a school above.
        </div>
    @else
        <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-800">
            @foreach(['general' => 'General', 'landing' => 'Landing Page', 'sessions' => 'Sessions', 'terms' => 'Academic Terms', 'grading' => 'Grading', 'sms' => 'SMS', 'email' => 'Email', 'currency' => 'Currency'] as $tab => $label)
                <button wire:click="$set('activeTab', '{{ $tab }}')"
                        class="rounded-lg px-4 py-2 text-sm font-medium transition {{ $activeTab === $tab ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- General --}}
        @if($activeTab === 'general')
        <form wire:submit.prevent="saveGeneral" class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-6 flex items-start gap-6">
                @if($school->logoUrl())
                    <img src="{{ $school->logoUrl() }}" alt="Logo" class="h-20 w-20 rounded-xl border object-contain p-1 dark:border-slate-700">
                @else
                    <div class="flex h-20 w-20 items-center justify-center rounded-xl bg-indigo-100 text-2xl font-bold text-indigo-600 dark:bg-indigo-950">{{ substr($school->name, 0, 1) }}</div>
                @endif
                <div>
                    <label class="text-sm font-medium">School logo</label>
                    <input type="file" wire:model="logoUpload" accept="image/*" class="mt-1 block text-sm text-slate-500">
                    @error('logoUpload') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-slate-400">PNG, JPG up to 2MB</p>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">School name *</label>
                    <input wire:model="name" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    @error('name') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-medium">School email</label>
                    <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    @error('email') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-medium">School phone</label>
                    <input wire:model="phone" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">Website</label>
                    <input wire:model="website" type="url" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">Address</label>
                    <textarea wire:model="address" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></textarea>
                </div>
                <div><label class="text-sm font-medium">City</label><input wire:model="city" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">State</label><input wire:model="state" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">Country</label><input wire:model="country" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">Postal code</label><input wire:model="postal_code" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
            </div>
            <button type="submit" class="mt-6 rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save general settings</button>
        </form>
        @endif

        {{-- Landing page SEO --}}
        @if($activeTab === 'landing')
        <form wire:submit.prevent="saveLanding" class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Landing page SEO</h3>
            <p class="mt-1 text-sm text-slate-500">Controls the browser title and meta description on the public home page (<code class="rounded bg-slate-100 px-1 dark:bg-slate-800">/</code>).</p>
            @if($school->slug === config('school.landing_slug'))
                <p class="mt-3 rounded-lg bg-indigo-50 px-3 py-2 text-sm text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200">This school is the default landing page (slug: <strong>{{ $school->slug }}</strong>).</p>
            @else
                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">Preview at <a href="{{ route('home', ['school' => $school->slug]) }}" target="_blank" class="font-medium underline">{{ route('home', ['school' => $school->slug]) }}</a>. Set <code class="rounded bg-amber-100 px-1 dark:bg-amber-900">LANDING_SCHOOL_SLUG</code> in <code>.env</code> to use this school as the default <code>/</code> page.</p>
            @endif
            <div class="mt-4 space-y-4">
                <div>
                    <label class="text-sm font-medium">Page title (browser tab) *</label>
                    <input wire:model="landing_page_title" maxlength="70" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    <p class="mt-1 text-xs text-slate-400">{{ strlen($landing_page_title) }}/70 characters</p>
                    @error('landing_page_title') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Meta description *</label>
                    <textarea wire:model="landing_meta_description" rows="3" maxlength="160" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></textarea>
                    <p class="mt-1 text-xs text-slate-400">{{ strlen($landing_meta_description) }}/160 characters — used by search engines and social previews.</p>
                    @error('landing_meta_description') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <button type="submit" class="mt-6 rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save landing page SEO</button>
        </form>
        @endif

        {{-- Sessions --}}
        @if($activeTab === 'sessions')
        <div class="grid gap-6 lg:grid-cols-2">
            <form wire:submit.prevent="saveSession" class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">{{ $editingSessionUuid ? 'Edit session' : 'Add session' }}</h3>
                <div class="mt-4 space-y-4">
                    <div><label class="text-sm font-medium">Name *</label><input wire:model="session_name" placeholder="e.g. Morning Session" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">@error('session_name')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="text-sm font-medium">Start time</label><input wire:model="session_start_time" type="time" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                        <div><label class="text-sm font-medium">End time</label><input wire:model="session_end_time" type="time" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                    </div>
                    <div><label class="text-sm font-medium">Description</label><textarea wire:model="session_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></textarea></div>
                    <label class="flex items-center gap-2 text-sm"><input wire:model="session_is_active" type="checkbox" class="rounded"> Active</label>
                </div>
                <div class="mt-4 flex gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save session</button>
                    @if($editingSessionUuid)<button type="button" wire:click="resetSessionForm" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Cancel</button>@endif
                </div>
            </form>
            <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-slate-700">Sessions</div>
                <ul class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($configuration['sessions'] ?? [] as $session)
                        <li class="flex items-center justify-between px-4 py-3">
                            <div>
                                <p class="font-medium">{{ $session->name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $session->formattedStartTime() ?? '—' }} – {{ $session->formattedEndTime() ?? '—' }}
                                    · {{ $session->is_active ? 'Active' : 'Inactive' }}
                                </p>
                            </div>
                            <div class="flex gap-2 text-sm">
                                <button wire:click="editSession('{{ $session->uuid }}')" class="text-indigo-600 hover:underline">Edit</button>
                                <button wire:click="deleteSession('{{ $session->uuid }}')" wire:confirm="Delete this session?" class="text-rose-600 hover:underline">Delete</button>
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-8 text-center text-slate-500">No sessions yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        @endif

        {{-- Academic Terms --}}
        @if($activeTab === 'terms')
        <div class="grid gap-6 lg:grid-cols-2">
            <form wire:submit.prevent="saveTerm" class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">{{ $editingTermUuid ? 'Edit term' : 'Add academic term' }}</h3>
                <div class="mt-4 space-y-4">
                    <div>
                        <label class="text-sm font-medium">Academic year *</label>
                        <select wire:model="term_academic_year_id" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                            <option value="">Select year</option>
                            @foreach($configuration['academic_years'] ?? [] as $year)
                                <option value="{{ $year->id }}">{{ $year->name }}</option>
                            @endforeach
                        </select>
                        @error('term_academic_year_id')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div><label class="text-sm font-medium">Term name *</label><input wire:model="term_name" placeholder="e.g. Term 1" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="text-sm font-medium">Start date</label><input wire:model="term_start_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                        <div><label class="text-sm font-medium">End date</label><input wire:model="term_end_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input wire:model="term_is_current" type="checkbox" class="rounded"> Set as current term</label>
                </div>
                <div class="mt-4 flex gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save term</button>
                    @if($editingTermUuid)<button type="button" wire:click="resetTermForm" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Cancel</button>@endif
                </div>
            </form>
            <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-slate-700">Academic terms</div>
                <ul class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($configuration['terms'] ?? [] as $term)
                        <li class="flex items-center justify-between px-4 py-3">
                            <div>
                                <p class="font-medium">{{ $term->name }} @if($term->is_current)<span class="text-xs text-emerald-600">(current)</span>@endif</p>
                                <p class="text-xs text-slate-500">{{ $term->academicYear?->name }} · {{ $term->formattedStartDate() }} – {{ $term->formattedEndDate() }}</p>
                            </div>
                            <div class="flex gap-2 text-sm">
                                <button wire:click="editTerm('{{ $term->uuid }}')" class="text-indigo-600 hover:underline">Edit</button>
                                <button wire:click="deleteTerm('{{ $term->uuid }}')" wire:confirm="Delete this term?" class="text-rose-600 hover:underline">Delete</button>
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-8 text-center text-slate-500">No terms yet. Add an academic year first if needed.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        @endif

        {{-- Grading --}}
        @if($activeTab === 'grading')
        <form wire:submit.prevent="saveGrading" class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Result grading system</h3>
            <div class="mt-4 space-y-4">
                <div>
                    <label class="text-sm font-medium">Grading system</label>
                    <select wire:model="grading_system" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @foreach($gradingSystems as $gs)<option value="{{ $gs->value }}">{{ $gs->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div><label class="text-sm font-medium">Pass mark (%)</label><input wire:model="pass_mark" type="number" min="0" max="100" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">Max grade</label><input wire:model="max_grade" type="number" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">Decimal places</label><input wire:model="decimal_places" type="number" min="0" max="4" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                </div>
                <div>
                    <label class="text-sm font-medium">Grade scale (JSON)</label>
                    <textarea wire:model="grade_scale_json" rows="4" class="mt-1 w-full rounded-lg border-slate-300 font-mono text-sm dark:border-slate-600 dark:bg-slate-800" placeholder='{"A": 90, "B": 80}'></textarea>
                    @error('grade_scale_json')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <button type="submit" class="mt-6 rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save grading settings</button>
        </form>
        @endif

        {{-- SMS --}}
        @if($activeTab === 'sms')
        <form wire:submit.prevent="saveSms" class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold">SMS settings</h3>
                <label class="flex items-center gap-2 text-sm"><input wire:model="sms_enabled" type="checkbox" class="rounded"> Enable SMS</label>
            </div>
            <p class="mt-3 rounded-lg bg-indigo-50 px-3 py-2 text-sm text-indigo-900 dark:bg-indigo-950 dark:text-indigo-200">When valid SMS credentials are enabled here, broadcasts use your provider and do not count against your subscription's monthly platform SMS limit.</p>
            <div class="mt-4 space-y-4">
                <div><label class="text-sm font-medium">Provider</label><select wire:model="sms_provider" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"><option value="twilio">Twilio</option><option value="nexmo">Vonage/Nexmo</option><option value="custom">Custom</option></select></div>
                <div><label class="text-sm font-medium">API key</label><input wire:model="sms_api_key" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">API secret</label><input wire:model="sms_api_secret" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="text-sm font-medium">Sender ID</label><input wire:model="sms_sender_id" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">Country code</label><input wire:model="sms_country_code" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                </div>
            </div>
            <button type="submit" class="mt-6 rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save SMS settings</button>
        </form>
        @endif

        {{-- Email --}}
        @if($activeTab === 'email')
        <form wire:submit.prevent="saveEmail" class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold">Email / SMTP settings</h3>
                <label class="flex items-center gap-2 text-sm"><input wire:model="email_enabled" type="checkbox" class="rounded"> Enable custom SMTP</label>
            </div>
            <p class="mt-3 rounded-lg bg-indigo-50 px-3 py-2 text-sm text-indigo-900 dark:bg-indigo-950 dark:text-indigo-200">When valid SMTP is enabled here, school emails use your gateway and do not count against your subscription's monthly platform email limit.</p>
            <div class="mt-4 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="text-sm font-medium">From name</label><input wire:model="email_from_name" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">From email</label><input wire:model="email_from_address" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                </div>
                <div><label class="text-sm font-medium">SMTP host</label><input wire:model="smtp_host" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div class="grid grid-cols-3 gap-3">
                    <div><label class="text-sm font-medium">Port</label><input wire:model="smtp_port" type="number" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">Encryption</label><select wire:model="smtp_encryption" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"><option value="tls">TLS</option><option value="ssl">SSL</option><option value="none">None</option></select></div>
                </div>
                <div><label class="text-sm font-medium">SMTP username</label><input wire:model="smtp_username" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">SMTP password</label><input wire:model="smtp_password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
            </div>
            <button type="submit" class="mt-6 rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save email settings</button>
        </form>
        @endif

        {{-- Currency --}}
        @if($activeTab === 'currency')
        <form wire:submit.prevent="saveCurrency" class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Currency settings</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div><label class="text-sm font-medium">Currency code</label><input wire:model="currency_code" maxlength="3" class="mt-1 w-full rounded-lg border-slate-300 uppercase dark:border-slate-600 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">Symbol</label><input wire:model="currency_symbol" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">Symbol position</label><select wire:model="currency_position" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"><option value="before">Before amount ($100)</option><option value="after">After amount (100$)</option></select></div>
                <div><label class="text-sm font-medium">Decimal separator</label><input wire:model="decimal_separator" maxlength="1" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">Thousands separator</label><input wire:model="thousands_separator" maxlength="1" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></div>
            </div>
            <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm dark:bg-slate-800">Preview: <strong>{{ $currency_position === 'before' ? $currency_symbol.'1'.$thousands_separator.'234'.$decimal_separator.'56' : '1'.$thousands_separator.'234'.$decimal_separator.'56'.$currency_symbol }}</strong></p>
            <button type="submit" class="mt-6 rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save currency settings</button>
        </form>
        @endif
    @endif
</div>
