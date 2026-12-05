<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

final readonly class SalesProfit
{
    private function __construct(public ?int $costMinor, public ?int $grossProfitMinor, public int $missingCostLines) {}

    public static function forLines(Builder $lines, ?Builder $returns = null): self
    {
        $lineCost = 'COALESCE(cost_total_minor, quantity * unit_cost_minor)';
        $totals = $lines->toBase()->selectRaw("COUNT(*) AS line_count, COUNT($lineCost) AS costed_lines, SUM($lineCost) AS cost")
            ->selectRaw("SUM(CASE WHEN $lineCost IS NOT NULL THEN quantity * unit_price_minor END) AS sales")->first();
        $missing = $totals->line_count - $totals->costed_lines;
        $cost = (int) $totals->cost;
        $sales = (int) $totals->sales;
        $known = (int) $totals->costed_lines;
        if ($returns) {
            $adjustments = $returns->toBase()->selectRaw('COUNT(*) AS row_count, COUNT(cost_reversal_minor) AS known, SUM(cost_reversal_minor) AS cost, SUM(CASE WHEN cost_reversal_minor IS NOT NULL THEN credit_minor END) AS credits')->first();
            $cost -= (int) $adjustments->cost;
            $sales -= (int) $adjustments->credits;
            $missing += $adjustments->row_count - $adjustments->known;
            $known += $adjustments->known;
        }
        if ($missing && ! $known) {
            return new self(null, null, $missing);
        }

        return new self($cost, $sales - $cost, $missing);
    }
}
