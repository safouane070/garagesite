// Rekenhulp op /financial-lease. Zelfde formule als Car::monthlyFrom() (annuïteit met slottermijn);
// pas je de een aan, pas dan ook de ander aan.

export default ({ rate, closing, months, prices }) => ({
    amount: 20000,
    down: 0,
    months,

    get maxDown() { return Math.floor(this.amount / 2 / 500) * 500; },
    get deposit() { return Math.min(this.down, this.maxDown); },
    get financed() { return this.amount - this.deposit; },
    get monthly() {
        const r = rate / 100 / 12;
        const closingPv = closing / (1 + r) ** this.months;
        return Math.round((this.financed - closingPv) * r / (1 - (1 + r) ** -this.months));
    },
    get total() { return this.monthly * this.months + closing + this.deposit; },
    get inStock() { return prices.filter((p) => p <= this.amount).length; },

    euro: (n) => '€ ' + n.toLocaleString('nl-NL'),
});
