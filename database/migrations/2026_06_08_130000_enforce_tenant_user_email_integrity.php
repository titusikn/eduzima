<?php

use App\Enums\RoleName;
use App\Models\ParentModel;
use App\Models\School;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $this->splitSharedParentAccounts();
        $this->splitSharedTeacherAccounts();

        if (! $this->hasUniqueIndex('parents', 'user_id')) {
            Schema::table('parents', function (Blueprint $table) {
                $table->unique('user_id');
            });
        }

        if (! $this->hasUniqueIndex('teachers', 'user_id')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->unique('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('parents', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
    }

    protected function splitSharedParentAccounts(): void
    {
        $sharedUserIds = DB::table('parents')
            ->select('user_id')
            ->whereNull('deleted_at')
            ->groupBy('user_id')
            ->havingRaw('COUNT(DISTINCT school_id) > 1')
            ->pluck('user_id');

        foreach ($sharedUserIds as $userId) {
            $parents = ParentModel::withoutGlobalScopes()
                ->where('user_id', $userId)
                ->orderBy('id')
                ->get();

            $originalUser = User::withoutGlobalScopes()->find($userId);
            if (! $originalUser || $parents->count() < 2) {
                continue;
            }

            foreach ($parents->skip(1) as $parent) {
                $school = School::query()->find($parent->school_id);
                $newEmail = $this->uniqueEmailForSchool($originalUser->email, $school?->slug ?? (string) $parent->school_id);

                $newUser = User::withoutGlobalScopes()->create([
                    'school_id' => $parent->school_id,
                    'name' => $originalUser->name,
                    'email' => $newEmail,
                    'password' => $originalUser->password,
                    'phone' => $originalUser->phone,
                    'status' => $originalUser->status,
                    'email_verified_at' => $originalUser->email_verified_at,
                ]);

                $newUser->syncRoles([RoleName::Parent->value]);
                $parent->forceFill(['user_id' => $newUser->id])->save();
            }

            $firstParent = $parents->first();
            if ($firstParent && (int) $originalUser->school_id !== (int) $firstParent->school_id) {
                $originalUser->forceFill(['school_id' => $firstParent->school_id])->save();
            }
        }
    }

    protected function splitSharedTeacherAccounts(): void
    {
        $sharedUserIds = DB::table('teachers')
            ->select('user_id')
            ->whereNull('deleted_at')
            ->groupBy('user_id')
            ->havingRaw('COUNT(DISTINCT school_id) > 1')
            ->pluck('user_id');

        foreach ($sharedUserIds as $userId) {
            $teachers = Teacher::withoutGlobalScopes()
                ->where('user_id', $userId)
                ->orderBy('id')
                ->get();

            $originalUser = User::withoutGlobalScopes()->find($userId);
            if (! $originalUser || $teachers->count() < 2) {
                continue;
            }

            foreach ($teachers->skip(1) as $teacher) {
                $school = School::query()->find($teacher->school_id);
                $newEmail = $this->uniqueEmailForSchool($originalUser->email, $school?->slug ?? (string) $teacher->school_id);

                $newUser = User::withoutGlobalScopes()->create([
                    'school_id' => $teacher->school_id,
                    'name' => $originalUser->name,
                    'email' => $newEmail,
                    'password' => $originalUser->password,
                    'phone' => $originalUser->phone,
                    'status' => $originalUser->status,
                    'email_verified_at' => $originalUser->email_verified_at,
                ]);

                $newUser->syncRoles([RoleName::Teacher->value]);
                $teacher->forceFill(['user_id' => $newUser->id])->save();
            }

            $firstTeacher = $teachers->first();
            if ($firstTeacher && (int) $originalUser->school_id !== (int) $firstTeacher->school_id) {
                $originalUser->forceFill(['school_id' => $firstTeacher->school_id])->save();
            }
        }
    }

    protected function uniqueEmailForSchool(string $email, string $schoolKey): string
    {
        [$local, $domain] = array_pad(explode('@', strtolower(trim($email)), 2), 2, '');
        $domain = $domain !== '' ? $domain : 'school.local';
        $slug = Str::slug($schoolKey) ?: 'school';

        $candidate = "{$local}+{$slug}@{$domain}";
        $suffix = 1;

        while (User::withoutGlobalScopes()->whereRaw('LOWER(email) = ?', [$candidate])->exists()) {
            $candidate = "{$local}+{$slug}-{$suffix}@{$domain}";
            $suffix++;
        }

        return $candidate;
    }

    protected function hasUniqueIndex(string $table, string $column): bool
    {
        return collect(Schema::getIndexes($table))
            ->contains(fn (array $index) => ($index['unique'] ?? false) && in_array($column, $index['columns'] ?? [], true));
    }
};
