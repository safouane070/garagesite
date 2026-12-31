@props(['title', 'intro' => null, 'image' => null, 'alt' => '', 'position' => 'center'])

{{-- Met een foto (eigen beeld van de zaak) loopt die door tot de rand van het scherm: naast de tekst
     op een groot scherm, erboven op een telefoon. Geen label boven de kop. --}}
@if ($image)
    <section class="relative overflow-hidden border-b border-hairline lg:flex lg:min-h-[36rem] lg:items-center">
        <div class="relative aspect-[16/11] sm:aspect-[2/1] lg:absolute lg:inset-y-0 lg:left-[46%] lg:right-0 lg:aspect-auto">
            <x-photo :src="$image" :alt="$alt" :position="$position" priority sizes="(min-width: 1024px) 54vw, 67vw"
                     class="h-full w-full object-cover" />
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink via-ink/10 to-transparent lg:bg-gradient-to-r lg:from-ink lg:via-ink/15 lg:to-transparent"></div>
        </div>
        <div class="container-x relative -mt-10 pb-12 sm:-mt-14 lg:mt-0 lg:py-20">
            {{-- 42vw: op een kleine laptop bleef de tekst anders niet van de foto af. --}}
            <div class="lg:max-w-[min(34rem,42vw)]">
                <h1 class="font-display text-4xl font-bold uppercase leading-[1.02] tracking-tight text-white [text-wrap:balance] sm:text-5xl xl:text-6xl">{{ $title }}</h1>
                @if ($intro)
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-cream/80">{{ $intro }}</p>
                @endif
                {{ $slot }}
            </div>
        </div>
    </section>
@else
    <section class="border-b border-hairline">
        <div class="container-x py-14 lg:py-20">
            <h1 class="max-w-3xl font-display text-4xl font-bold uppercase leading-[1.02] tracking-tight text-cream sm:text-5xl">{{ $title }}</h1>
            @if ($intro)
                <p class="mt-5 max-w-2xl text-lg leading-relaxed text-cream/70">{{ $intro }}</p>
            @endif
            {{ $slot }}
        </div>
    </section>
@endif
