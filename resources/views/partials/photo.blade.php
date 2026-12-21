@php
    // Responsive photo: WebP srcset (public/images/w, manifest in config/images.php) with the JPG as fallback.
    $cat = explode('-', $key)[0];
    $manifest = config("images.$key");
    [$w, $h] = $manifest ? [$manifest[0], $manifest[1]] : (config("gallery.$cat.images.$key") ?? [640, 480]);
    $widths = $manifest[2] ?? [];
    $srcset = collect($widths)->map(fn ($x) => asset("images/w/$key-$x.webp")." {$x}w")->implode(', ');
    $fallback = asset('images/'.$key.'.jpg');
    $priority = $priority ?? false;
    $eager = $priority || ($eager ?? false);
@endphp
<picture>
    @if ($srcset)
        <source type="image/webp" srcset="{{ $srcset }}" sizes="{{ $sizes ?? '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw' }}">
    @endif
    <img src="{{ $fallback }}" width="{{ $w }}" height="{{ $h }}" alt="{{ $alt ?? \App\Support\Content::alt($key) }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if ($priority) fetchpriority="high" @endif class="{{ $class ?? 'h-full w-full object-cover' }}">
</picture>
