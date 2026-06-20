/**
 * Device-local study group chat storage.
 *
 * - IndexedDB: primary message store (fast, offline, high capacity)
 * - localStorage: drafts, read receipts, pending queue, metadata cache
 *
 * Server never receives permanent message storage — relay is ephemeral only.
 */

const DB_NAME = 'cbt_portal_group_chat';
const DB_VERSION = 1;
const STORE = 'messages';
const META_PREFIX = 'portal_chat_meta_';
const DRAFT_PREFIX = 'portal_chat_draft_';
const PENDING_PREFIX = 'portal_chat_pending_';

let dbPromise = null;

function openDb() {
    if (dbPromise) {
        return dbPromise;
    }

    dbPromise = new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onupgradeneeded = (event) => {
            const db = event.target.result;
            if (!db.objectStoreNames.contains(STORE)) {
                const store = db.createObjectStore(STORE, { keyPath: 'id' });
                store.createIndex('groupUuid', 'groupUuid', { unique: false });
                store.createIndex('groupUuid_createdAt', ['groupUuid', 'createdAt'], { unique: false });
                store.createIndex('status', 'status', { unique: false });
            }
        };

        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });

    return dbPromise;
}

function metaKey(groupUuid) {
    return `${META_PREFIX}${groupUuid}`;
}

function draftKey(groupUuid) {
    return `${DRAFT_PREFIX}${groupUuid}`;
}

function pendingKey(groupUuid) {
    return `${PENDING_PREFIX}${groupUuid}`;
}

export function getMeta(groupUuid) {
    try {
        const raw = localStorage.getItem(metaKey(groupUuid));
        return raw ? JSON.parse(raw) : { lastReadAt: null, messageCount: 0, lastOpenedAt: null };
    } catch {
        return { lastReadAt: null, messageCount: 0, lastOpenedAt: null };
    }
}

export function saveMeta(groupUuid, meta) {
    localStorage.setItem(metaKey(groupUuid), JSON.stringify({
        ...getMeta(groupUuid),
        ...meta,
        updatedAt: Date.now(),
    }));
}

export function getDraft(groupUuid) {
    return localStorage.getItem(draftKey(groupUuid)) ?? '';
}

export function saveDraft(groupUuid, text) {
    if (text) {
        localStorage.setItem(draftKey(groupUuid), text);
    } else {
        localStorage.removeItem(draftKey(groupUuid));
    }
}

function getPendingIds(groupUuid) {
    try {
        const raw = localStorage.getItem(pendingKey(groupUuid));
        return raw ? JSON.parse(raw) : [];
    } catch {
        return [];
    }
}

function setPendingIds(groupUuid, ids) {
    if (ids.length === 0) {
        localStorage.removeItem(pendingKey(groupUuid));
    } else {
        localStorage.setItem(pendingKey(groupUuid), JSON.stringify(ids));
    }
}

function tx(storeName, mode = 'readonly') {
    return openDb().then((db) => {
        const transaction = db.transaction(storeName, mode);
        return transaction.objectStore(storeName);
    });
}

export async function getMessages(groupUuid, { limit = 100, before = null } = {}) {
    const store = await tx(STORE, 'readonly');

    return new Promise((resolve, reject) => {
        const index = store.index('groupUuid_createdAt');
        const range = before
            ? IDBKeyRange.bound([groupUuid, 0], [groupUuid, before], false, true)
            : IDBKeyRange.bound([groupUuid, 0], [groupUuid, Date.now() + 86400000]);

        const results = [];
        const request = index.openCursor(range, 'prev');

        request.onsuccess = (event) => {
            const cursor = event.target.result;
            if (cursor && results.length < limit) {
                results.push(cursor.value);
                cursor.continue();
            } else {
                resolve(results.reverse());
            }
        };

        request.onerror = () => reject(request.error);
    });
}

export async function getMessageById(id) {
    const store = await tx(STORE, 'readonly');

    return new Promise((resolve, reject) => {
        const request = store.get(id);
        request.onsuccess = () => resolve(request.result ?? null);
        request.onerror = () => reject(request.error);
    });
}

export async function saveMessage(message) {
    const store = await tx(STORE, 'readwrite');

    return new Promise((resolve, reject) => {
        const request = store.put(message);
        request.onsuccess = () => {
            const meta = getMeta(message.groupUuid);
            saveMeta(message.groupUuid, {
                messageCount: (meta.messageCount ?? 0) + (message._isNew ? 1 : 0),
                lastMessageAt: message.createdAt,
            });
            resolve(message);
        };
        request.onerror = () => reject(request.error);
    });
}

export async function upsertIncomingMessage(message) {
    const existing = await getMessageById(message.id);
    if (existing) {
        return existing;
    }

    return saveMessage({ ...message, _isNew: true });
}

export async function updateMessageStatus(id, status) {
    const existing = await getMessageById(id);
    if (!existing) {
        return null;
    }

    return saveMessage({ ...existing, status, _isNew: false });
}

export async function markPending(groupUuid, messageId) {
    const ids = getPendingIds(groupUuid);
    if (!ids.includes(messageId)) {
        setPendingIds(groupUuid, [...ids, messageId]);
    }
}

export async function clearPending(groupUuid, messageId) {
    setPendingIds(groupUuid, getPendingIds(groupUuid).filter((id) => id !== messageId));
}

export async function getPendingMessages(groupUuid) {
    const ids = getPendingIds(groupUuid);
    const messages = await Promise.all(ids.map((id) => getMessageById(id)));
    return messages.filter(Boolean);
}

export async function pruneOldMessages(groupUuid, maxMessages = 5000) {
    const all = await getMessages(groupUuid, { limit: maxMessages + 500 });
    if (all.length <= maxMessages) {
        return;
    }

    const toDelete = all.slice(0, all.length - maxMessages);
    const store = await tx(STORE, 'readwrite');

    await Promise.all(toDelete.map((msg) => new Promise((resolve, reject) => {
        const request = store.delete(msg.id);
        request.onsuccess = () => resolve();
        request.onerror = () => reject(request.error);
    })));

    saveMeta(groupUuid, { messageCount: maxMessages });
}

export async function clearGroupChat(groupUuid) {
    const store = await tx(STORE, 'readwrite');
    const messages = await getMessages(groupUuid, { limit: 10000 });

    await Promise.all(messages.map((msg) => new Promise((resolve, reject) => {
        const request = store.delete(msg.id);
        request.onsuccess = () => resolve();
        request.onerror = () => reject(request.error);
    })));

    localStorage.removeItem(metaKey(groupUuid));
    localStorage.removeItem(draftKey(groupUuid));
    localStorage.removeItem(pendingKey(groupUuid));
}

export function plainAttachment(attachment) {
    if (!attachment) {
        return null;
    }

    // IndexedDB's structured clone cannot store Alpine/reactive proxies, so we
    // copy only the primitive metadata into a clean, cloneable object.
    return {
        name: attachment.name ?? '',
        file: attachment.file ?? null,
        url: attachment.url ?? '',
        mime: attachment.mime ?? null,
        size: attachment.size ?? null,
        kind: attachment.kind ?? 'file',
        ext: attachment.ext ?? null,
    };
}

export function createMessage({ groupUuid, body, senderUuid, senderName, senderInitials, isOwn = true, attachment = null }) {
    const now = Date.now();
    return {
        id: crypto.randomUUID(),
        groupUuid,
        body: (body ?? '').trim(),
        attachment: plainAttachment(attachment),
        senderUuid,
        senderName,
        senderInitials,
        isOwn,
        createdAt: now,
        clientTimestamp: now,
        status: 'pending',
    };
}

export function normalizeIncoming(payload) {
    return {
        id: payload.id,
        seq: payload.seq ?? null,
        groupUuid: payload.group_uuid,
        body: payload.body ?? '',
        attachment: plainAttachment(payload.attachment),
        senderUuid: payload.sender_uuid,
        senderName: payload.sender_name,
        senderInitials: payload.sender_initials,
        isOwn: false,
        createdAt: payload.client_timestamp ?? Date.parse(payload.created_at),
        clientTimestamp: payload.client_timestamp ?? Date.parse(payload.created_at),
        status: 'received',
    };
}

export function formatTime(timestamp) {
    return new Intl.DateTimeFormat(undefined, {
        hour: '2-digit',
        minute: '2-digit',
        day: 'numeric',
        month: 'short',
    }).format(new Date(timestamp));
}

export function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
