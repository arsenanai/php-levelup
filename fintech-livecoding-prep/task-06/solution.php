<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task06;

class TrieNode
{
    public array $children = [];
    public ?string $merchantName = null;
    public int $frequency = 0;
    public int $maxSubtreeFrequency = 0;
}

class MerchantSearchAutocomplete
{
    private TrieNode $root;
    private array $merchantFrequencies = [];

    public function __construct()
    {
        $this->root = new TrieNode();
    }

    public function indexMerchant(string $merchantName, int $frequency): void
    {
        $this->merchantFrequencies[$merchantName] = ($this->merchantFrequencies[$merchantName] ?? 0) + $frequency;
        $totalFreq = $this->merchantFrequencies[$merchantName];

        $node = $this->root;
        $name = strtolower($merchantName);
        
        // Root also tracks maxSubtreeFrequency
        $node->maxSubtreeFrequency = max($node->maxSubtreeFrequency, $totalFreq);

        for ($i = 0; $i < strlen($name); $i++) {
            $ch = $name[$i];
            if (!isset($node->children[$ch])) {
                $node->children[$ch] = new TrieNode();
            }
            $node = $node->children[$ch];
            // Increment maxSubtreeFrequency at every node
            $node->maxSubtreeFrequency = max($node->maxSubtreeFrequency, $totalFreq);
        }
        $node->merchantName = $merchantName;
        $node->frequency = $totalFreq;
    }

    public function suggest(string $prefix, int $limit = 5): array
    {
        $prefixLower = strtolower($prefix);

        $node = $this->root;
        for ($i = 0; $i < strlen($prefixLower); $i++) {
            $ch = $prefixLower[$i];
            if (!isset($node->children[$ch])) {
                return [];
            }
            $node = $node->children[$ch];
        }

        $matches = [];
        $this->collect($node, $matches, $prefixLower);

        usort($matches, function ($a, $b) {
            if ($a['exact'] !== $b['exact']) {
                return $b['exact'] <=> $a['exact'];
            }
            if ($b['freq'] !== $a['freq']) {
                return $b['freq'] <=> $a['freq'];
            }
            return strcmp($a['name'], $b['name']);
        });

        return array_slice(array_map(fn($m) => $m['name'], $matches), 0, $limit);
    }

    private function collect(TrieNode $node, array &$matches, string $searchPrefixLower): void
    {
        if ($node->merchantName !== null) {
            $matches[] = [
                'name' => $node->merchantName,
                'freq' => $node->frequency,
                'exact' => strtolower($node->merchantName) === $searchPrefixLower,
            ];
        }
        foreach ($node->children as $ch => $child) {
            $this->collect($child, $matches, $searchPrefixLower);
        }
    }

    public function recordSelection(string $merchantName): void
    {
        if (!isset($this->merchantFrequencies[$merchantName])) {
            return;
        }
        $this->indexMerchant($merchantName, 1);
    }
}
