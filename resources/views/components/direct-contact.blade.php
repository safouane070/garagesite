@props(['message' => null]) {{-- message: vast ingevuld WhatsApp-bericht, bv. over deze auto --}}

{{-- Naast een formulier: de snelle weg (bellen, appen) met de actuele openingsstatus. --}}
<aside aria-label="Direct contact" {{ $attributes }}>
    <div class="lg:sticky lg:top-28">
        <h2 class="font-display text-2xl font-bold text-cream">Liever meteen iemand spreken?</h2>
        <x-open-status class="mt-3" />
        <div class="mt-6 divide-y divide-hairline border-y border-hairline">
            @foreach ([
                ['phone', 'Bellen', config('brand.contact.phone'), 'tel:' . config('brand.contact.phone_href')],
                ['whatsapp', 'WhatsApp', 'Stuur een bericht', 'https://wa.me/' . config('brand.contact.whatsapp') . ($message ? '?text=' . rawurlencode($message) : '')],
                ['mail', 'Mailen', config('brand.contact.email'), 'mailto:' . config('brand.contact.email')],
            ] as [$icon, $label, $value, $url])
                <a href="{{ $url }}" @if ($icon === 'whatsapp') target="_blank" rel="noopener" @endif
                   class="group flex items-center gap-4 py-4 transition-colors duration-150 active:bg-cream/[0.04]">
                    <x-icon :name="$icon" class="h-5 w-5 shrink-0 {{ $icon === 'whatsapp' ? 'text-[#25D366]' : 'text-brass-400' }}" />
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm text-cream/60">{{ $label }}</span>
                        <span class="block truncate font-medium text-cream group-hover:text-brass-300">{{ $value }}</span>
                    </span>
                    <x-icon name="arrow-right" class="h-4 w-4 text-cream/40 transition-transform duration-200 ease-out group-hover:translate-x-0.5" />
                </a>
            @endforeach
        </div>
    </div>
</aside>
