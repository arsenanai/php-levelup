<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task26;

class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {}
}

class CategoryRollupEngine
{
    private array $categories = [];
    private array $transactions = [];
    private array $children = [];
    private array $volumeCache = [];

    public function addCategory(string $code, string $name, ?string $parentCode): void
    {
        $this->categories[$code] = ['code' => $code, 'name' => $name, 'parent' => $parentCode];
        if ($parentCode !== null) {
            $this->children[$parentCode][] = $code;
        }
        $this->volumeCache = [];
    }

    public function recordTransaction(string $categoryCode, Money $amount): void
    {
        $this->transactions[$categoryCode] = ($this->transactions[$categoryCode] ?? 0) + $amount->amount;
        $this->volumeCache = [];
    }

    public function getRolledUpVolume(string $categoryCode): Money
    {
        if (!isset($this->categories[$categoryCode])) {
            return new Money(0, 'USD');
        }
        
        if (!isset($this->volumeCache[$categoryCode])) {
            $this->volumeCache[$categoryCode] = $this->sumVolume($categoryCode);
        }
        
        return new Money($this->volumeCache[$categoryCode], 'USD');
    }

    private function sumVolume(string $code): int
    {
        $total = $this->transactions[$code] ?? 0;
        foreach ($this->children[$code] ?? [] as $child) {
            $total += $this->sumVolume($child);
        }
        return $total;
    }

    public function getHierarchy(string $categoryCode): array
    {
        if (!isset($this->categories[$categoryCode])) {
            return [];
        }
        $path = [];
        $current = $categoryCode;
        $visited = [];
        
        while ($current !== null) {
            if (isset($visited[$current])) {
                throw new \RuntimeException("Cycle detected in category hierarchy at: $current");
            }
            $visited[$current] = true;
            $path[] = $current;
            $current = $this->categories[$current]['parent'] ?? null;
        }
        return array_reverse($path);
    }
}
