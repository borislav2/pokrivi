    <section class="bg-navy-dark text-white">
        <div class="wrap py-12 md:py-16">
            @if (!empty($crumbs))
                <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm font-bold text-slate-300" aria-label="Пътека">
                    @foreach ($crumbs as [$cl, $cu])
                        @if ($cu)<a href="{{ $cu }}" class="hover:text-white">{{ $cl }}</a><span aria-hidden="true">/</span>@else<span class="text-white">{{ $cl }}</span>@endif
                    @endforeach
                </nav>
            @endif
            <p class="eyebrow eyebrow-light">{{ $eyebrow }}</p>
            <h1 class="mt-3 max-w-3xl text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl md:text-5xl">{{ $heading }}</h1>
            @isset($lead)<p class="mt-5 max-w-2xl text-lg leading-relaxed text-slate-200">{{ $lead }}</p>@endisset
        </div>
        <div class="h-1.5 bg-brand"></div>
    </section>
