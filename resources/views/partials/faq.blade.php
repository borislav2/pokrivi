<div class="faq space-y-3">
    @foreach (\App\Support\Claims::faq() as $item)
        <details class="card group overflow-hidden">
            <summary class="flex items-center justify-between gap-4 p-5 font-extrabold">
                <span>{{ $item['q'] }}</span>
                <span class="faq-icon flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-soft p-1.5 text-brand">@include('partials.icon', ['name' => 'plus'])</span>
            </summary>
            <p class="px-5 pb-5 leading-relaxed text-muted">{!! \App\Support\Content::html($item['a']) !!}</p>
        </details>
    @endforeach
</div>
