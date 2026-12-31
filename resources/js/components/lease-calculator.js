// Rekenhulp op /financial-lease. Zelfde formule als Car::monthlyFrom() (annuïteit met slottermijn);
// pas je de een aan, pas dan ook de ander aan.

export default ({ amount, rates, closingPct, months, prices }) => ({
    amount,
    down: 0,
    months,

    get maxDown() { return Math.floor(this.amount / 2 / 500) * 500; },
    get deposit() { return Math.min(this.down, this.maxDown); },
    get financed() { return this.amount - this.deposit; },
    get closing() { return this.amount * closingPct / 100; }, // van de prijs, niet van het leasebedrag
    get rate() { return rates.findLast(([from]) => this.financed >= from)[1]; },
    get monthly() {
        const r = this.rate / 100 / 12;
        const closingPv = this.closing / (1 + r) ** this.months;
        return Math.ceil(((this.financed - closingPv) * r / (1 - (1 + r) ** -this.months)).toFixed(2));
    },
    get total() { return this.monthly * this.months + this.closing + this.deposit; },
    get inStock() { return prices.filter((p) => p <= this.amount).length; },

    euro: (n) => '€ ' + Math.round(n).toLocaleString('nl-NL'),
    percent: (n) => n.toLocaleString('nl-NL') + '%',
});
