<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reports\SalesSummaryRequest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SalesSummaryController extends Controller
{
    public function __invoke(SalesSummaryRequest $request)
    {
        $f = $request->validated();
        $from = CarbonImmutable::parse($f['date_from']);
        $to = CarbonImmutable::parse($f['date_to']);

        $span = $from->diffInDays($to) + 1;
        $previousTo = $from->subDay();
        $previousFrom = $previousTo->subDays($span - 1);

        $cats = implode(',', array_fill(0, count($f['category_ids']), '?'));
        $regs = implode(',', array_fill(0, count($f['region_ids']), '?'));
        $join = "FROM orders o
                 JOIN order_items oi ON oi.order_id = o.id
                 JOIN products p ON p.id = oi.product_id
                 WHERE o.ordered_on BETWEEN ? AND ?
                   AND p.category_id IN ($cats) AND o.region_id IN ($regs)";
        $filters = [...$f['category_ids'], ...$f['region_ids']];

        $sales = DB::select(
            "SELECT o.ordered_on AS day, o.region_id, oi.product_id, p.category_id,
                    CAST(SUM(oi.quantity * oi.unit_price) AS DOUBLE) AS revenue
             $join GROUP BY o.ordered_on, o.region_id, oi.product_id, p.category_id",
            [$from->toDateString(), $to->toDateString(), ...$filters],
        );

        $previous = DB::select(
            "SELECT p.category_id, CAST(SUM(oi.quantity * oi.unit_price) AS DOUBLE) AS revenue
             $join GROUP BY p.category_id",
            [$previousFrom->toDateString(), $previousTo->toDateString(), ...$filters],
        );

        return response()->json($this->summarize($sales, $previous));
    }

    private function summarize(array $sales, array $previous): array
    {
        $byCategory = $byRegion = $byDay = [];

        foreach ($sales as $s) {
            $byCategory[$s->category_id] = ($byCategory[$s->category_id] ?? 0) + $s->revenue;
            $byRegion[$s->region_id][$s->product_id] = ($byRegion[$s->region_id][$s->product_id] ?? 0) + $s->revenue;
            $byDay[$s->day] = ($byDay[$s->day] ?? 0) + $s->revenue;
        }

        $before = [];
        foreach ($previous as $p) {
            $before[$p->category_id] = $p->revenue;
        }

        ksort($byCategory);
        ksort($byRegion);
        ksort($byDay);

        $categories = [];
        foreach ($byCategory as $id => $revenue) {
            $prev = $before[$id] ?? 0;
            $categories[] = [
                'category_id' => $id,
                'revenue' => $revenue,
                'growth_percent' => $prev > 0 ? ($revenue - $prev) / $prev * 100 : null,
            ];
        }

        $regions = [];
        foreach ($byRegion as $id => $products) {
            $ids = array_keys($products);
            usort($ids, fn ($a, $b) => $products[$b] <=> $products[$a] ?: $a <=> $b);
            $regions[] = [
                'region_id' => $id,
                'top_products' => array_map(
                    fn ($pid) => ['product_id' => $pid, 'revenue' => $products[$pid]],
                    array_slice($ids, 0, 5),
                ),
            ];
        }

        $days = array_keys($byDay);
        $values = array_values($byDay);
        $daily = [];
        foreach ($days as $i => $day) {
            $window = array_slice($values, max(0, $i - 6), min($i, 6) + 1);
            $daily[] = [
                'day' => $day,
                'revenue' => $values[$i],
                'moving_average_7d' => array_sum($window) / count($window),
            ];
        }

        return compact('categories', 'regions', 'daily');
    }
}
