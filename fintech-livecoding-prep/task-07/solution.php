<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task07;

class ReconciliationMerger
{
    private array $intervals = [];

    public function addInterval(\DateTimeImmutable $start, \DateTimeImmutable $end, string $source): void
    {
        $this->intervals[] = ['start' => $start, 'end' => $end, 'source' => $source];
    }

    public function getMergedIntervals(): array
    {
        if (empty($this->intervals)) {
            return [];
        }

        $sorted = $this->intervals;
        usort($sorted, fn($a, $b) => $a['start'] <=> $b['start'] ?: $a['end'] <=> $b['end']);

        $merged = [];
        $current = $sorted[0];

        foreach ($sorted as $interval) {
            if ($interval['start'] <= $current['end']) {
                if ($interval['end'] > $current['end']) {
                    $current['end'] = $interval['end'];
                }
            } else {
                $merged[] = $current;
                $current = $interval;
            }
        }
        $merged[] = $current;

        return $merged;
    }

    public function getCoveredTime(): \DateInterval
    {
        $merged = $this->getMergedIntervals();
        $totalSec = 0;
        foreach ($merged as $m) {
            $totalSec += $m['end']->getTimestamp() - $m['start']->getTimestamp();
        }
        $start = new \DateTimeImmutable('@0');
        $end = $start->modify("+{$totalSec} seconds");
        return $start->diff($end);
    }
}
