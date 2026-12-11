<?php

namespace App\Support;

class PricingCalculator
{
    /**
     * Price a quote. Each line is ['base' => cents, 'qty' => int, 'override' => ?cents].
     * Overridden lines use the employee's price and skip commission.
     * Admin fee is a percentage of the subtotal (excl. VAT); VAT applies to subtotal + admin fee.
     */
    public static function calculate(array $lines, int $commissionBp, int $adminFeeBp, int $vatBp): array
    {
        $priced = [];
        $subtotal = 0;

        foreach ($lines as $key => $line) {
            // A line is overridden only when the employee supplied a price for it.
            $overridden = array_key_exists('override', $line) && $line['override'] !== null;
            // Unit price = site price plus commission (rounded per unit), or the override as entered.
            $unit = $overridden ? (int) $line['override'] : (int) $line['base'] + Money::pctOf((int) $line['base'], $commissionBp);
            $total = $unit * (int) $line['qty'];
            $priced[$key] = ['unit' => $unit, 'total' => $total, 'overridden' => $overridden];
            $subtotal += $total;
        }

        // Admin fee on the subtotal, then VAT on subtotal plus admin fee.
        $adminFee = Money::pctOf($subtotal, $adminFeeBp);
        $vat = Money::pctOf($subtotal + $adminFee, $vatBp);

        return [
            'lines' => $priced,
            'subtotal' => $subtotal,
            'admin_fee' => $adminFee,
            'vat' => $vat,
            'total' => $subtotal + $adminFee + $vat,
        ];
    }
}
