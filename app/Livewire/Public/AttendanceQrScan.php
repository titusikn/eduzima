<?php

namespace App\Livewire\Public;

use App\Services\AttendanceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Check in')]
class AttendanceQrScan extends Component
{
    public string $token;

    public string $admission_number = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public function mount(string $token): void
    {
        $this->token = $token;
    }

    public function checkIn(AttendanceService $service): void
    {
        $this->validate(['admission_number' => 'required|string|max:64']);
        $this->successMessage = null;
        $this->errorMessage = null;

        $session = $service->qrSessionByToken($this->token);
        if (! $session || ! $session->isValid()) {
            $this->errorMessage = 'This QR code has expired. Ask your teacher for a new one.';

            return;
        }

        try {
            $service->markStudentViaQr($session, $this->admission_number);
            $this->successMessage = 'Check-in recorded. You are marked present for today.';
            $this->admission_number = '';
        } catch (\Throwable $e) {
            $this->errorMessage = 'Admission number not found for this class, or already checked in.';
        }
    }

    public function render(AttendanceService $service): mixed
    {
        $session = $service->qrSessionByToken($this->token);

        return view('livewire.public.attendance-qr-scan', [
            'session' => $session,
            'valid' => $session?->isValid() ?? false,
        ]);
    }
}
