{{-- Alle kaarten van het aanbod. Wordt bewaard door App\Support\StockCache: gebruik hier alleen
     gegevens van de auto zelf, nooit iets van de bezoeker (sessie, login, filters). --}}
@foreach ($cars as $car)
    <x-car-card :car="$car" :priority="$loop->first" :eager="$loop->index < 4" :later="$loop->index >= $perPage" />
@endforeach
