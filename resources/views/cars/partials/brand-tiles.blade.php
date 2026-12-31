{{-- Merken met foto en aantal; het grootste merk krijgt de grote tegel. Wordt bewaard door App\Support\StockCache. --}}
@foreach ($brands as $brand => $cars)
    @php $cover = $cars->first()->primaryImage; @endphp
    <a href="{{ route('cars.index', ['brand' => $brand]) }}"
       @class([
           'group relative flex aspect-[4/3] items-end overflow-hidden rounded-[4px] bg-graphite-800 transition-transform duration-200 ease-premium active:scale-[0.98]',
           'col-span-2' => $loop->first,
           'lg:row-span-2 lg:aspect-auto' => $loop->first && $loop->count > 2, // hoogte komt van de tegels ernaast
           'lg:col-span-2' => $loop->count === 2 || ($loop->count === 3 && ! $loop->first) || ($loop->count === 4 && $loop->index === 1),
           'lg:aspect-[8/3]' => ! $loop->first && ($loop->count === 3 || ($loop->count === 4 && $loop->index === 1)),
           // Telefoon: twee naast elkaar onder de grote; blijft er één over, dan vult die de rij.
           'max-lg:col-span-2 max-lg:aspect-[8/3]' => $loop->last && $loop->count % 2 === 0,
       ])>
        @if ($cover)
            <img src="{{ $cover->thumbUrl() }}" @if ($srcset = $cover->srcset(1024)) srcset="{{ $srcset }}" sizes="{{ $loop->first ? '(min-width: 1024px) 50vw, 67vw' : '(min-width: 1024px) 25vw, 33vw' }}" @endif
                 onerror="this.remove()"
                 alt="" loading="lazy" decoding="async"
                 class="absolute inset-0 h-full w-full object-cover object-[50%_65%] transition-transform duration-300 ease-premium motion-reduce:transition-none group-hover:scale-[1.02]">
        @endif
        <span class="absolute inset-0 bg-gradient-to-t from-ink/95 via-ink/25 to-transparent" aria-hidden="true"></span>
        <span class="relative flex w-full items-baseline justify-between gap-3 p-4 lg:p-5">
            <span class="font-display font-bold leading-none text-white {{ $loop->first ? 'text-2xl lg:text-4xl' : 'text-xl' }}">{{ $brand }}</span>
            <span class="whitespace-nowrap text-sm text-cream/85 tabular">{{ $cars->count() }} {{ $cars->count() === 1 ? 'auto' : "auto's" }}</span>
        </span>
    </a>
@endforeach
