<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Exceptions\PortalExamMaxAttemptsReachedException;
use App\Portal\Models\PortalExamPack;
use App\Portal\Services\PortalCbtExamService;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class StartPortalExamController extends Controller
{
    public function __invoke(string $pack, PortalCbtExamService $exams): RedirectResponse
    {
        $examPack = PortalExamPack::query()->where('uuid', $pack)->firstOrFail();
        $user = auth('portal')->user();

        abort_unless($user, 403);

        if ($active = $exams->activeAttemptFor($examPack, $user)) {
            return redirect()->route('learn.exam.take', ['attempt' => $active->uuid]);
        }

        try {
            $attempt = $exams->startAttempt($examPack, $user);
        } catch (PortalExamMaxAttemptsReachedException $e) {
            if ($e->latestAttempt) {
                return redirect()
                    ->route('learn.results.show', ['attempt' => $e->latestAttempt->uuid])
                    ->with('error', $e->getMessage());
            }

            return redirect()
                ->route('learn.mock-exams')
                ->with('error', $e->getMessage());
        } catch (RuntimeException $e) {
            if (str_contains($e->getMessage(), 'billing page')) {
                return redirect()
                    ->route('learn.billing')
                    ->with('error', $e->getMessage());
            }

            if (str_contains($e->getMessage(), 'Maximum attempts reached')) {
                $latest = \App\Portal\Models\PortalExamAttempt::query()
                    ->where('pack_id', $examPack->id)
                    ->where('user_id', $user->id)
                    ->latest('updated_at')
                    ->first();

                if ($latest) {
                    return redirect()
                        ->route('learn.results.show', ['attempt' => $latest->uuid])
                        ->with('error', $e->getMessage());
                }
            }

            return redirect()
                ->route('learn.mock-exams')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('learn.exam.take', ['attempt' => $attempt->uuid]);
    }
}
