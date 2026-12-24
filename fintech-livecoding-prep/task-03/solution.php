<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task03;

class OrderMatchingEngine
{
    private \SplPriorityQueue $sellHeap;
    private \SplPriorityQueue $buyHeap;
    private array $sellOrders = [];
    private array $buyOrders = [];
    private int $seq = 0;

    public function __construct()
    {
        $this->sellHeap = new \SplPriorityQueue();
        $this->buyHeap = new \SplPriorityQueue();
    }

    public function placeBuyOrder(string $id, int $price, int $quantity): array
    {
        $trades = [];

        while ($quantity > 0 && $this->sellHeap->count() > 0) {
            $bestSell = $this->sellHeap->top();
            if ($bestSell['price'] > $price) {
                break;
            }
            $this->sellHeap->extract();

            $matchedQty = min($quantity, $bestSell['remaining']);
            $trades[] = [
                'sell_id' => $bestSell['id'],
                'price' => $bestSell['price'],
                'qty' => $matchedQty,
            ];
            $quantity -= $matchedQty;
            $bestSell['remaining'] -= $matchedQty;

            if ($bestSell['remaining'] > 0) {
                $sellId = $bestSell['id'];
                $this->sellOrders[$sellId]['remaining'] = $bestSell['remaining'];
                $this->sellHeap->insert($this->sellOrders[$sellId], [-$bestSell['price'], -$bestSell['seq']]);
            } else {
                unset($this->sellOrders[$bestSell['id']]);
            }
        }

        if ($quantity > 0) {
            $seq = $this->seq++;
            $this->buyOrders[$id] = [
                'id' => $id, 'price' => $price, 'remaining' => $quantity, 'seq' => $seq,
            ];
            $this->buyHeap->insert($this->buyOrders[$id], [$price, -$seq]);
        }

        return $trades;
    }

    public function placeSellOrder(string $id, int $price, int $quantity): array
    {
        $trades = [];

        while ($quantity > 0 && $this->buyHeap->count() > 0) {
            $bestBuy = $this->buyHeap->top();
            if ($bestBuy['price'] < $price) {
                break;
            }
            $this->buyHeap->extract();

            $matchedQty = min($quantity, $bestBuy['remaining']);
            $trades[] = [
                'buy_id' => $bestBuy['id'],
                'price' => $bestBuy['price'],
                'qty' => $matchedQty,
            ];
            $quantity -= $matchedQty;
            $bestBuy['remaining'] -= $matchedQty;

            if ($bestBuy['remaining'] > 0) {
                $buyId = $bestBuy['id'];
                $this->buyOrders[$buyId]['remaining'] = $bestBuy['remaining'];
                $this->buyHeap->insert($this->buyOrders[$buyId], [$bestBuy['price'], -$bestBuy['seq']]);
            } else {
                unset($this->buyOrders[$bestBuy['id']]);
            }
        }

        if ($quantity > 0) {
            $seq = $this->seq++;
            $this->sellOrders[$id] = [
                'id' => $id, 'price' => $price, 'remaining' => $quantity, 'seq' => $seq,
            ];
            $this->sellHeap->insert($this->sellOrders[$id], [-$price, -$seq]);
        }

        return $trades;
    }

    public function getBuyDepth(): array
    {
        $agg = [];
        foreach ($this->buyOrders as $o) {
            $key = (string) $o['price'];
            $agg[$key] = ($agg[$key] ?? 0) + $o['remaining'];
        }
        krsort($agg, SORT_NUMERIC);
        $result = [];
        foreach ($agg as $price => $qty) {
            $result[] = ['price' => (int) $price, 'total_qty' => $qty];
        }
        return $result;
    }

    public function getSellDepth(): array
    {
        $agg = [];
        foreach ($this->sellOrders as $o) {
            $key = (string) $o['price'];
            $agg[$key] = ($agg[$key] ?? 0) + $o['remaining'];
        }
        ksort($agg, SORT_NUMERIC);
        $result = [];
        foreach ($agg as $price => $qty) {
            $result[] = ['price' => (int) $price, 'total_qty' => $qty];
        }
        return $result;
    }
}
