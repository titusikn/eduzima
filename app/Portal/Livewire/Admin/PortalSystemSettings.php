<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Services\PortalSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Portal Settings')]
class PortalSystemSettings extends Component
{
    public string $portal_name = '';

    public bool $registration_enabled = true;

    public string $support_email = '';

    public string $announcement = '';

    public int $jamb_timed_minutes = 120;

    public int $post_utme_timed_minutes = 60;

    public int $group_max_members = 50;

    public function mount(PortalSettingsService $settings): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('system.settings'), 403);

        $merged = $settings->merged();
        $this->portal_name = (string) $merged['portal_name'];
        $this->registration_enabled = (bool) $merged['registration_enabled'];
        $this->support_email = (string) ($merged['support_email'] ?? '');
        $this->announcement = (string) ($merged['announcement'] ?? '');
        $this->jamb_timed_minutes = (int) $merged['jamb_timed_minutes'];
        $this->post_utme_timed_minutes = (int) $merged['post_utme_timed_minutes'];
        $this->group_max_members = (int) $merged['group_max_members'];
    }

    public function save(PortalSettingsService $settings): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('system.settings'), 403);

        $this->validate([
            'portal_name' => 'required|string|max:120',
            'support_email' => 'nullable|email|max:255',
            'announcement' => 'nullable|string|max:2000',
            'jamb_timed_minutes' => 'required|integer|min:30|max:300',
            'post_utme_timed_minutes' => 'required|integer|min:15|max:180',
            'group_max_members' => 'required|integer|min:5|max:500',
        ]);

        $settings->setMany([
            'portal_name' => $this->portal_name,
            'registration_enabled' => $this->registration_enabled,
            'support_email' => $this->support_email,
            'announcement' => $this->announcement,
            'jamb_timed_minutes' => $this->jamb_timed_minutes,
            'post_utme_timed_minutes' => $this->post_utme_timed_minutes,
            'group_max_members' => $this->group_max_members,
        ]);

        session()->flash('status', 'Portal settings saved.');
    }

    public function render(): mixed
    {
        return view('portal.livewire.admin.portal-settings', [
            'payment' => config('cbt_portal.payment'),
        ]);
    }
}
