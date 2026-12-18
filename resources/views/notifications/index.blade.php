<x-dynamic-component :component="'layouts.'.$layout" title="Notifikasi">
    <div class="{{ $layout === 'public' ? 'mx-auto max-w-3xl px-4 py-8 sm:px-6' : '' }}">
        <div class="flex items-center justify-between gap-3"><h1 class="text-3xl">Notifikasi</h1>
            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-outline btn-sm">Tandai semua dibaca</button></form></div>
        <ul class="mt-5 space-y-2">
            @forelse($items as $n)
                <li><a href="{{ route('notifications.read', $n->id) }}" @class(['card flex items-start gap-3 p-4 hover:bg-mint-50', 'ring-2 ring-accent-400/60' => is_null($n->read_at)])>
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-mint-100 text-forest-700"><x-icon :name="$n->data['icon'] ?? 'bell'" class="size-5"/></span>
                    <span class="min-w-0 flex-1"><span class="block font-bold">{{ $n->data['title'] ?? '' }}</span><span class="block text-sm text-ink-600">{{ $n->data['body'] ?? '' }}</span><time class="text-xs text-ink-600">{{ $n->created_at->diffForHumans() }}</time></span></a></li>
            @empty<li><x-empty-state icon="bell" title="Belum ada notifikasi" text="Kabar terbaru tentang lamaran, pembayaran, dan hasil kerja muncul di sini."/></li>@endforelse
        </ul>{{ $items->links() }}
    </div>
</x-dynamic-component>
