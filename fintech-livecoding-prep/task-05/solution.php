<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task05;

class IntervalNode {
    public float $low;
    public float $high;
    public float $fee;
    public float $maxHigh;
    public ?IntervalNode $left = null;
    public ?IntervalNode $right = null;

    public function __construct(float $low, float $high, float $fee) {
        $this->low = $low;
        $this->high = $high;
        $this->fee = $fee;
        $this->maxHigh = $high;
    }

    public function updateMaxHigh(): void {
        $this->maxHigh = $this->high;
        if ($this->left !== null) {
            $this->maxHigh = max($this->maxHigh, $this->left->maxHigh);
        }
        if ($this->right !== null) {
            $this->maxHigh = max($this->maxHigh, $this->right->maxHigh);
        }
    }
}

class FeeIntervalTree
{
    private ?IntervalNode $root = null;

    public function addTier(float $min, float $max, float $feePercent): void
    {
        $this->root = $this->insert($this->root, $min, $max, $feePercent);
    }

    private function insert(?IntervalNode $node, float $low, float $high, float $fee): IntervalNode
    {
        if ($node === null) {
            return new IntervalNode($low, $high, $fee);
        }

        if ($low < $node->low) {
            $node->left = $this->insert($node->left, $low, $high, $fee);
        } else {
            $node->right = $this->insert($node->right, $low, $high, $fee);
        }

        $node->updateMaxHigh();
        return $node;
    }

    public function getApplicableFee(float $amount): ?float
    {
        $maxFee = null;
        $this->search($this->root, $amount, $maxFee);
        return $maxFee;
    }

    private function search(?IntervalNode $node, float $amount, ?float &$maxFee): void
    {
        if ($node === null || $amount >= $node->maxHigh) {
            return;
        }

        if ($amount >= $node->low && $amount < $node->high) {
            if ($maxFee === null || $node->fee > $maxFee) {
                $maxFee = $node->fee;
            }
        }

        if ($node->left !== null && $amount < $node->left->maxHigh) {
            $this->search($node->left, $amount, $maxFee);
        }

        if ($node->right !== null && $amount >= $node->low) {
            $this->search($node->right, $amount, $maxFee);
        }
    }

    public function removeTier(float $min, float $max): void
    {
        $this->root = $this->remove($this->root, $min, $max);
    }

    private function remove(?IntervalNode $node, float $low, float $high): ?IntervalNode
    {
        if ($node === null) {
            return null;
        }

        if ($low < $node->low) {
            $node->left = $this->remove($node->left, $low, $high);
        } elseif ($low > $node->low) {
            $node->right = $this->remove($node->right, $low, $high);
        } elseif ($high !== $node->high) {
            // Same 'low' but different 'high', we might have multiple nodes with same 'low'
            // In our 'insert', we always put >= node->low to the right.
            $node->right = $this->remove($node->right, $low, $high);
        } else {
            // Found the exact node
            if ($node->left === null) {
                return $node->right;
            } elseif ($node->right === null) {
                return $node->left;
            }

            // Node with two children: Get the inorder successor (smallest in the right subtree)
            $successor = $this->minValueNode($node->right);
            $node->low = $successor->low;
            $node->high = $successor->high;
            $node->fee = $successor->fee;
            $node->right = $this->remove($node->right, $successor->low, $successor->high);
        }

        $node->updateMaxHigh();
        return $node;
    }

    private function minValueNode(IntervalNode $node): IntervalNode
    {
        $current = $node;
        while ($current->left !== null) {
            $current = $current->left;
        }
        return $current;
    }
}
