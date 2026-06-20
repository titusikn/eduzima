<?php

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\ManagesParentChild;
use App\Models\ParentMessage;
use App\Services\ParentPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Messages')]
class ParentMessages extends Component
{
    use ManagesParentChild;

    public bool $showCompose = false;

    public string $subject = '';

    public string $body = '';

    public ?int $messageStudentId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->parentProfile, 403);
    }

    public function openCompose(): void
    {
        $this->showCompose = true;
        $this->reset(['subject', 'body', 'messageStudentId']);
        $child = $this->selectedChild();
        $this->messageStudentId = $child?->id;
    }

    public function send(ParentPortalService $portal): void
    {
        $this->validate([
            'subject' => 'required|string|max:200',
            'body' => 'required|string|max:5000',
            'messageStudentId' => 'nullable|exists:students,id',
        ]);

        $parent = $this->parentProfile();

        if ($this->messageStudentId) {
            abort_unless(
                $this->children()->pluck('id')->contains($this->messageStudentId),
                403,
            );
        }

        $portal->sendMessage(
            $parent,
            auth()->user(),
            $this->subject,
            $this->body,
            $this->messageStudentId,
        );

        $this->reset(['showCompose', 'subject', 'body', 'messageStudentId']);
        $this->dispatch('toast', type: 'success', message: 'Message sent to school.');
    }

    public function markRead(string $uuid, ParentPortalService $portal): void
    {
        $message = ParentMessage::withoutGlobalScopes()
            ->where('uuid', $uuid)
            ->where('parent_id', $this->parentProfile()->id)
            ->firstOrFail();

        $portal->markMessageRead($message);
    }

    public function render(ParentPortalService $portal): mixed
    {
        return view('livewire.parent.parent-messages', [
            'messages' => $portal->messagesForParent($this->parentProfile()),
            'children' => $this->children(),
        ]);
    }
}
