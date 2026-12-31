{{-- priority: eerste kaart bovenaan de pagina (de grootste zichtbare foto, LCP) meteen laden.
     eager: ook op het eerste scherm; niet wachten tot de browser de pagina heeft ingedeeld. --}}
{{-- later: kaart voorbij de eerste pagina; de aanbodfilter (car-catalog.js) toont hem wanneer nodig. --}}
{{-- rail: in een swipe-strook (.car-rail) staat de foto ook op een telefoon boven de tekst. --}}
@props(['car', 'priority' => false, 'eager' => false, 'later' => false, 'rail' => false])

@php
    use App\Enums\CarStatus;
    $cover = $car->primaryImage;
    $isSold = $car->status === CarStatus::Sold;
@endphp

{{-- Geen kader: foto en tekst staan direct op de achtergrond. Een rij omkaderde kaarten
     (met een lijn erin en een pijl-vakje) maakte van elke sectie een raster van dozen.
     Telefoon: een rij (foto links, gegevens rechts), zoals Marktplaats/AutoScout: ±5 auto's
     per scherm i.p.v. 1. Vanaf sm de gewone kaart met de foto boven. --}}
<a href="{{ route('cars.show', $car) }}"
   data-car
   @if ($later) style="display:none" @endif
   data-name="{{ $car->searchText() }}"
   data-brand="{{ $car->brand }}"
   data-fuel="{{ $car->fuel_type }}"
   data-body="{{ $car->body_type }}"
   data-transmission="{{ $car->transmission }}"
   data-status="{{ $car->status->value }}"
   data-price="{{ (int) $car->price }}"
   data-year="{{ $car->year }}"
   data-mileage="{{ $car->mileage }}"
   data-featured="{{ $car->is_featured ? 1 : 0 }}"
   data-created="{{ optional($car->created_at)->timestamp ?? $car->id }}"
   @class([
       'group relative rounded-[4px] transition-transform duration-200 ease-premium active:scale-[0.98] focus-visible:ring-2 focus-visible:ring-offset-4 focus-visible:ring-offset-ink sm:block',
       $rail ? 'block' : 'grid grid-cols-[minmax(0,42%)_minmax(0,1fr)] items-center gap-x-3.5',
   ])>

    {{-- Foto. 5:3: zo breed zijn de dealerfoto's zonder hun balk (DealerSite::cropBanner); hele foto's leveren
         boven wat garagedeur in, niet de wielen. --}}
    <div class="relative aspect-[5/3] overflow-hidden rounded-[4px] bg-graphite-800">
        @if ($cover)
            {{-- Miniatuur; de browser pakt zelf de grote foto op een scherp scherm. 30vw (echt: ±38vw):
                 dan neemt een 3x-telefoon de 400 px-foto (ruim 2x scherpte) en niet de 640 px. --}}
            <img src="{{ $cover->thumbUrl() }}"
                 @if ($srcset = $cover->srcset(1024)) srcset="{{ $srcset }}" sizes="(min-width: 1280px) 400px, (min-width: 640px) 50vw, {{ $rail ? '50vw' : '30vw' }}" @endif
                 @if ($cover->width) width="{{ $cover->width }}" height="{{ $cover->height }}" @endif
                 alt="{{ $car->title() }} · {{ $car->year }}, {{ $car->color }}"
                 onerror="this.parentElement.classList.add('geen-foto'); this.remove()"
                 @if ($priority) fetchpriority="high" @elseif (! $eager) loading="lazy" @endif decoding="async"
                 class="photo-fx h-full w-full object-cover object-[50%_80%] group-hover:scale-[1.02] {{ $isSold ? 'opacity-60 saturate-[0.4]' : '' }}">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-cream/60">
                <x-icon name="car" class="h-8 w-8" />
                <span class="text-xs">Geen foto</span>
            </div>
        @endif

        {{-- Alleen een status tonen als die afwijkt: "Beschikbaar" op elke kaart zegt niets. --}}
        @if ($car->status !== CarStatus::Available)
            <div class="pointer-events-none absolute left-3 top-3">
                <x-status-badge :status="$car->status" class="backdrop-blur-md" />
            </div>
        @endif
    </div>

    <div @class(['min-w-0 sm:mt-3', 'mt-3' => $rail])>
        {{-- Merk/model + uitvoering --}}
        <div class="flex items-start justify-between gap-2">
            <h3 class="min-w-0 break-words font-display text-[1.05rem] font-semibold leading-tight text-cream sm:truncate">
                {{ $car->brand }} {{ $car->model }}
            </h3>
            @if ($car->isVatDeductible())
                <span class="shrink-0 rounded-[3px] border border-hairline px-1.5 text-xs font-medium leading-5 text-cream/80">BTW</span>
            @endif
        </div>
        <p class="mt-0.5 line-clamp-2 break-words text-sm leading-snug text-cream/70 sm:block sm:truncate">{{ $car->cleanVariant() ?: $car->body_type }}</p>

        {{-- Kernspecs waarop gekozen wordt. Twee korte regels: op één regel viel de brandstof vaak weg. --}}
        <p class="mt-1.5 text-sm text-cream/80 tabular sm:mt-2">
            <span class="block">{{ $car->year }} · {{ number_format($car->mileage, 0, ',', '.') }} km</span><span class="block">{{ $car->transmission }} · {{ $car->fuel_type }}</span>
        </p>

        {{-- Prijs + indicatief maandbedrag (zoals elke dealer in de regio het toont) --}}
        <div class="mt-1.5 flex flex-wrap items-baseline gap-x-3 gap-y-0.5 sm:mt-2.5 sm:gap-y-1">
            <span class="font-display text-lg font-bold tracking-tight text-white tabular sm:text-xl">{{ $car->formattedPrice() }}</span>
            @if (! $isSold && ($monthly = $car->monthlyFrom()))
                {{-- "Lease": financial lease is zakelijk; "of € x p/m" las als consumentenkrediet. --}}
                <span class="text-sm text-cream/60 tabular">Lease v.a. € {{ number_format($monthly, 0, ',', '.') }} p/m</span>
            @endif
        </div>
    </div>
</a>
