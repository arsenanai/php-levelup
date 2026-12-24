<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task04;

class FraudDetector
{
    private array $graph = [];

    public function recordTransfer(string $from, string $to, float $amount): void
    {
        $this->graph[$from][] = $to;
        if (!isset($this->graph[$to])) {
            $this->graph[$to] = [];
        }
    }

    public function findCycles(int $maxDepth = 5): array
    {
        $cycles = [];
        $seen = [];
        foreach (array_keys($this->graph) as $start) {
            $visited = [];
            $path = [];
            $this->dfs($start, $start, $maxDepth, $visited, $path, $cycles, $seen);
        }
        return $cycles;
    }

    private function dfs(string $start, string $current, int $maxDepth, array &$visited, array &$path, array &$cycles, array &$seen): void
    {
        $visited[$current] = true;
        $path[] = $current;

        if (isset($this->graph[$current])) {
            foreach ($this->graph[$current] as $next) {
                if ($next === $start && count($path) >= 1) {
                    $cycle = $path;
                    $cycle[] = $start;
                    $canonical = $this->canonicalize($cycle);
                    $key = implode(',', $canonical);
                    if (!isset($seen[$key])) {
                        $seen[$key] = true;
                        $cycles[] = $cycle;
                    }
                } elseif (!isset($visited[$next])) {
                    if (count($path) < $maxDepth) {
                        $this->dfs($start, $next, $maxDepth, $visited, $path, $cycles, $seen);
                    }
                }
            }
        }

        array_pop($path);
        unset($visited[$current]);
    }

    private function canonicalize(array $cycle): array
    {
        $minIdx = 0;
        for ($i = 1; $i < count($cycle) - 1; $i++) {
            if ($cycle[$i] < $cycle[$minIdx]) {
                $minIdx = $i;
            }
        }
        $canonical = array_merge(
            array_slice($cycle, $minIdx, -1),
            array_slice($cycle, 0, $minIdx),
            [$cycle[$minIdx]]
        );
        return $canonical;
    }

    public function isPartOfRing(string $accountId): bool
    {
        $cycles = $this->findCycles(5);
        foreach ($cycles as $cycle) {
            if (in_array($accountId, $cycle, true)) {
                return true;
            }
        }
        return false;
    }
}
