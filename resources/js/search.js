// Zoeken in het aanbod en het beheer: elk woord moet voorkomen, volgorde en accenten maken niet
// uit ("golf volkswagen", "mercedes gle", "škoda"). De tekst komt uit Car::searchText().
export default (text, query) => query
    .normalize('NFD').replace(/\p{M}/gu, '').toLowerCase()
    .split(/\s+/)
    .every((word) => text.includes(word));
