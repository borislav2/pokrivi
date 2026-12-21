<!DOCTYPE html>
<html lang="bg"><head><meta charset="utf-8"></head>
<body style="font-family:Arial,Helvetica,sans-serif;color:#1c1714;line-height:1.5">
<h2 style="margin:0 0 12px">Ново запитване №{{ $inquiry->id }}</h2>
<table cellpadding="6" style="border-collapse:collapse">
    <tr><td><b>Телефон</b></td><td><a href="tel:{{ preg_replace('/[^0-9+]/', '', $inquiry->phone) }}">{{ $inquiry->phone }}</a></td></tr>
    <tr><td><b>Име</b></td><td>{{ $inquiry->name ?: '—' }}</td></tr>
    <tr><td><b>Населено място</b></td><td>{{ $inquiry->location ?: '—' }}</td></tr>
    <tr><td><b>Услуга</b></td><td>{{ $inquiry->service }}</td></tr>
    <tr><td><b>Активен теч</b></td><td>{{ $inquiry->urgencyLabel() }}</td></tr>
    <tr><td valign="top"><b>Информация</b></td><td>{!! nl2br(e($inquiry->message ?: '—')) !!}</td></tr>
    <tr><td><b>Получено</b></td><td>{{ $inquiry->created_at->timezone('Europe/Sofia')->format('d.m.Y H:i') }}</td></tr>
    <tr><td><b>От страница</b></td><td>{{ $inquiry->source_page ?: '—' }}</td></tr>
</table>
@if (count($photoLinks))
    <h3 style="margin:16px 0 6px">Снимки ({{ count($photoLinks) }})</h3>
    <p style="margin:0 0 6px;color:#555">Връзките са валидни {{ $ttl }} ч. Запитването остава запазено и след това.</p>
    <ul>@foreach ($photoLinks as $i => $link)<li><a href="{{ $link }}">Снимка {{ $i + 1 }}</a></li>@endforeach</ul>
@endif
</body></html>
