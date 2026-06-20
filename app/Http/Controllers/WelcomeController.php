<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\SchoolConfigurationService;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __invoke(SchoolConfigurationService $config): View
    {
        $school = $this->resolveLandingSchool();

        if (! $school) {
            return view('welcome', [
                'school' => null,
                'landing' => $config->defaultLanding(),
            ]);
        }

        return view('welcome', [
            'school' => $school,
            'landing' => $config->getLandingPage($school),
        ]);
    }

    protected function resolveLandingSchool(): ?School
    {
        $slug = request()->query('school', config('school.landing_slug', 'demo-academy'));

        return School::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->first()
            ?? School::query()->where('status', 'active')->orderBy('id')->first();
    }
}
