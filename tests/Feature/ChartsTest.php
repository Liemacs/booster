<?php

namespace Tests\Feature;

use App\Dashboard\Charts\DonutChart;
use App\Dashboard\Charts\Scale;
use App\Dashboard\Charts\SeriesChart;
use Illuminate\Support\Facades\Blade;
use InvalidArgumentException;
use Tests\TestCase;

class ChartsTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_scales_use_round_numbers_from_zero(): void
    {
        $revenue = Scale::nice(0, 48210);
        $this->assertSame([0.0, 50000.0, 10000.0], [$revenue->min, $revenue->max, $revenue->step]);
        $this->assertSame([0.0, 10000.0, 20000.0, 30000.0, 40000.0, 50000.0], $revenue->ticks);
        $this->assertSame(0.5, $revenue->ratio(25000));

        // Starts at zero even when every value is far above it; goes below only for negative data.
        $this->assertSame(0.0, Scale::nice(80, 110)->min);
        $this->assertSame([-20.0, 0.0, 20.0, 40.0, 60.0, 80.0], Scale::nice(-20, 80)->ticks);

        // No data or a flat line still gives a usable axis.
        $this->assertSame(1.0, Scale::nice(0, 0)->max);
    }

    public function test_line_geometry_breaks_at_gaps_and_closes_areas_on_the_baseline(): void
    {
        $chart = SeriesChart::make(['Q1', 'Q2', 'Q3', 'Q4'], ['Revenue' => [100, 200, null, 300]]);

        $this->assertSame(300.0, $chart->scale->max);
        $this->assertSame('M0.00,666.67 L333.33,333.33 M1000.00,0.00', $chart->linePath($chart->series[0]));
        $this->assertSame(['0', '100', '200', '300'], array_column($chart->ticks(), 'label'));
        $this->assertSame([100.0, 0.0], [$chart->ticks()[0]['y'], $chart->ticks()[3]['y']]);

        $area = SeriesChart::make(['Jan', 'Feb', 'Mar'], ['Visits' => [100, 200, 300]]);
        $this->assertSame('M0.00,666.67 L500.00,333.33 L1000.00,0.00 L1000.00,1000.00 L0.00,1000.00 Z', $area->areaPath($area->series[0]));
    }

    public function test_series_keep_their_slot_and_stacked_bars_scale_to_the_total(): void
    {
        $chart = SeriesChart::make(['Mon', 'Tue'], ['New' => [30, 40], 'Returning' => [50, 70]], stacked: true);

        $this->assertSame([1, 2], array_column($chart->series, 'slot'));
        $this->assertSame(150.0, $chart->scale->max);

        $data = SeriesChart::make(['Jan', 'Feb'], ['Revenue' => [48210.5, null]], 'currency', 'EUR')->toArray();
        $this->assertSame([0.0, 100.0], $data['xs']);
        $this->assertSame(['€48,210.50', '—'], $data['series'][0]['formatted']);
        $this->assertNull($data['series'][0]['ys'][1]);

        // Large values get compact ticks.
        $this->assertSame(['0', '10K', '20K', '30K', '40K', '50K'], array_column(SeriesChart::make(['a'], ['x' => [48210]])->ticks(), 'label'));
    }

    public function test_more_than_eight_series_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SeriesChart::make(['a'], array_fill_keys(range(1, 9), [1]));
    }

    public function test_x_labels_are_thinned_but_keep_both_ends(): void
    {
        $labels = fn (int $count) => SeriesChart::make(range(1, $count), ['x' => array_fill(0, $count, 1)]);

        $this->assertSame([0, 1, 2, 3, 4, 5, 6], $labels(7)->labelIndexes());
        $this->assertSame([0, 5, 10, 15, 20, 25, 29], $labels(30)->labelIndexes());
        // The one before the last is dropped when it would crowd it.
        $this->assertSame([0, 2, 4, 6, 8, 11], $labels(12)->labelIndexes());
    }

    public function test_donuts_fold_small_segments_into_a_grey_other_and_keep_the_order(): void
    {
        $donut = DonutChart::make(['Email' => 80, 'Direct' => 420, 'Search' => 310, 'Ads' => 30, 'Social' => 120, 'Referral' => 50, 'Apps' => 20, 'None' => 0]);

        $this->assertSame(['Email', 'Direct', 'Search', 'Social', 'Referral', 'Other'], array_column($donut->segments, 'label'));
        $this->assertSame([1, 2, 3, 4, 5, null], array_column($donut->segments, 'slot'));
        $this->assertSame(50.0, $donut->segments[5]['value']);
        $this->assertSame('1,030', $donut->totalText);

        $simple = DonutChart::make(['A' => 50, 'B' => 30, 'C' => 20]);
        $this->assertSame(['49.200 50.800', '29.200 70.800', '19.200 80.800'], array_column($simple->segments, 'dash'));
        $this->assertSame([0.0, -50.0, -80.0], array_column($simple->segments, 'offset'));
        $this->assertSame(['50%', '30%', '20%'], array_column($simple->segments, 'percentText'));

        // A single segment is a full ring, without a gap.
        $this->assertSame('100.000 0.000', DonutChart::make(['Only' => 5])->segments[0]['dash']);
    }

    public function test_line_charts_render_complete_without_javascript(): void
    {
        $single = $this->render('<x-data-display.chart.line title="Revenue" :labels="[\'Jan\', \'Feb\']" :series="[\'Revenue\' => [100, 200]]" />');
        $multi = $this->render('<x-data-display.chart.area title="Visits" :labels="[\'Jan\', \'Feb\']" :series="[\'This\' => [100, 200], \'Before\' => [90, 150]]" />');

        $this->assertStringContainsString('x-data="lineChart"', $single);
        $this->assertStringContainsString('d="M0.00,500.00 L1000.00,0.00"', $single);
        $this->assertStringContainsString('stroke="var(--chart-1)" stroke-width="2"', $single);
        $this->assertStringContainsString('vector-effect="non-scaling-stroke"', $single);
        $this->assertStringContainsString('aria-label="Revenue. Use the arrow keys to read the values."', $single);
        $this->assertStringContainsString('Show the data', $single);
        $this->assertStringContainsString('<td class="px-3 py-1.5 text-end">200</td>', $single);
        // One series is named by the title: no legend, no area.
        $this->assertStringNotContainsString('gap-x-4 gap-y-1', $single);
        $this->assertStringNotContainsString('fill-opacity="0.1"', $single);

        $this->assertStringContainsString('gap-x-4 gap-y-1', $multi);
        $this->assertStringContainsString('fill="var(--chart-2)" fill-opacity="0.1"', $multi);
        // Legend text keeps the text colour; only the key carries the series colour.
        $this->assertMatchesRegularExpression('/<span aria-hidden="true" class="shrink-0 h-0.5 w-3 rounded-full" style="background: var\(--chart-2\)"><\/span> Before/', $multi);
    }

    public function test_bar_charts_group_stack_or_lie_down(): void
    {
        $columns = $this->render('<x-data-display.chart.bar :labels="[\'Mon\', \'Tue\']" :series="[\'Signups\' => [5, 10]]" />');
        $stacked = $this->render('<x-data-display.chart.bar :labels="[\'Mon\']" :series="[\'New\' => [30], \'Returning\' => [50]]" stacked />');
        $horizontal = $this->render('<x-data-display.chart.bar :labels="[\'/pricing\', \'/docs\']" :series="[\'Views\' => [8420, 3120]]" horizontal />');

        $this->assertStringContainsString('x-data="barChart"', $columns);
        $this->assertStringContainsString('chart-bar w-full max-w-6 rounded-t-mark" style="height: 100%', $columns);
        $this->assertStringContainsString('style="height: 50%', $columns);

        // Stacked segments: a 2px surface gap between them, the top one rounded.
        $this->assertStringContainsString('chart-bar w-full rounded-t-mark border-t-2 border-card', $stacked);

        // Bars share the room left by the value, so their lengths stay proportional.
        $this->assertStringContainsString('width: calc((100% - 4.5rem) * 0.842)', $horizontal);
        $this->assertStringContainsString('width: calc((100% - 4.5rem) * 0.312)', $horizontal);
        $this->assertStringContainsString('@xs:grid-cols-[minmax(0,9rem)_1fr]', $horizontal);
        $this->assertStringContainsString('3,120</span>', $horizontal);
    }

    public function test_donut_charts_list_every_value_in_the_legend(): void
    {
        $html = $this->render('<x-data-display.chart.donut title="Channels" :values="[\'Direct\' => 60, \'Search\' => 40]" center-label="Visits" />');

        $this->assertStringContainsString('x-data="donutChart"', $html);
        $this->assertStringContainsString('stroke-dasharray="59.200 40.800" stroke-dashoffset="0"', $html);
        $this->assertStringContainsString('style="stroke: var(--chart-2)"', $html);
        $this->assertStringContainsString('x-text="centerValue">100</span>', $html);
        $this->assertStringContainsString('x-text="centerLabel">Visits</span>', $html);
        $this->assertStringContainsString('<span class="w-10 text-end tabular-nums text-muted-foreground">60%</span>', $html);
        $this->assertStringContainsString('<td class="px-3 py-1.5 text-end">40 (40%)</td>', $html);
    }

    public function test_sparklines_summarise_the_trend_for_screen_readers(): void
    {
        $html = $this->render('<x-data-display.chart.sparkline label="Revenue" :values="[12, 18, 9, 31]" />');

        $this->assertStringContainsString('role="img" aria-label="Revenue: from 12 to 31, lowest 9, highest 31"', $html);
        $this->assertStringContainsString('d="M0,805.45 L333.33,576.36 L666.67,920 L1000,80"', $html);
        $this->assertStringContainsString('style="left: 100%; top: 8%; background: var(--chart-1)"', $html);

        $stat = $this->render('<x-data-display.stat label="Revenue" :value="31" :sparkline="[12, 18, 9, 31]" />');
        $this->assertStringContainsString('aria-label="Revenue: from 12 to 31, lowest 9, highest 31"', $stat);
        $this->assertStringContainsString('x-bind:class="rollingClass"', $stat);
    }
}
