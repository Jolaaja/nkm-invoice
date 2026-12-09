<?php

namespace Tests\Unit;

use App\Services\InvoiceCalculator;
use PHPUnit\Framework\TestCase;

class InvoiceCalculatorTest extends TestCase
{
    public function test_calculates_rounded_rupiah_amounts_from_fractional_quantities(): void
    {
        $result = (new InvoiceCalculator)->calculate([
            ['description' => 'Konsultasi', 'quantity' => '1.5', 'unit' => 'jam', 'unit_price' => 1000],
            ['description' => 'Penyesuaian', 'quantity' => '0.333', 'unit_price' => 1000],
        ]);

        $this->assertSame(1833, $result['subtotal']);
        $this->assertSame([1500, 333], array_column($result['items'], 'line_total'));
        $this->assertSame([0, 1], array_column($result['items'], 'position'));
        $this->assertSame(['jam', null], array_column($result['items'], 'unit'));
    }

    public function test_rounds_each_line_to_the_nearest_whole_rupiah(): void
    {
        $result = (new InvoiceCalculator)->calculate([
            ['description' => 'Barang', 'quantity' => '0.5', 'unit_price' => 5],
        ]);

        $this->assertSame(3, $result['subtotal']);
    }
}
