<?php

namespace App\Http\Controllers\Portal\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Api\Concerns\RespondsWithJson;
use App\Http\Resources\Portal\PortalPaymentResource;
use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalPayment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use AuthorizesRequests, RespondsWithJson;

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PortalPayment::class);
        $user = $request->user();

        $query = PortalPayment::query()
            ->with(['plan', 'category', 'user'])
            ->latest();

        if (! $user->hasPortalPermission(PortalPermission::ManagePayments)) {
            abort_unless($user->hasPortalPermission(PortalPermission::PayForExam), 403);
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $payments = $query->paginate($request->integer('per_page', 15));

        return $this->success([
            'items' => PortalPaymentResource::collection($payments->items()),
            'pagination' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function show(Request $request, PortalPayment $payment): JsonResponse
    {
        $this->authorize('view', $payment);

        $payment->load(['plan', 'category', 'user']);

        return $this->success(new PortalPaymentResource($payment));
    }
}
