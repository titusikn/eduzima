<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\RespondsWithJson;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\FeeResource;
use App\Models\Fee;
use App\Models\Payment;
use App\Services\FinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountantController extends Controller
{
    use RespondsWithJson;

    public function dashboard(Request $request, FinanceService $finance): JsonResponse
    {
        $schoolId = (int) $request->user()->school_id;
        $overview = $finance->overview($schoolId);

        return $this->success($overview);
    }

    public function fees(Request $request, FinanceService $finance): JsonResponse
    {
        $schoolId = (int) $request->user()->school_id;

        $fees = Fee::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(function ($query) use ($term) {
                    $query->where('invoice_number', 'ilike', $term)
                        ->orWhereHas('student', fn ($student) => $student
                            ->where('first_name', 'ilike', $term)
                            ->orWhere('last_name', 'ilike', $term)
                            ->orWhere('admission_number', 'ilike', $term));
                });
            })
            ->with(['student.section.schoolClass', 'feeStructure'])
            ->latest('due_date')
            ->paginate(20);

        return $this->success([
            'items' => FeeResource::collection($fees),
            'meta' => [
                'current_page' => $fees->currentPage(),
                'last_page' => $fees->lastPage(),
                'per_page' => $fees->perPage(),
                'total' => $fees->total(),
            ],
        ]);
    }

    public function showFee(Request $request, string $feeUuid, FinanceService $finance): JsonResponse
    {
        $schoolId = (int) $request->user()->school_id;
        $fee = $finance->findByUuid(Fee::class, $feeUuid, $schoolId);
        abort_unless($fee, 404);
        $fee->load(['student.section.schoolClass', 'feeStructure', 'payments']);

        return $this->success(new FeeResource($fee));
    }

    public function payments(Request $request): JsonResponse
    {
        $schoolId = (int) $request->user()->school_id;

        $payments = Payment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['fee.student', 'receiver'])
            ->latest('paid_at')
            ->paginate(20);

        return $this->success([
            'items' => $payments->getCollection()->map(fn (Payment $payment) => [
                'uuid' => $payment->uuid,
                'amount' => (float) $payment->amount,
                'method' => $payment->method->value,
                'status' => $payment->status->value,
                'reference' => $payment->receipt_number ?? $payment->gateway_reference,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'student' => $payment->fee?->student?->fullName(),
            ])->values(),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }
}
