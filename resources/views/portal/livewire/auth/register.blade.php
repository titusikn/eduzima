<div>
    <h2 class="text-2xl font-bold">Create your account</h2>
    <p class="mt-1 text-sm text-slate-500">Join the CBT Learning Portal — separate from school accounts</p>

    <form wire:submit="register" class="mt-8 space-y-4">
        <div>
            <label class="text-sm font-medium text-slate-300">Full name</label>
            <input wire:model="name" type="text" class="mt-1 w-full rounded-lg border-slate-700 bg-slate-900 px-3 py-2.5 text-white">
            @error('name')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="text-sm font-medium text-slate-300">Email</label>
            <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-700 bg-slate-900 px-3 py-2.5 text-white">
            @error('email')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="text-sm font-medium text-slate-300">Phone (optional)</label>
            <input wire:model="phone" type="tel" class="mt-1 w-full rounded-lg border-slate-700 bg-slate-900 px-3 py-2.5 text-white">
        </div>
        <div>
            <label class="text-sm font-medium text-slate-300">Preparing for</label>
            <select wire:model="target_exam" class="mt-1 w-full rounded-lg border-slate-700 bg-slate-900 px-3 py-2.5 text-white">
                <option value="jamb">JAMB</option>
                <option value="post_utme">Post-UTME</option>
                <option value="both">Both</option>
                <option value="other">Other exams</option>
            </select>
        </div>
        <div>
            <label class="text-sm font-medium text-slate-300">Password</label>
            <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-700 bg-slate-900 px-3 py-2.5 text-white">
            @error('password')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="text-sm font-medium text-slate-300">Confirm password</label>
            <input wire:model="password_confirmation" type="password" class="mt-1 w-full rounded-lg border-slate-700 bg-slate-900 px-3 py-2.5 text-white">
        </div>
        <button type="submit" class="w-full rounded-lg bg-emerald-600 py-2.5 font-semibold text-white hover:bg-emerald-500">Create account</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-400">
        Already registered? <a href="{{ route('learn.login') }}" class="font-medium text-emerald-400 hover:underline">Sign in</a>
    </p>
</div>
