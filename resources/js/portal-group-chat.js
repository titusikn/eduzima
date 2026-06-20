import {
    clearGroupChat,
    clearPending,
    createMessage,
    escapeHtml,
    formatTime,
    getDraft,
    getMessages,
    getPendingMessages,
    getMeta,
    markPending,
    normalizeIncoming,
    pruneOldMessages,
    saveDraft,
    saveMessage,
    saveMeta,
    updateMessageStatus,
    upsertIncomingMessage,
} from './portal-group-chat-storage.js';

/**
 * Shared, gesture-unlocked AudioContext for notification beeps.
 *
 * Browsers suspend audio until the user interacts with the page, so a context
 * created during a background poll stays silent. We create one shared context
 * and resume it on the first user interaction, then reuse it for every beep.
 */
let sharedAudioCtx = null;

function getAudioCtx() {
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) {
        return null;
    }
    if (!sharedAudioCtx) {
        try {
            sharedAudioCtx = new Ctx();
        } catch {
            return null;
        }
    }
    return sharedAudioCtx;
}

function unlockAudio() {
    const ctx = getAudioCtx();
    if (ctx && ctx.state === 'suspended') {
        ctx.resume().catch(() => {});
    }
}

if (typeof document !== 'undefined') {
    ['pointerdown', 'keydown', 'touchstart', 'click'].forEach((event) => {
        document.addEventListener(event, unlockAudio, { capture: true, passive: true });
    });
}

function playNotificationBeep() {
    const ctx = getAudioCtx();
    if (!ctx) {
        return;
    }
    if (ctx.state === 'suspended') {
        ctx.resume().catch(() => {});
    }

    try {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, ctx.currentTime);
        osc.frequency.setValueAtTime(660, ctx.currentTime + 0.12);
        gain.gain.setValueAtTime(0.0001, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.22, ctx.currentTime + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.3);
        osc.start();
        osc.stop(ctx.currentTime + 0.32);
    } catch {
        // Best-effort; ignore audio failures.
    }
}

function registerPortalGroupChat() {
    window.Alpine.data('portalGroupChat', (config) => ({
        groupUuid: config.groupUuid,
        userUuid: config.userUuid,
        userName: config.userName,
        userInitials: config.userInitials,
        relayUrl: config.relayUrl,
        messagesUrl: config.messagesUrl,
        attachmentUploadUrl: config.attachmentUploadUrl,
        acceptTypes: config.acceptTypes ?? '',
        maxFileKb: config.maxFileKb ?? 20480,
        maxMessages: config.maxMessages ?? 5000,
        pollMs: config.pollMs ?? 4000,

        messages: [],
        draft: '',
        loading: true,
        sending: false,
        online: navigator.onLine,
        echoConnected: false,
        error: null,
        showClearConfirm: false,
        pendingAttachment: null,
        uploadingAttachment: false,
        lastSeq: 0,
        pollTimer: null,
        lastReadSeq: 0,
        dividerSeq: 0,
        unreadCount: 0,
        firstUnreadId: null,
        atBottom: true,
        muted: false,

        destroy() {
            if (this.channel && window.Echo) {
                window.Echo.leave(`portal.group.${this.groupUuid}`);
            }
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
            }
            if (this._visHandler) {
                document.removeEventListener('visibilitychange', this._visHandler);
            }
        },

        async init() {
            this.draft = getDraft(this.groupUuid);

            const meta = getMeta(this.groupUuid);
            this.lastReadSeq = meta.lastReadSeq ?? 0;
            this.dividerSeq = this.lastReadSeq;
            this.muted = !!meta.chatMuted;
            saveMeta(this.groupUuid, { lastOpenedAt: Date.now() });

            await this.loadMessages();
            this.computeUnread();
            await this.fetchMessages(true);
            await this.flushPending();
            this.subscribeEcho();
            this.startPolling();

            window.addEventListener('online', () => {
                this.online = true;
                this.flushPending();
                this.fetchMessages();
            });
            window.addEventListener('offline', () => {
                this.online = false;
            });

            // Mark read shortly after opening, once the chat is actually visible.
            this._visHandler = () => {
                if (!document.hidden) {
                    this.fetchMessages();
                }
            };
            document.addEventListener('visibilitychange', this._visHandler);

            setTimeout(() => {
                if (!document.hidden) {
                    this.markRead();
                }
            }, 2500);
        },

        startPolling() {
            this.pollTimer = setInterval(() => {
                // Keep polling even when the tab is backgrounded so other
                // devices ring in real time on every new message.
                if (this.online) {
                    this.fetchMessages();
                }
            }, this.pollMs);
        },

        computeUnread() {
            this.unreadCount = this.messages.reduce(
                (n, m) => n + ((!m.isOwn && (m.seq ?? 0) > this.lastReadSeq) ? 1 : 0),
                0,
            );
            const firstUnread = this.messages.find((m) => !m.isOwn && (m.seq ?? 0) > this.dividerSeq);
            this.firstUnreadId = firstUnread ? firstUnread.id : null;
        },

        markRead() {
            if (this.lastSeq > this.lastReadSeq) {
                this.lastReadSeq = this.lastSeq;
            }
            this.unreadCount = 0;
            saveMeta(this.groupUuid, { lastReadSeq: this.lastReadSeq, lastReadAt: Date.now() });
        },

        onScroll() {
            const el = this.$refs.messageList;
            if (!el) {
                return;
            }
            this.atBottom = el.scrollHeight - el.scrollTop - el.clientHeight < 60;
            if (this.atBottom) {
                this.markRead();
            }
        },

        toggleMute() {
            this.muted = !this.muted;
            saveMeta(this.groupUuid, { chatMuted: this.muted });
            if (!this.muted) {
                // Confirmation chime; the click also unlocks audio playback.
                playNotificationBeep();
            }
        },

        playBeep() {
            if (this.muted) {
                return;
            }
            playNotificationBeep();
        },

        scrollToUnread() {
            const el = this.$refs.messageList?.querySelector('[data-unread-divider]');
            if (el) {
                el.scrollIntoView({ block: 'start' });
            } else {
                this.scrollToBottom();
            }
        },

        startPolling() {
            this.pollTimer = setInterval(() => {
                // Keep polling even when the tab is backgrounded so other
                // devices ring in real time on every new message.
                if (this.online) {
                    this.fetchMessages();
                }
            }, this.pollMs);
        },

        async fetchMessages(initial = false) {
            if (!this.messagesUrl) {
                return;
            }

            try {
                const url = this.lastSeq
                    ? `${this.messagesUrl}?after=${this.lastSeq}`
                    : this.messagesUrl;

                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                const incoming = data.messages ?? [];
                let maxSeq = this.lastSeq;
                let fromOthers = false;

                for (const payload of incoming) {
                    if (payload.seq && payload.seq > maxSeq) {
                        maxSeq = payload.seq;
                    }
                    if (payload.sender_uuid !== this.userUuid) {
                        fromOthers = true;
                    }
                    const normalized = normalizeIncoming(payload);
                    normalized.isOwn = payload.sender_uuid === this.userUuid;
                    normalized.status = normalized.isOwn ? 'sent' : 'received';
                    await upsertIncomingMessage(normalized);
                }

                this.lastSeq = maxSeq;

                if (incoming.length) {
                    this.messages = await getMessages(this.groupUuid, { limit: 200 });
                    this.computeUnread();

                    if (initial) {
                        this.$nextTick(() => {
                            if (this.unreadCount > 0) {
                                this.scrollToUnread();
                            } else {
                                this.scrollToBottom();
                            }
                        });
                    } else if (fromOthers) {
                        this.playBeep();
                        if (this.atBottom && !document.hidden) {
                            this.$nextTick(() => {
                                this.scrollToBottom();
                                this.markRead();
                            });
                        }
                    }
                }
            } catch {
                // Transient network/poll errors are ignored; next tick retries.
            }
        },

        async loadMessages() {
            this.loading = true;
            try {
                this.messages = await getMessages(this.groupUuid, { limit: 200 });
                saveMeta(this.groupUuid, {
                    lastReadAt: Date.now(),
                    messageCount: this.messages.length,
                });
            } catch (e) {
                this.error = 'Could not load local messages.';
                console.error(e);
            } finally {
                this.loading = false;
            }
        },

        subscribeEcho() {
            if (!window.Echo) {
                return;
            }

            this.channel = window.Echo.private(`portal.group.${this.groupUuid}`);

            this.channel.listen('.chat.message', (payload) => {
                const message = payload.message;
                if (!message || message.sender_uuid === this.userUuid) {
                    return;
                }

                // The message is already persisted server-side before broadcast,
                // so fetching gives us a single, deduped path with beep + unread.
                this.fetchMessages();
            });

            this.echoConnected = true;
        },

        onDraftInput() {
            saveDraft(this.groupUuid, this.draft);
        },

        autosizeInput(el) {
            if (!el) {
                return;
            }
            const cs = getComputedStyle(el);
            const line = parseFloat(cs.lineHeight) || 20;
            const pad = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
            const border = (parseFloat(cs.borderTopWidth) || 0) + (parseFloat(cs.borderBottomWidth) || 0);
            // Grow up to five rows, then let the textarea scroll internally.
            const max = (line * 5) + pad + border;
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, max) + 'px';
            el.style.overflowY = el.scrollHeight > max ? 'auto' : 'hidden';
        },

        async selectAttachment(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file) {
                return;
            }

            if (file.size > this.maxFileKb * 1024) {
                this.error = `File is too large. Max ${Math.round(this.maxFileKb / 1024)} MB.`;
                return;
            }

            this.uploadingAttachment = true;
            this.error = null;

            try {
                const form = new FormData();
                form.append('file', file);

                const response = await fetch(this.attachmentUploadUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: form,
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.attachment) {
                    throw new Error(data.message ?? 'Upload failed.');
                }

                this.pendingAttachment = data.attachment;
            } catch (e) {
                this.error = e.message ?? 'Could not upload the file.';
                console.error(e);
            } finally {
                this.uploadingAttachment = false;
            }
        },

        removeAttachment() {
            this.pendingAttachment = null;
        },

        async sendMessage() {
            const body = this.draft.trim();
            const attachment = this.pendingAttachment;

            if ((!body && !attachment) || this.sending || this.uploadingAttachment) {
                return;
            }

            this.sending = true;
            this.error = null;

            const message = createMessage({
                groupUuid: this.groupUuid,
                body,
                senderUuid: this.userUuid,
                senderName: this.userName,
                senderInitials: this.userInitials,
                isOwn: true,
                attachment,
            });

            message._isNew = true;
            message.status = this.online ? 'pending' : 'queued';

            try {
                await saveMessage(message);
                this.messages = [...this.messages, message];
                this.draft = '';
                this.pendingAttachment = null;
                saveDraft(this.groupUuid, '');
                this.$nextTick(() => {
                    this.scrollToBottom();
                    this.autosizeInput(this.$refs.composer);
                });

                if (this.online) {
                    await this.relayMessage(message);
                } else {
                    await markPending(this.groupUuid, message.id);
                    message.status = 'queued';
                    await saveMessage({ ...message, _isNew: false });
                }

                this.atBottom = true;
                this.markRead();
                await pruneOldMessages(this.groupUuid, this.maxMessages);
            } catch (e) {
                this.error = 'Failed to send message locally.';
                console.error(e);
            } finally {
                this.sending = false;
            }
        },

        async relayMessage(message) {
            try {
                const response = await fetch(this.relayUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: JSON.stringify({
                        id: message.id,
                        body: message.body,
                        attachment: message.attachment ?? null,
                        client_timestamp: message.clientTimestamp,
                    }),
                });

                if (!response.ok) {
                    throw new Error('Relay failed');
                }

                const data = await response.json().catch(() => ({}));
                if (data.message?.seq && data.message.seq > this.lastSeq) {
                    this.lastSeq = data.message.seq;
                }

                await updateMessageStatus(message.id, 'sent');
                await clearPending(this.groupUuid, message.id);
                this.messages = await getMessages(this.groupUuid, { limit: 200 });
            } catch {
                message.status = 'queued';
                await markPending(this.groupUuid, message.id);
                await saveMessage({ ...message, _isNew: false, status: 'queued' });
                this.messages = await getMessages(this.groupUuid, { limit: 200 });
            }
        },

        async flushPending() {
            if (!this.online) {
                return;
            }

            const pending = await getPendingMessages(this.groupUuid);
            for (const message of pending) {
                await this.relayMessage(message);
            }
        },

        async clearLocalChat() {
            await clearGroupChat(this.groupUuid);
            this.messages = [];
            this.draft = '';
            this.showClearConfirm = false;
            saveMeta(this.groupUuid, { messageCount: 0, lastReadAt: Date.now() });
        },

        scrollToBottom() {
            const el = this.$refs.messageList;
            if (el) {
                el.scrollTop = el.scrollHeight;
            }
        },

        statusLabel(status) {
            return {
                pending: 'Sending…',
                queued: 'Offline — queued',
                sent: '',
                received: '',
                failed: 'Failed',
            }[status] ?? '';
        },

        renderBody(body) {
            return escapeHtml(body).replace(/\n/g, '<br>');
        },

        renderTime(timestamp) {
            return formatTime(timestamp);
        },

        downloadUrl(attachment) {
            if (!attachment?.url) {
                return '#';
            }
            return attachment.url + (attachment.url.includes('?') ? '&' : '?') + 'download=1';
        },

        formatBytes(size) {
            if (!size && size !== 0) {
                return '';
            }
            const units = ['B', 'KB', 'MB', 'GB'];
            let value = Number(size);
            let i = 0;
            while (value >= 1024 && i < units.length - 1) {
                value /= 1024;
                i++;
            }
            return `${Math.round(value * 10) / 10} ${units[i]}`;
        },

        storageInfo() {
            const meta = getMeta(this.groupUuid);
            return {
                count: this.messages.length,
                cached: meta.messageCount ?? this.messages.length,
                storage: 'IndexedDB + localStorage',
            };
        },
    }));
}

document.addEventListener('alpine:init', registerPortalGroupChat);

// Export for testing
export { registerPortalGroupChat };
