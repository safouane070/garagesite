@php $status = \App\Support\OpeningHours::status(); @endphp
<p {{ $attributes->merge(['class' => 'flex items-center gap-2.5 text-sm font-medium text-cream/85']) }}>
    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $status['open'] ? 'bg-[#25D366]' : 'bg-cream/40' }}" aria-hidden="true"></span>
    {{ $status['text'] }}
</p>
