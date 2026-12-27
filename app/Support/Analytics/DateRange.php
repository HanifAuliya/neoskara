<?php

declare(strict_types=1);

namespace App\Support\Analytics;

use App\Enums\AnalyticsPeriod;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Rentang hari penuh (inklusif) dalam zona waktu aplikasi (WITA). Batas hari selalu 00:00–23:59:59 WITA.
 */
final readonly class DateRange
{
    /** Batas rentang pilihan sendiri, supaya satu permintaan tidak memindai bertahun-tahun data. */
    public const int MAX_DAYS = 400;

    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {
        if ($end->lessThan($start)) {
            throw new InvalidArgumentException('Tanggal akhir sebelum tanggal awal.');
        }
    }

    public static function forPeriod(AnalyticsPeriod $period, ?CarbonImmutable $today = null): self
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();

        return match ($period) {
            AnalyticsPeriod::Today => new self($today, $today->endOfDay()),
            AnalyticsPeriod::Week => new self($today->subDays(6), $today->endOfDay()),
            AnalyticsPeriod::Quarter => new self($today->subDays(89), $today->endOfDay()),
            AnalyticsPeriod::Year => new self($today->subMonthsNoOverflow(12)->addDay(), $today->endOfDay()),
            AnalyticsPeriod::Month, AnalyticsPeriod::Custom => new self($today->subDays(29), $today->endOfDay()),
        };
    }

    /**
     * @throws InvalidArgumentException tanggal tidak valid, terbalik, atau lebih dari MAX_DAYS hari
     */
    public static function custom(string $from, string $to): self
    {
        $start = self::parseDate($from);
        $end = self::parseDate($to);

        $range = new self($start, $end->endOfDay());
        if ($range->days() > self::MAX_DAYS) {
            throw new InvalidArgumentException('Rentang terlalu panjang.');
        }

        return $range;
    }

    /** Periode sebelumnya dengan panjang hari yang sama, tepat sebelum rentang ini. */
    public function previous(): self
    {
        $days = $this->days();
        $end = $this->start->subDay()->endOfDay();

        return new self($end->startOfDay()->subDays($days - 1), $end);
    }

    public function days(): int
    {
        return (int) $this->start->diffInDays($this->end->startOfDay()) + 1;
    }

    public function isSingleDay(): bool
    {
        return $this->days() === 1;
    }

    public function startDate(): string
    {
        return $this->start->toDateString();
    }

    public function endDate(): string
    {
        return $this->end->toDateString();
    }

    public function key(): string
    {
        return $this->startDate().'_'.$this->endDate();
    }

    private static function parseDate(string $value): CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            throw new InvalidArgumentException('Format tanggal harus YYYY-MM-DD.');
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, (string) config('app.timezone'));
        if (! $date instanceof CarbonImmutable || $date->toDateString() !== $value) {
            throw new InvalidArgumentException('Tanggal tidak valid.');
        }

        return $date;
    }
}
