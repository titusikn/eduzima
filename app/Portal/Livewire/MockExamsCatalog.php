<?php

namespace App\Portal\Livewire;

use App\Portal\Exceptions\PortalExamMaxAttemptsReachedException;
use App\Portal\Models\PortalExamCategory;
use App\Portal\Models\PortalExamPack;
use App\Portal\Services\PortalCbtExamService;
use App\Portal\Services\PortalEntitlementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Mock Examinations')]
class MockExamsCatalog extends Component
{
    public ?int $categoryId = null;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('exams.take'), 403);
    }

    public function start(string $packUuid, PortalCbtExamService $service): void
    {
        $pack = PortalExamPack::query()->where('uuid', $packUuid)->firstOrFail();
        $user = auth('portal')->user();

        if ($active = $service->activeAttemptFor($pack, $user)) {
            $this->redirect(route('learn.exam.take', ['attempt' => $active->uuid]), navigate: false);

            return;
        }

        try {
            $attempt = $service->startAttempt($pack, $user);
            $this->redirect(route('learn.exam.take', ['attempt' => $attempt->uuid]), navigate: false);
        } catch (PortalExamMaxAttemptsReachedException $e) {
            if ($e->latestAttempt) {
                $this->redirect(route('learn.results.show', ['attempt' => $e->latestAttempt->uuid]), navigate: false);

                return;
            }

            session()->flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(PortalCbtExamService $service, PortalEntitlementService $entitlements): mixed
    {
        $user = auth('portal')->user();
        $packs = $service->availablePacksForUser($user, $this->categoryId);
        $subscriptions = $entitlements->subscriptionSummariesFor($user);

        $usageByCategory = [];
        foreach (PortalExamCategory::query()->where('is_active', true)->get() as $category) {
            if (! $category->product_id) {
                continue;
            }

            $match = $subscriptions->first(
                fn ($sub) => $sub['entitlement']->product_id === $category->product_id
            );

            if ($match) {
                $usageByCategory[$category->id] = $match;
            }
        }

        $activeByPackId = [];
        foreach ($packs as $pack) {
            if ($active = $service->activeAttemptFor($pack, $user)) {
                $activeByPackId[$pack->id] = $active;
            }
        }

        return view('portal.livewire.mock-exams-catalog', [
            'categories' => PortalExamCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'packs' => $packs,
            'entitlements' => $entitlements,
            'usageByCategory' => $usageByCategory,
            'activeByPackId' => $activeByPackId,
            'currencySymbol' => config('cbt_portal.currency_symbol', '₦'),
        ]);
    }
}
