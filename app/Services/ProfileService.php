<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileService
{
    public function __construct(
        protected UserEmailService $userEmail,
    ) {}

    public function updateProfile(User $user, array $data): User
    {
        $this->userEmail->assertAvailable($data['email'], $user->id);

        return DB::transaction(function () use ($user, $data) {
            $emailChanged = $user->email !== $this->userEmail->normalize($data['email']);

            $user->update([
                'name' => $data['name'],
                'email' => $this->userEmail->normalize($data['email']),
                'phone' => $data['phone'] ?? null,
            ]);

            if ($emailChanged) {
                $user->forceFill(['email_verified_at' => null])->save();
                $user->sendEmailVerificationNotification();
            }

            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->log('Profile updated');

            return $user->fresh();
        });
    }

    public function updatePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw new \InvalidArgumentException('Current password is incorrect.');
        }

        DB::transaction(function () use ($user, $newPassword) {
            $user->update(['password' => Hash::make($newPassword)]);

            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->log('Password changed');
        });
    }

    public function uploadAvatar(User $user, UploadedFile $file): User
    {
        return DB::transaction(function () use ($user, $file) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $path = $file->store('avatars/'.$user->id, 'public');
            $user->update(['avatar' => $path]);

            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->log('Avatar updated');

            return $user->fresh();
        });
    }

    public function removeAvatar(User $user): User
    {
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->update(['avatar' => null]);
        }

        return $user->fresh();
    }
}
