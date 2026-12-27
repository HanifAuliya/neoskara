<?php

declare(strict_types=1);

namespace App\View\Components\Admin;

use App\Support\Analytics\AnalyticsReport;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Grafik tren dasbor analisis sebagai SVG yang dirender server (tanpa pustaka JS/CDN).
 * Batang = tampilan halaman, garis = pengunjung unik; satu sumbu karena satuannya sama (jumlah).
 *
 * @phpstan-import-type TrendPoint from AnalyticsReport
 */
final class TrendChart extends Component
{
    public const int WIDTH = 720;

    public const int HEIGHT = 260;

    private const int PAD_LEFT = 44;

    private const int PAD_RIGHT = 12;

    private const int PAD_TOP = 16;

    private const int PAD_BOTTOM = 30;

    /** Warna lolos cek kontras & buta warna terhadap latar kartu admin (#141416). */
    public const string VIEWS_COLOR = '#6f8fd0';

    public const string VISITORS_COLOR = '#d9822b';

    /** @param  list<TrendPoint>  $points */
    public function __construct(
        public array $points,
        public string $granularity = 'day',
    ) {}

    public function max(): int
    {
        $peak = 0;
        foreach ($this->points as $point) {
            $peak = max($peak, $point['views'], $point['visitors']);
        }

        return $peak;
    }

    /** Batas atas sumbu yang "bulat" dengan 4 garis bantu. */
    public function axisMax(): int
    {
        $peak = $this->max();
        if ($peak <= 4) {
            return 4;
        }

        $rough = $peak / 4;
        $magnitude = 10 ** floor(log10($rough));
        foreach ([1, 2, 2.5, 5, 10] as $factor) {
            $step = $factor * $magnitude;
            if ($step >= $rough) {
                return (int) ceil($step * 4);
            }
        }

        return (int) ceil($rough * 4);
    }

    /** @return list<array{y: float, label: string}> */
    public function gridLines(): array
    {
        $max = $this->axisMax();
        $lines = [];
        for ($i = 0; $i <= 4; $i++) {
            $value = (int) round($max / 4 * $i);
            $lines[] = ['y' => $this->y($value), 'label' => number_format($value, 0, ',', '.')];
        }

        return $lines;
    }

    /**
     * @return list<array{x: float, slot: float, cx: float, bar: string|null, cy: float, label: string|null, title: string, views: int, visitors: int}>
     */
    public function bars(): array
    {
        $count = max(1, count($this->points));
        $plotWidth = self::WIDTH - self::PAD_LEFT - self::PAD_RIGHT;
        $slot = $plotWidth / $count;
        // Jarak 2px antarbatang; batang tidak lebih lebar dari 28px supaya tetap ramping.
        $barWidth = max(1.0, min(28.0, $slot - 2));
        $labelEvery = (int) ceil($count / 8);
        $baseline = $this->y(0);

        $bars = [];
        foreach ($this->points as $i => $point) {
            $x = self::PAD_LEFT + $slot * $i;
            $cx = $x + $slot / 2;
            $top = $this->y($point['views']);

            $bars[] = [
                'x' => round($x, 2),
                'slot' => round($slot, 2),
                'cx' => round($cx, 2),
                'bar' => $point['views'] > 0 ? self::roundedTop($cx - $barWidth / 2, $top, $barWidth, $baseline - $top) : null,
                'cy' => round($this->y($point['visitors']), 2),
                'label' => $i % $labelEvery === 0 ? $point['label'] : null,
                'title' => $point['title'],
                'views' => $point['views'],
                'visitors' => $point['visitors'],
            ];
        }

        return $bars;
    }

    public function line(): string
    {
        return implode(' ', array_map(fn (array $bar): string => $bar['cx'].','.$bar['cy'], $this->bars()));
    }

    public function showMarkers(): bool
    {
        return count($this->points) <= 31;
    }

    public function peakLabel(): string
    {
        $peak = null;
        foreach ($this->points as $point) {
            if ($peak === null || $point['views'] > $peak['views']) {
                $peak = $point;
            }
        }

        return $peak['title'] ?? '';
    }

    public function plotTop(): int
    {
        return self::PAD_TOP;
    }

    public function plotHeight(): int
    {
        return self::HEIGHT - self::PAD_TOP - self::PAD_BOTTOM;
    }

    public function baseline(): float
    {
        return $this->y(0);
    }

    public function labelY(): int
    {
        return self::HEIGHT - 10;
    }

    public function padLeft(): int
    {
        return self::PAD_LEFT;
    }

    public function plotRight(): int
    {
        return self::WIDTH - self::PAD_RIGHT;
    }

    public function render(): View
    {
        return view('components.admin.trend-chart');
    }

    private function y(int $value): float
    {
        $plotHeight = $this->plotHeight();

        return round(self::PAD_TOP + $plotHeight - ($value / $this->axisMax()) * $plotHeight, 2);
    }

    /** Batang dengan sudut atas membulat 4px, menempel rata di garis dasar. */
    private static function roundedTop(float $x, float $y, float $width, float $height): string
    {
        $r = min(4.0, $width / 2, $height);
        $right = $x + $width;
        $bottom = $y + $height;

        return sprintf(
            'M%1$.2f,%2$.2f L%1$.2f,%3$.2f Q%1$.2f,%4$.2f %5$.2f,%4$.2f L%6$.2f,%4$.2f Q%7$.2f,%4$.2f %7$.2f,%3$.2f L%7$.2f,%2$.2f Z',
            $x, $bottom, $y + $r, $y, $x + $r, $right - $r, $right,
        );
    }
}
