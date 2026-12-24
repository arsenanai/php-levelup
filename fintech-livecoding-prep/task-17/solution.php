<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task17;

class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {}
}

class Transaction
{
    public function __construct(
        public readonly string $id,
        public readonly string $merchantId,
        public readonly string $gateway,
        public readonly string $currency,
    ) {}
}

class CalculationResult
{
    public function __construct(
        public readonly Money $netAmount,
        public readonly int $feeAmount,
        public readonly string $calculatorName,
    ) {}
}

interface FeeCalculatorInterface
{
    public function calculate(Transaction $tx, Money $amount): CalculationResult;
    public function __invoke(Transaction $tx, Money $amount): CalculationResult;
}

class FeePipeline
{
    private array $calculators = [];

    public function addCalculator(FeeCalculatorInterface $calculator, int $priority): void
    {
        $this->calculators[] = ['calc' => $calculator, 'priority' => $priority];
    }

    public function process(Transaction $tx, Money $amount): Money
    {
        $current = $amount;
        $sorted = $this->sortedCalculators();
        foreach ($sorted as $item) {
            $result = $item['calc']->calculate($tx, $current);
            $current = $result->netAmount;
        }
        return $current;
    }

    public function breakdown(Transaction $tx, Money $amount): array
    {
        $fees = [];
        $current = $amount;
        $sorted = $this->sortedCalculators();
        foreach ($sorted as $item) {
            $result = $item['calc']->calculate($tx, $current);
            $fees[] = ['name' => $result->calculatorName, 'amount' => $result->feeAmount];
            $current = $result->netAmount;
        }
        return $fees;
    }

    private function sortedCalculators(): array
    {
        $sorted = $this->calculators;
        usort($sorted, fn($a, $b) => $a['priority'] <=> $b['priority']);
        return $sorted;
    }
}

class ProcessingFeeCalculator implements FeeCalculatorInterface
{
    public function __construct(
        private readonly int $basisPoints,
        private readonly int $flatCents,
    ) {}

    public function calculate(Transaction $tx, Money $amount): CalculationResult
    {
        $pctFee = intdiv($amount->amount * $this->basisPoints, 10000);
        $totalFee = $pctFee + $this->flatCents;
        $net = $amount->amount - $totalFee;
        return new CalculationResult(new Money(max(0, $net), $amount->currency), $totalFee, 'Processing Fee');
    }

    public function __invoke(Transaction $tx, Money $amount): CalculationResult
    {
        return $this->calculate($tx, $amount);
    }
}

class CrossBorderFeeCalculator implements FeeCalculatorInterface
{
    public function __construct(
        private readonly int $basisPoints,
    ) {}

    public function calculate(Transaction $tx, Money $amount): CalculationResult
    {
        $fee = intdiv($amount->amount * $this->basisPoints, 10000);
        $net = $amount->amount - $fee;
        return new CalculationResult(new Money(max(0, $net), $amount->currency), $fee, 'Cross-Border Fee');
    }

    public function __invoke(Transaction $tx, Money $amount): CalculationResult
    {
        return $this->calculate($tx, $amount);
    }
}

class FxMarkupCalculator implements FeeCalculatorInterface
{
    public function calculate(Transaction $tx, Money $amount): CalculationResult
    {
        return new CalculationResult($amount, 0, 'FX Markup');
    }

    public function __invoke(Transaction $tx, Money $amount): CalculationResult
    {
        return $this->calculate($tx, $amount);
    }
}
