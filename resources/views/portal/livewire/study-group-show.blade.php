<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <a href="{{ route('learn.study-groups') }}" class="mb-4 inline-flex text-sm text-orange-600 hover:underline">← All study groups</a>

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase text-orange-600">{{ $group->exam_focus ?? 'General' }} · {{ $group->visibility->label() }}</p>
                <h1 class="mt-1 text-2xl font-bold">{{ $group->name }}</h1>
                <p class="mt-2 text-sm text-slate-600">{{ $group->description }}</p>
                <p class="mt-2 text-xs text-slate-400">Owner: {{ $group->owner->name }} · {{ $group->capacityLabel() }}{{ $group->isUnlimited() ? ' (unlimited)' : '' }} · {{ $group->resources_count }} resources</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($isMember)
                <button wire:click="shareToCommunity" wire:confirm="Post a join link for this group to the community chat?" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Share to community</button>
                <button wire:click="copyShareLink" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Copy link</button>
                @endif
                @if(!$isMember && $group->isJoinable())
                <button wire:click="join" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white">Join group</button>
                @elseif($isMember && $membership->role->value !== 'owner')
                <button wire:click="leave" wire:confirm="Leave this group?" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Leave group</button>
                @endif
            </div>
        </div>
    </div>

    @if($isMember)
    <div class="mb-4 flex gap-2 border-b">
        <button wire:click="$set('tab', 'chat')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $tab === 'chat' ? 'border-orange-600 text-orange-700' : 'border-transparent text-slate-500' }}">Group chat</button>
        <button wire:click="$set('tab', 'library')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $tab === 'library' ? 'border-orange-600 text-orange-700' : 'border-transparent text-slate-500' }}">Resource library</button>
        <button wire:click="$set('tab', 'members')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $tab === 'members' ? 'border-orange-600 text-orange-700' : 'border-transparent text-slate-500' }}">Members</button>
        @if($canManage)
        <button wire:click="$set('tab', 'invite')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $tab === 'invite' ? 'border-orange-600 text-orange-700' : 'border-transparent text-slate-500' }}">Invite</button>
        <button wire:click="$set('tab', 'settings')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $tab === 'settings' ? 'border-orange-600 text-orange-700' : 'border-transparent text-slate-500' }}">Settings</button>
        @endif
    </div>

    @if($tab === 'library')
    <div class="mb-4 flex flex-wrap gap-2">
        <button wire:click="$set('resourceFilter', '')" class="rounded-full px-3 py-1 text-xs {{ $resourceFilter === '' ? 'bg-orange-600 text-white' : 'bg-slate-100' }}">All</button>
        @foreach($resourceTypes as $type)
        <button wire:click="$set('resourceFilter', '{{ $type->value }}')" class="rounded-full px-3 py-1 text-xs {{ $resourceFilter === $type->value ? 'bg-orange-600 text-white' : 'bg-slate-100' }}">{{ $type->label() }}</button>
        @endforeach
    </div>

    <div class="mb-8 grid gap-6 lg:grid-cols-2">
        <form wire:submit="saveNote" class="rounded-2xl border bg-white p-5">
            <h3 class="mb-3 font-semibold">Share a note</h3>
            <input wire:model="noteTitle" type="text" class="mb-2 w-full rounded-lg border-slate-300 text-sm" placeholder="Note title" required>
            <textarea wire:model="noteBody" rows="4" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Write your study note…" required></textarea>
            <button type="submit" class="mt-3 rounded-lg bg-orange-600 px-4 py-2 text-sm text-white">Share note</button>
        </form>

        <form wire:submit="uploadResource" class="rounded-2xl border bg-white p-5">
            <h3 class="mb-3 font-semibold">Upload file</h3>
            <p class="mb-2 text-xs text-slate-500">PDF, DOCX, PPT, images, videos — max {{ number_format($maxFileKb / 1024, 0) }} MB</p>
            <input wire:model="uploadFile" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mov" class="mb-2 w-full text-sm">
            <input wire:model="fileTitle" type="text" class="mb-2 w-full rounded-lg border-slate-300 text-sm" placeholder="Title (optional)">
            <textarea wire:model="fileDescription" rows="2" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Description (optional)"></textarea>
            <button type="submit" class="mt-3 rounded-lg bg-orange-600 px-4 py-2 text-sm text-white" wire:loading.attr="disabled">Upload</button>
        </form>
    </div>

    @if($viewNote)
    <div class="mb-6 rounded-2xl border border-orange-200 bg-orange-50 p-5">
        <div class="flex items-start justify-between">
            <h3 class="font-semibold">{{ $viewNote->title }}</h3>
            <button wire:click="$set('viewNoteUuid', null)" class="text-sm text-slate-500">Close</button>
        </div>
        <p class="mt-1 text-xs text-slate-500">by {{ $viewNote->uploader->name }} · {{ $viewNote->created_at->diffForHumans() }}</p>
        <div class="prose prose-sm mt-4 max-w-none">{!! nl2br(e($viewNote->body)) !!}</div>
    </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($resources as $resource)
        <div class="rounded-xl border bg-white p-4">
            <p class="text-lg">{{ $resource->resource_type->icon() }} <span class="text-xs font-medium uppercase text-slate-400">{{ $resource->resource_type->label() }}</span></p>
            <h4 class="mt-1 font-semibold">{{ $resource->title }}</h4>
            @if($resource->description)<p class="mt-1 text-xs text-slate-500">{{ Str::limit($resource->description, 80) }}</p>@endif
            <p class="mt-2 text-xs text-slate-400">{{ $resource->uploader->name }} · {{ $resource->created_at->diffForHumans() }}@if($resource->formattedSize()) · {{ $resource->formattedSize() }}@endif</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @if($resource->resource_type->value === 'note')
                <button wire:click="viewNote('{{ $resource->uuid }}')" class="text-sm text-orange-600 hover:underline">Read</button>
                @else
                <a href="{{ route('learn.study-groups.resources.download', $resource) }}" class="text-sm text-orange-600 hover:underline">Download</a>
                @endif
                @if($resource->user_id === auth('portal')->id() || $canManage)
                <button wire:click="deleteResource('{{ $resource->uuid }}')" wire:confirm="Delete this resource?" class="text-sm text-rose-600 hover:underline">Delete</button>
                @endif
            </div>
        </div>
        @empty
        <p class="col-span-full py-8 text-center text-slate-500">No resources yet. Share a note or upload a file.</p>
        @endforelse
    </div>
    @endif

    @if($tab === 'chat' && $chatConfig)
    <div
        x-data="portalGroupChat(@js($chatConfig))"
        class="rounded-2xl border border-slate-200 bg-white"
        wire:ignore
    >
        <div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3">
            <div>
                <h3 class="font-semibold">Group chat</h3>
                <p class="text-xs text-slate-500">Messages sync to all members · cached on this device for offline</p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span x-show="unreadCount > 0" class="rounded-full bg-rose-600 px-2 py-0.5 font-semibold text-white" x-text="unreadCount + ' unread'"></span>
                <span class="rounded-full px-2 py-0.5" :class="online ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'" x-text="online ? 'Online' : 'Offline'"></span>
                <span x-show="echoConnected" class="rounded-full bg-indigo-100 px-2 py-0.5 text-indigo-700">Live relay</span>
                <button type="button" @click="toggleMute()" class="rounded-full px-2 py-0.5 hover:bg-slate-100" :title="muted ? 'Unmute new-message sound' : 'Mute new-message sound'">
                    <span x-show="!muted">🔔</span>
                    <span x-show="muted">🔕</span>
                </button>
            </div>
        </div>

        <div class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
            <p class="font-semibold">⚠️ Safety disclaimer</p>
            <p class="mt-1">Group chats are a study-only feature to help students from different places prepare for their exams together. They are <strong>not</strong> for buying, selling, money transfers, or any activity that could lead to defrauding one another. Never share bank details, passwords, or payments here. Study safe.</p>
        </div>

        <div class="border-b bg-slate-50 px-4 py-2 text-xs text-slate-500">
            <strong>Privacy:</strong> Messages are shared with all members of this group and kept so everyone can read the full history. A copy is cached on your device for offline access.
        </div>

        <div x-show="loading" class="px-4 py-8 text-center text-sm text-slate-500">Loading local messages…</div>

        <div x-show="error" class="mx-4 mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700" x-text="error"></div>

        <div class="relative" x-show="!loading">
        <div
            x-ref="messageList"
            @scroll.debounce.150ms="onScroll()"
            class="flex max-h-[28rem] min-h-[16rem] flex-col gap-3 overflow-y-auto px-4 py-4"
        >
            <template x-if="messages.length === 0">
                <p class="py-8 text-center text-sm text-slate-400">No messages yet. Say hello!</p>
            </template>
            <template x-for="msg in messages" :key="msg.id">
                <div>
                <template x-if="msg.id === firstUnreadId">
                    <div data-unread-divider class="my-2 flex items-center gap-2 text-[10px] font-semibold uppercase tracking-wide text-rose-500">
                        <span class="h-px flex-1 bg-rose-200"></span>
                        <span x-text="(unreadCount ? unreadCount + ' ' : '') + 'new message' + (unreadCount === 1 ? '' : 's')"></span>
                        <span class="h-px flex-1 bg-rose-200"></span>
                    </div>
                </template>
                <div class="flex gap-2" :class="msg.isOwn ? 'flex-row-reverse' : ''">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                         :class="msg.isOwn ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-600'"
                         x-text="msg.senderInitials"></div>
                    <div class="max-w-[75%]">
                        <div class="flex items-baseline gap-2" :class="msg.isOwn ? 'flex-row-reverse' : ''">
                            <span class="text-xs font-medium text-slate-700" x-text="msg.senderName"></span>
                            <span class="text-[10px] text-slate-400" x-text="renderTime(msg.createdAt)"></span>
                        </div>
                        <div x-show="msg.body" class="mt-0.5 rounded-2xl px-3 py-2 text-sm"
                             :class="msg.isOwn ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-800'">
                            <span x-html="renderBody(msg.body)"></span>
                        </div>

                        <template x-if="msg.attachment">
                            <div class="mt-1" :class="msg.isOwn ? 'flex justify-end' : ''">
                                <div class="max-w-full overflow-hidden rounded-xl border border-slate-200 bg-white">
                                    <template x-if="msg.attachment.kind === 'image'">
                                        <a :href="msg.attachment.url" target="_blank" rel="noopener">
                                            <img :src="msg.attachment.url" :alt="msg.attachment.name" class="max-h-64 w-auto object-contain" loading="lazy">
                                        </a>
                                    </template>
                                    <template x-if="msg.attachment.kind === 'video'">
                                        <video :src="msg.attachment.url" controls preload="metadata" class="max-h-64 w-full bg-black"></video>
                                    </template>
                                    <template x-if="msg.attachment.kind === 'pdf'">
                                        <div>
                                            <iframe :src="msg.attachment.url" class="h-64 w-72 max-w-full border-b" loading="lazy"></iframe>
                                        </div>
                                    </template>

                                    <a :href="downloadUrl(msg.attachment)"
                                       class="flex items-center gap-2 px-3 py-2 text-xs text-slate-600 hover:bg-slate-50">
                                        <span class="text-base">
                                            <span x-show="msg.attachment.kind === 'image'">🖼️</span>
                                            <span x-show="msg.attachment.kind === 'video'">🎬</span>
                                            <span x-show="msg.attachment.kind === 'pdf'">📄</span>
                                            <span x-show="msg.attachment.kind === 'file'">📎</span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-medium text-slate-700" x-text="msg.attachment.name"></span>
                                            <span class="text-[10px] text-slate-400" x-text="formatBytes(msg.attachment.size) + ' · Download'"></span>
                                        </span>
                                    </a>
                                </div>
                            </div>
                        </template>

                        <p x-show="statusLabel(msg.status)" class="mt-0.5 text-[10px] text-slate-400" :class="msg.isOwn ? 'text-right' : ''" x-text="statusLabel(msg.status)"></p>
                    </div>
                </div>
                </div>
            </template>
        </div>

        <button type="button" x-show="!atBottom && unreadCount > 0"
                @click="scrollToBottom(); markRead()"
                class="absolute bottom-3 left-1/2 -translate-x-1/2 rounded-full bg-orange-600 px-4 py-1.5 text-xs font-semibold text-white shadow-lg hover:bg-orange-500"
                x-text="'↓ ' + unreadCount + ' new message' + (unreadCount === 1 ? '' : 's')"></button>
        </div>

        <form @submit.prevent="sendMessage()" class="border-t p-4">
            <input type="file" x-ref="fileInput" class="hidden" :accept="acceptTypes" @change="selectAttachment($event)">

            <div x-show="uploadingAttachment" class="mb-2 flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                <svg class="h-4 w-4 animate-spin text-orange-500" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                Uploading file…
            </div>

            <template x-if="pendingAttachment">
                <div class="mb-2 flex items-center gap-3 rounded-lg border border-orange-200 bg-orange-50 px-3 py-2">
                    <template x-if="pendingAttachment.kind === 'image'">
                        <img :src="pendingAttachment.url" class="h-12 w-12 rounded object-cover" alt="">
                    </template>
                    <template x-if="pendingAttachment.kind !== 'image'">
                        <span class="text-2xl">
                            <span x-show="pendingAttachment.kind === 'video'">🎬</span>
                            <span x-show="pendingAttachment.kind === 'pdf'">📄</span>
                            <span x-show="pendingAttachment.kind === 'file'">📎</span>
                        </span>
                    </template>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-700" x-text="pendingAttachment.name"></p>
                        <p class="text-[10px] text-slate-500" x-text="formatBytes(pendingAttachment.size) + ' · ready to send'"></p>
                    </div>
                    <button type="button" @click="removeAttachment()" class="rounded-full px-2 text-slate-400 hover:text-rose-500">✕</button>
                </div>
            </template>

            <div class="flex items-end gap-2">
                <button type="button" @click="$refs.fileInput.click()"
                        class="self-end rounded-xl border border-slate-300 px-3 py-2 text-lg text-slate-500 hover:bg-slate-50 disabled:opacity-50"
                        :disabled="sending || uploadingAttachment"
                        title="Attach a document, image, or video">📎</button>
                <textarea
                    x-model="draft"
                    x-ref="composer"
                    x-init="$nextTick(() => autosizeInput($refs.composer))"
                    @input="onDraftInput(); autosizeInput($refs.composer)"
                    rows="1"
                    class="flex-1 resize-none overflow-y-hidden rounded-xl border-slate-300 text-sm"
                    placeholder="Type a message or attach a file… (saved locally, relayed when online)"
                    :disabled="sending"
                ></textarea>
                <button type="submit" class="self-end rounded-xl bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-500 disabled:opacity-50" :disabled="sending || uploadingAttachment || (!draft.trim() && !pendingAttachment)">
                    Send
                </button>
            </div>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-400">
                <span x-text="`${messages.length} messages on this device · PDF, DOCX, PPT, images, video up to ${Math.round(maxFileKb / 1024)} MB`"></span>
                <button type="button" @click="showClearConfirm = true" class="text-rose-500 hover:underline">Clear local chat</button>
            </div>
        </form>

        <div x-show="showClearConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
                <h4 class="font-semibold">Clear local chat?</h4>
                <p class="mt-2 text-sm text-slate-500">This removes all messages stored on this device for this group. Other devices are unaffected. The server has no copy.</p>
                <div class="mt-4 flex gap-2">
                    <button type="button" @click="clearLocalChat()" class="rounded-lg bg-rose-600 px-4 py-2 text-sm text-white">Clear</button>
                    <button type="button" @click="showClearConfirm = false" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($tab === 'members')
    <div class="rounded-2xl border bg-white p-5">
        <ul class="divide-y">
            @foreach($group->members as $member)
            <li class="flex items-center justify-between py-3" wire:key="member-{{ $member->id }}">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-orange-100 text-sm font-bold text-orange-700">{{ $member->user->initials() }}</div>
                    <div>
                        <p class="font-medium">{{ $member->user->name }}</p>
                        <p class="text-xs text-slate-500">{{ $member->role->label() }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-400">Joined {{ $member->joined_at?->diffForHumans() }}</span>
                    @if($canManage && $member->role->value !== 'owner' && $member->user_id !== auth('portal')->id())
                    <button wire:click="removeMember({{ $member->id }})" wire:confirm="Remove {{ $member->user->name }} from the group?"
                            class="rounded-lg border border-rose-200 px-3 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Remove</button>
                    @endif
                </div>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($tab === 'settings' && $canManage)
    <form wire:submit="saveSettings" class="max-w-xl rounded-2xl border bg-white p-6">
        <h3 class="mb-4 text-lg font-semibold">Group settings</h3>
        <div class="space-y-4">
            <div>
                <label class="text-sm font-medium">Name</label>
                <input wire:model="settingsName" type="text" class="mt-1 w-full rounded-lg border-slate-300" required>
                @error('settingsName')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Description</label>
                <textarea wire:model="settingsDescription" rows="3" class="mt-1 w-full rounded-lg border-slate-300"></textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium">Focus</label>
                    <input wire:model="settingsExamFocus" type="text" class="mt-1 w-full rounded-lg border-slate-300" placeholder="e.g. JAMB">
                </div>
                <div>
                    <label class="text-sm font-medium">Visibility</label>
                    <select wire:model="settingsVisibility" class="mt-1 w-full rounded-lg border-slate-300">
                        <option value="public">Public</option>
                        <option value="private">Private</option>
                        <option value="invite_only">Invite only</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="text-sm font-medium">Member limit</label>
                <label class="mt-1 flex items-center gap-2 text-sm text-slate-600">
                    <input wire:model.live="settingsUnlimited" type="checkbox" class="rounded border-slate-300 text-orange-600">
                    Unlimited members
                </label>
                @if(! $settingsUnlimited)
                <input wire:model="settingsMaxMembers" type="number" min="2" max="5000" placeholder="e.g. 50" class="mt-2 w-full rounded-lg border-slate-300">
                @error('settingsMaxMembers')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-slate-400">Current members: {{ $group->members_count }}</p>
                @endif
            </div>
        </div>
        <button type="submit" class="mt-5 rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-500">Save settings</button>
    </form>
    @endif

    @if($tab === 'invite' && $canManage)
    <form wire:submit="invite" class="max-w-md rounded-2xl border bg-white p-5">
        <h3 class="mb-3 font-semibold">Invite a member</h3>
        <p class="mb-3 text-sm text-slate-500">Enter the portal email of the student you want to invite.</p>
        <input wire:model="inviteEmail" type="email" class="w-full rounded-lg border-slate-300" placeholder="student@example.com" required>
        <button type="submit" class="mt-3 rounded-lg bg-orange-600 px-4 py-2 text-sm text-white">Send invitation</button>
    </form>
    @endif

    @else
    <p class="rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-600">
        @if($group->visibility->value === 'public' && $group->isJoinable())
        Join this group to access the resource library and share materials.
        @elseif($group->visibility->value === 'invite_only')
        This group is invite-only. Ask the owner for an invitation.
        @else
        This is a private group. You need an invitation to join.
        @endif
    </p>
    @endif
</div>

@script
<script>
    $wire.on('copy-group-link', ({ url }) => {
        navigator.clipboard?.writeText(url);
        window.dispatchEvent(new CustomEvent('portal-toast', { detail: { message: 'Group link copied!' } }));
        alert('Group link copied to clipboard!');
    });
</script>
@endscript
