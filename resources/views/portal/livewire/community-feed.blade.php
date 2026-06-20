<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold">Community chat</h2>
            <p class="mt-1 text-sm text-slate-500">One general room for all students — every message here is visible to everyone</p>
        </div>
        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-2.5">
            <span class="text-sm font-medium text-slate-700">Allow community messages</span>
            <button type="button" wire:click="toggleChat" role="switch" :aria-checked="@js($chatEnabled)"
                    class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition {{ $chatEnabled ? 'bg-emerald-600' : 'bg-slate-300' }}">
                <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $chatEnabled ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
            </button>
        </label>
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
        <span class="mt-0.5 shrink-0 text-lg">⚠️</span>
        <p class="text-sm leading-relaxed text-amber-800">
            <span class="font-semibold">Safety first:</span> Group chats are a study-only feature to help students from different places prepare for their exams together. They are <span class="font-semibold">not</span> for buying, selling, money transfers, or any activity that could lead to defrauding one another. Never share bank details, passwords, or payments here. Study safe.
        </p>
    </div>

    @if(! $chatEnabled)
    <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-2xl">🔕</div>
        <h3 class="mt-4 text-lg font-semibold">Community messages are turned off</h3>
        <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">You won't see or receive messages from the community chat. Turn it back on anytime using the toggle above.</p>
        <button wire:click="toggleChat" class="mt-4 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Enable community messages</button>
    </div>
    @else
    <div class="flex h-[calc(100vh-16rem)] min-h-[28rem] flex-col rounded-2xl border border-slate-200 bg-white"
         x-data="{
            scrollDown() { this.$nextTick(() => { const b = this.$refs.box; if (b) b.scrollTop = b.scrollHeight; }); },
            playPing() {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    if (!this._audioCtx) this._audioCtx = new Ctx();
                    const ctx = this._audioCtx;
                    if (ctx.state === 'suspended') ctx.resume();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(880, ctx.currentTime);
                    osc.frequency.setValueAtTime(1175, ctx.currentTime + 0.12);
                    gain.gain.setValueAtTime(0.0001, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.25, ctx.currentTime + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.35);
                    osc.start(ctx.currentTime);
                    osc.stop(ctx.currentTime + 0.36);
                } catch (e) {}
            }
         }"
         x-init="scrollDown()"
         @community-message-sent.window="scrollDown()"
         @community-new-message.window="playPing(); scrollDown()"
         wire:poll.5s.keep-alive="pollMessages">
        <div x-ref="box" class="flex-1 space-y-4 overflow-y-auto px-4 py-5 sm:px-6">
            @forelse($messages as $message)
            @php $isOwn = $message->user_id === auth('portal')->id(); @endphp
            <div class="flex gap-2 {{ $isOwn ? 'flex-row-reverse' : '' }}" wire:key="msg-{{ $message->uuid }}">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $isOwn ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">
                    {{ $message->author->initials() }}
                </div>
                <div class="max-w-[78%] {{ $isOwn ? 'items-end text-right' : '' }}">
                    <div class="flex items-baseline gap-2 {{ $isOwn ? 'flex-row-reverse' : '' }}">
                        <span class="text-xs font-semibold text-slate-700">{{ $isOwn ? 'You' : $message->author->name }}</span>
                        <span class="text-[10px] text-slate-400">{{ $message->created_at->diffForHumans() }}</span>
                    </div>

                    @if($message->isGroupShare())
                    <div class="mt-1 inline-block rounded-2xl border border-orange-200 bg-orange-50 p-3 text-left">
                        <p class="text-sm text-slate-700">{{ $message->body }}</p>
                        <div class="mt-2 rounded-xl bg-white p-3 ring-1 ring-orange-100">
                            <p class="text-xs font-medium uppercase text-orange-600">{{ $message->meta['group_focus'] ?? 'Study group' }}</p>
                            <p class="font-semibold text-slate-800">{{ $message->meta['group_name'] ?? 'Study group' }}</p>
                            <a href="{{ $message->meta['group_url'] ?? route('learn.study-groups') }}"
                               class="mt-2 inline-block rounded-lg bg-orange-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-orange-500">
                                View &amp; join group →
                            </a>
                        </div>
                    </div>
                    @else
                    <div class="mt-1 inline-block whitespace-pre-wrap rounded-2xl px-3 py-2 text-left text-sm {{ $isOwn ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-800' }}">
                        {{ $message->body }}
                    </div>
                    @endif

                    @if($isOwn || $canModerate)
                    <div>
                        <button wire:click="deleteMessage('{{ $message->uuid }}')" wire:confirm="Delete this message?"
                                class="mt-1 text-[10px] text-slate-400 hover:text-rose-600">Delete</button>
                    </div>
                    @endif
                </div>
            </div>
            @empty
            <p class="py-16 text-center text-sm text-slate-400">No messages yet. Start the conversation!</p>
            @endforelse
        </div>

        <form wire:ignore
              x-data="{
                  msg: '',
                  sending: false,
                  autosize() {
                      const el = this.$refs.input;
                      if (! el) return;
                      const cs = getComputedStyle(el);
                      const line = parseFloat(cs.lineHeight) || 20;
                      const pad = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
                      const border = (parseFloat(cs.borderTopWidth) || 0) + (parseFloat(cs.borderBottomWidth) || 0);
                      const max = (line * 5) + pad + border;
                      el.style.height = 'auto';
                      el.style.height = Math.min(el.scrollHeight, max) + 'px';
                      el.style.overflowY = el.scrollHeight > max ? 'auto' : 'hidden';
                  },
                  async submit() {
                      if (! this.msg.trim() || this.sending) return;
                      this.sending = true;
                      try {
                          await $wire.send(this.msg);
                          this.msg = '';
                      } finally {
                          this.sending = false;
                          this.$nextTick(() => this.autosize());
                      }
                  }
              }"
              x-init="$nextTick(() => autosize())"
              @submit.prevent="submit()"
              class="border-t border-slate-200 p-3 sm:p-4">
            <div class="flex items-end gap-2">
                <textarea x-ref="input" x-model="msg" rows="1" maxlength="5000"
                          class="flex-1 resize-none overflow-y-hidden rounded-xl border-slate-300 text-sm focus:border-indigo-400 focus:ring-indigo-400 disabled:opacity-60"
                          placeholder="Message the community…"
                          :disabled="sending"
                          @input="autosize()"
                          @keydown.enter.exact.prevent="submit()"></textarea>
                <button type="submit" :disabled="sending || ! msg.trim()"
                        class="shrink-0 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50">
                    Send
                </button>
            </div>
        </form>
    </div>
    @endif
</div>
