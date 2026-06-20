<x-auth-card title="Verify your email" subtitle="Check your inbox for the verification link">
    <p class="text-sm text-slate-300">
        Thanks for signing up! Before continuing, please verify your email address by clicking the link we sent to
        <strong class="text-white">{{ auth()->user()->email }}</strong>.
    </p>
    <form wire:submit.prevent="resend" class="mt-6">
        <button type="submit" class="w-full rounded-xl border border-slate-600 bg-slate-800 px-4 py-3 text-sm font-medium text-white hover:bg-slate-700">
            Resend verification email
        </button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="w-full text-sm text-slate-400 hover:text-white">Sign out</button>
    </form>
</x-auth-card>
