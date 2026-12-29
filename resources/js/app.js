import Alpine from 'alpinejs';
import carCatalog from './components/car-catalog';
import gallery from './components/gallery';
import matchesSearch from './search';

window.Alpine = Alpine;

// Herbruikbare componenten (worden in Blade gebruikt via x-data="naam(...)").
Alpine.data('carCatalog', carCatalog);
Alpine.data('gallery', gallery);
Alpine.magic('search', () => matchesSearch);

// Gekozen onderwerp van het aanvraagformulier; de snelknoppen op de
// detailpagina zetten 'm, het formulier leest 'm.
Alpine.store('lead', { type: 'vraag' });

Alpine.start();
