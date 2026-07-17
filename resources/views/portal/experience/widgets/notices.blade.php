@php
    $renderer = app(\App\Domains\Portal\PortalBlockRenderer::class);
@endphp

<div class="{{ $renderer->cardClasses($block['style']) }} p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-slate-900">Announcements</h2>
        <span class="text-xs text-slate-500">{{ $notices->count() }} active</span>
    </div>

    @if ($notices->isEmpty())
        <p class="text-sm text-slate-500">No announcements at this time.</p>
    @else
        <div class="space-y-3">
            @foreach ($notices as $notice)
                <article class="rounded-xl border border-slate-100 bg-slate-50/80 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-medium text-slate-900">{{ $notice->title }}</h3>
                            <p class="text-sm text-slate-600 mt-1 line-clamp-3">{{ Str::limit(strip_tags($notice->content), 180) }}</p>
                        </div>
                        <span class="shrink-0 text-xs px-2 py-1 rounded-full {{ $renderer->priorityBadgeClass($notice->priority) }}">
                            {{ ucfirst($notice->priority) }}
                        </span>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
