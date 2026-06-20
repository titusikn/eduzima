<?php

namespace App\Portal\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal-marketing')]
#[Title('CBT Learning Portal')]
class PortalHome extends Component
{
    public function render()
    {
        return view('portal.livewire.home', [
            'modules' => config('cbt_portal.modules', []),
        ]);
    }
}
