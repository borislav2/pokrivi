Ново запитване №{{ $inquiry->id }}

Телефон: {{ $inquiry->phone }}
Име: {{ $inquiry->name ?: '—' }}
Населено място: {{ $inquiry->location ?: '—' }}
Услуга: {{ $inquiry->service }}
Активен теч: {{ $inquiry->urgencyLabel() }}
Информация: {{ $inquiry->message ?: '—' }}
Получено: {{ $inquiry->created_at->timezone('Europe/Sofia')->format('d.m.Y H:i') }}
От страница: {{ $inquiry->source_page ?: '—' }}
@if (count($photoLinks))

Снимки (връзките са валидни {{ $ttl }} ч.):
@foreach ($photoLinks as $i => $link)
{{ $i + 1 }}. {{ $link }}
@endforeach
@endif
