<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Services\PortalAuthService;
use Illuminate\Http\RedirectResponse;

class PortalLogoutController extends Controller
{
    public function __invoke(PortalAuthService $auth): RedirectResponse
    {
        $auth->logout();

        return redirect()->route('learn.home');
    }
}
