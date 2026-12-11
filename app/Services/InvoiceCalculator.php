<?php

namespace App\Services;

class InvoiceCalculator
{
    /**
     * @param  array<int, array{description: string, quantity: string|int|float, unit?: string|null, unit_price: int|string}>  $items
     * @return array{subtotal: int, total: int, items: array<int, array{description: string, quantity: string|int|float, unit: string|null, unit_price: int, line_total: int, position: int}>}
     */
    public function calculate(array $items): array
    {
        $subtotal = 0;
        $calculated = [];

        foreach (array_values($items) as $position => $item) {
            $quantity = (string) $item['quantity'];
            [$whole, $fraction] = array_pad(explode('.', $quantity, 2), 2, '');
            $quantityMilli = ((int) $whole * 1000) + (int) str_pad($fraction, 3, '0');
            $unitPrice = (int) $item['unit_price'];
            $lineTotal = intdiv(($unitPrice * $quantityMilli) + 500, 1000);
            $subtotal += $lineTotal;

            $calculated[] = [
                'description' => $item['description'],
                'quantity' => $quantity,
                'unit' => $item['unit'] ?? null,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'position' => $position,
            ];
        }

        return [
            'subtotal' => $subtotal,
            'total' => $subtotal,
            'items' => $calculated,
        ];
    }
}
