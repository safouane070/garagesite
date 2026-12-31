<?php

namespace Tests\Unit;

use App\Models\Car;
use Tests\TestCase;

class CarPricingTest extends TestCase
{
    /**
     * Bedragen van de calculator van FinancialLease.nl (id 1262) op 31 dec 2026: 72 maanden, slottermijn
     * 15%, naar boven afgerond zoals zij doen. Rond € 25.000 springt de rente van 10,99% naar 9,99%.
     */
    public function test_monthly_matches_the_lease_partners_calculator(): void
    {
        foreach ([7500 => 132, 10000 => 176, 15000 => 264, 19950 => 351, 20000 => 351, 24999 => 439, 25000 => 425,
            35000 => 595, 50000 => 850, 65950 => 1121, 120000 => 2039] as $price => $expected) {
            $this->assertSame($expected, (new Car(['price' => $price]))->monthlyFrom(), "prijs {$price}");
        }
    }

    public function test_btw_car_is_leased_excluding_vat(): void
    {
        $btw = new Car(['price' => 60500, 'vat_deductible' => true]);
        $this->assertSame(50000, $btw->leaseAmount());
        $this->assertLessThan((new Car(['price' => 60500]))->monthlyFrom(), $btw->monthlyFrom());
        $this->assertSame(7500.0, $btw->leaseClosing());
    }

    public function test_no_lease_indication_for_cheap_cars(): void
    {
        $this->assertNull((new Car(['price' => 6500]))->monthlyFrom());
    }

    /**
     * FinancialLease.nl leaset tweedehands auto's "tussen de 0 en 12 jaar oud": een BMW uit 2013
     * met "Lease v.a. € 111 p/m" (72 maanden, dan 19 jaar oud) was een belofte die niet klopt.
     */
    public function test_no_lease_indication_for_cars_older_than_twelve_years(): void
    {
        $this->travelTo('2026-11-25');

        $this->assertNull((new Car(['price' => 7500, 'year' => 2013]))->monthlyFrom());
        $this->assertNotNull((new Car(['price' => 7500, 'year' => 2014]))->monthlyFrom());
        $this->assertNotNull((new Car(['price' => 20000]))->monthlyFrom(), 'rekenvoorbeeld zonder bouwjaar');
    }

    public function test_btw_marker_is_detected_and_stripped(): void
    {
        $car = new Car(['variant' => '60 TFSI e quattro Competition BTW']);
        $this->assertTrue(Car::mentionsVat('Audi Q8 55 TFSI e Competition BTW!'));
        $this->assertSame('60 TFSI e quattro Competition', $car->cleanVariant());
        $this->assertFalse(Car::mentionsVat('Golf 1.4 TSI Highline'));
        $this->assertFalse((new Car(['variant' => 'Competition BTW']))->isVatDeductible(), 'alleen het veld telt, zodat de beheerder het kan uitzetten');
    }
}
