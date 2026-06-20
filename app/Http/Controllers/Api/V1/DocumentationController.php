<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\RespondsWithJson;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;

class DocumentationController extends Controller
{
    use RespondsWithJson;

    public function index(): JsonResponse
    {
        $path = base_path('docs/api/mobile-v1.json');
        abort_unless(File::exists($path), 404, 'API documentation file not found.');

        return response()->json(json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR));
    }
}
