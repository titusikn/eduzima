<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Models\PortalStudyGroupResource;
use App\Portal\Services\PortalStudyGroupService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalStudyGroupResourceController extends Controller
{
    public function __invoke(PortalStudyGroupResource $resource, PortalStudyGroupService $groups): StreamedResponse
    {
        abort_unless(auth('portal')->check(), 403);

        return $groups->downloadResource(auth('portal')->user(), $resource);
    }
}
