{{-- Een greep uit de voorraad (homepage, lease). Wordt bewaard door App\Support\StockCache: gebruik
     hier alleen gegevens van de auto zelf. Hoort in een .car-rail: swipen op telefoon, raster vanaf sm. --}}
@foreach ($cars as $car)
    <x-car-card :car="$car" rail />
@endforeach
