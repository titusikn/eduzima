<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <a href="{{ route('learn.community') }}" class="mb-4 inline-flex text-sm text-indigo-600 hover:underline">← Back to feed</a>

    <article class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex items-start gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-full bg-indigo-100 font-bold text-indigo-700">{{ $post->author->initials() }}</div>
            <div class="flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium">{{ $post->category->label() }}</span>
                    <span class="text-xs text-slate-400">{{ $post->created_at->format('M j, Y · g:i A') }}</span>
                </div>
                <h1 class="mt-2 text-2xl font-bold">{{ $post->title }}</h1>
                <p class="mt-1 text-sm text-slate-500">by {{ $post->author->name }}</p>
                <div class="prose prose-sm mt-4 max-w-none text-slate-700">{!! nl2br(e($post->body)) !!}</div>
                <div class="mt-6 flex flex-wrap gap-3 text-sm">
                    <button wire:click="togglePostLike" class="{{ $postLiked ? 'text-rose-600' : 'text-slate-500' }}">{{ $postLiked ? '♥' : '♡' }} {{ $post->likes_count }} likes</button>
                    <button wire:click="share" class="text-slate-500 hover:text-indigo-600">Share ({{ $post->shares_count }})</button>
                    <button wire:click="$set('showReportForm', true)" class="text-slate-500 hover:text-rose-600">Report</button>
                </div>
            </div>
        </div>
    </article>

    @if($showReportForm)
    <form wire:submit="submitReport" class="mt-4 rounded-2xl border bg-white p-5">
        <h3 class="font-semibold">Report post</h3>
        <select wire:model="reportReason" class="mt-3 w-full rounded-lg border-slate-300">
            <option value="spam">Spam</option>
            <option value="harassment">Harassment</option>
            <option value="misinformation">Misinformation</option>
            <option value="other">Other</option>
        </select>
        <textarea wire:model="reportDetails" rows="3" class="mt-3 w-full rounded-lg border-slate-300" placeholder="Additional details (optional)"></textarea>
        <div class="mt-3 flex gap-2">
            <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm text-white">Submit report</button>
            <button type="button" wire:click="$set('showReportForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    @unless($post->is_locked)
    <form wire:submit="postComment" class="mt-6 rounded-2xl border bg-white p-5">
        <h3 class="mb-3 font-semibold">Add a comment</h3>
        <textarea wire:model="commentBody" rows="3" class="w-full rounded-lg border-slate-300" placeholder="Write your comment…" required></textarea>
        <button type="submit" class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Post comment</button>
    </form>
    @else
    <p class="mt-6 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">This post is locked — no new comments.</p>
    @endunless

    <div class="mt-8 space-y-6">
        <h3 class="font-semibold">{{ $post->comments_count }} comments</h3>
        @foreach($post->topLevelComments as $comment)
        <div class="rounded-xl border bg-white p-4">
            <div class="flex gap-3">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-bold">{{ $comment->author->initials() }}</div>
                <div class="flex-1">
                    <p class="text-sm font-medium">{{ $comment->author->name }} <span class="font-normal text-slate-400">· {{ $comment->created_at->diffForHumans() }}</span></p>
                    <p class="mt-1 text-sm text-slate-700">{!! nl2br(e($comment->body)) !!}</p>
                    <div class="mt-2 flex gap-3 text-xs">
                        <button wire:click="toggleCommentLike({{ $comment->id }})" class="{{ in_array($comment->id, $likedCommentIds) ? 'text-rose-600' : 'text-slate-500' }}">{{ in_array($comment->id, $likedCommentIds) ? '♥' : '♡' }} {{ $comment->likes_count }}</button>
                        <button wire:click="startReply({{ $comment->id }})" class="text-indigo-600">Reply</button>
                    </div>

                    @if($replyToId === $comment->id)
                    <form wire:submit="postReply" class="mt-3">
                        <textarea wire:model="replyBody" rows="2" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Write a reply…" required></textarea>
                        <div class="mt-2 flex gap-2">
                            <button type="submit" class="rounded bg-indigo-600 px-3 py-1 text-xs text-white">Reply</button>
                            <button type="button" wire:click="cancelReply" class="rounded border px-3 py-1 text-xs">Cancel</button>
                        </div>
                    </form>
                    @endif

                    @foreach($comment->replies as $reply)
                    <div class="mt-4 ml-4 border-l-2 border-slate-100 pl-4">
                        <p class="text-sm font-medium">{{ $reply->author->name }} <span class="font-normal text-slate-400">· {{ $reply->created_at->diffForHumans() }}</span></p>
                        <p class="mt-1 text-sm text-slate-700">{!! nl2br(e($reply->body)) !!}</p>
                        <button wire:click="toggleCommentLike({{ $reply->id }})" class="mt-1 text-xs {{ in_array($reply->id, $likedCommentIds) ? 'text-rose-600' : 'text-slate-500' }}">{{ in_array($reply->id, $likedCommentIds) ? '♥' : '♡' }} {{ $reply->likes_count }}</button>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>

@script
<script>
    $wire.on('copy-share-link', ({ url }) => {
        navigator.clipboard?.writeText(url);
        alert('Link copied to clipboard!');
    });
</script>
@endscript
