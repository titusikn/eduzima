<?php

namespace App\Portal\Livewire;

use App\Portal\Models\PortalProduct;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Past Questions Checkout')]
class PortalPastCheckout extends Component
{
    public function mount(PortalProduct $product): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('billing.pay'), 403);
        abort_unless($product->type->isPastQuestionsProduct(), 404);

        session()->flash('status', 'Past questions are included with mock exam plans. Choose a mock category below.');

        $this->redirect(route('learn.billing'), navigate: true);
    }

    public function render(): mixed
    {
        return view('portal.livewire.past-checkout');
    }
}
