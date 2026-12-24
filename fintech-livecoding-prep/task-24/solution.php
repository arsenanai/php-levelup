<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task24;

class GatewayLoadBalancer
{
    private array $targets = [];
    private array $weights = [];
    private array $healthy = [];
    private array $healthyTargets = [];
    private int $current = 0;
    private int $totalHealthyWeight = 0;

    public function addTarget(string $id, string $host, int $weight): void
    {
        $this->targets[$id] = $host;
        $this->weights[$id] = $weight;
        $this->healthy[$id] = true;
        $this->rebuildHealthyTargets();
    }

    public function removeTarget(string $id): void
    {
        unset($this->targets[$id], $this->weights[$id], $this->healthy[$id]);
        $this->rebuildHealthyTargets();
    }

    public function getNextTarget(): ?string
    {
        if (empty($this->healthyTargets)) {
            return null;
        }

        if (count($this->healthyTargets) === 1) {
            return array_key_first($this->healthyTargets);
        }

        $point = $this->current % $this->totalHealthyWeight;

        $cumulative = 0;
        foreach ($this->healthyTargets as $id => $weight) {
            $cumulative += $weight;
            if ($point < $cumulative) {
                $this->current++;
                return $id;
            }
        }

        $this->current++;
        return array_key_first($this->healthyTargets);
    }

    public function markHealthy(string $id): void
    {
        if (isset($this->healthy[$id]) && !$this->healthy[$id]) {
            $this->healthy[$id] = true;
            $this->rebuildHealthyTargets();
        }
    }

    public function markUnhealthy(string $id): void
    {
        if (isset($this->healthy[$id]) && $this->healthy[$id]) {
            $this->healthy[$id] = false;
            $this->rebuildHealthyTargets();
        }
    }

    public function getTargets(): array
    {
        $result = [];
        foreach ($this->targets as $id => $host) {
            $result[$id] = [
                'host' => $host,
                'weight' => $this->weights[$id] ?? 0,
                'healthy' => $this->healthy[$id] ?? false,
            ];
        }
        return $result;
    }

    private function rebuildHealthyTargets(): void
    {
        $this->healthyTargets = [];
        $this->totalHealthyWeight = 0;
        foreach ($this->targets as $id => $host) {
            if ($this->healthy[$id] ?? false) {
                $this->healthyTargets[$id] = $this->weights[$id];
                $this->totalHealthyWeight += $this->weights[$id];
            }
        }
        $this->current = 0;
    }
}
