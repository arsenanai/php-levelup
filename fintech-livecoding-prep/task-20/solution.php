<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task20;

class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {}

    public function __toString(): string
    {
        $decimals = match ($this->currency) {
            'JPY', 'KRW', 'VND' => 0,
            'BHD', 'JOD', 'KWD', 'OMR' => 3,
            'BTC', 'ETH' => 8,
            default => 2,
        };
        if ($decimals === 0) {
            return "{$this->amount} {$this->currency}";
        }
        $divisor = 10 ** $decimals;
        $whole = intdiv($this->amount, $divisor);
        $fraction = abs($this->amount % $divisor);
        return sprintf('%d.%0' . $decimals . 'd %s', $whole, $fraction, $this->currency);
    }

    public function __serialize(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency];
    }

    public function __unserialize(array $data): void
    {
        $reflection = new \ReflectionClass($this);
        $propAmount = $reflection->getProperty('amount');
        $propAmount->setAccessible(true);
        $propAmount->setValue($this, $data['amount']);
        
        $propCurrency = $reflection->getProperty('currency');
        $propCurrency->setAccessible(true);
        $propCurrency->setValue($this, $data['currency']);
    }
}

interface ExchangeRateProvider
{
    public function getRate(string $from, string $to): string;
}

class VersionConflictException extends \RuntimeException {}
class InsufficientFundsException extends \RuntimeException {}

class MultiCurrencyWallet
{
    private array $wallets = [];
    private array $holds = [];

    private function fail(string $message): never
    {
        throw new \RuntimeException($message);
    }

    private function failInsufficientFunds(string $message): never
    {
        throw new InsufficientFundsException($message);
    }

    public function deposit(string $walletId, Money $amount): void
    {
        if (!isset($this->wallets[$walletId])) {
            $this->wallets[$walletId] = ['currencies' => [], 'version' => 0, 'holds' => []];
        }
        $cur = $amount->currency;
        $this->wallets[$walletId]['currencies'][$cur] = ($this->wallets[$walletId]['currencies'][$cur] ?? 0) + $amount->amount;
    }

    public function withdraw(string $walletId, Money $amount, int $expectedVersion): void
    {
        if (!isset($this->wallets[$walletId])) {
            $this->fail('Wallet not found');
        }
        if ($this->wallets[$walletId]['version'] !== $expectedVersion) {
            throw new VersionConflictException('Version mismatch');
        }
        $cur = $amount->currency;
        $available = $this->wallets[$walletId]['currencies'][$cur] ?? 0;
        $held = $this->wallets[$walletId]['holds'][$cur] ?? 0;
        if ($available - $held < $amount->amount) {
            $this->failInsufficientFunds('Insufficient funds');
        }
        $this->wallets[$walletId]['currencies'][$cur] -= $amount->amount;
        $this->wallets[$walletId]['version']++;
    }

    public function hold(string $walletId, Money $amount): string
    {
        if (!isset($this->wallets[$walletId])) {
            $this->fail('Wallet not found');
        }
        $cur = $amount->currency;
        $available = $this->wallets[$walletId]['currencies'][$cur] ?? 0;
        $held = $this->wallets[$walletId]['holds'][$cur] ?? 0;
        if ($available - $held < $amount->amount) {
            $this->failInsufficientFunds('Insufficient funds for hold');
        }
        $holdId = 'hold_' . bin2hex(random_bytes(8));
        $this->wallets[$walletId]['holds'][$cur] = ($this->wallets[$walletId]['holds'][$cur] ?? 0) + $amount->amount;
        $this->holds[$holdId] = ['walletId' => $walletId, 'currency' => $cur, 'amount' => $amount->amount];
        return $holdId;
    }

    public function releaseHold(string $holdId): void
    {
        if (!isset($this->holds[$holdId])) {
            $this->fail('Hold not found');
        }
        $hold = $this->holds[$holdId];
        $this->wallets[$hold['walletId']]['holds'][$hold['currency']] -= $hold['amount'];
        unset($this->holds[$holdId]);
    }

    public function captureHold(string $holdId): void
    {
        if (!isset($this->holds[$holdId])) {
            $this->fail('Hold not found');
        }
        $hold = $this->holds[$holdId];
        $this->wallets[$hold['walletId']]['holds'][$hold['currency']] -= $hold['amount'];
        $this->wallets[$hold['walletId']]['currencies'][$hold['currency']] -= $hold['amount'];
        unset($this->holds[$holdId]);
    }

    public function getBalances(string $walletId): array
    {
        if (!isset($this->wallets[$walletId])) {
            return [];
        }
        $result = [];
        foreach ($this->wallets[$walletId]['currencies'] as $cur => $amount) {
            $result[] = ['currency' => $cur, 'amount' => $amount];
        }
        return $result;
    }

    public function getTotalInBaseCurrency(string $walletId, string $baseCurrency, ExchangeRateProvider $rates): Money
    {
        if (!isset($this->wallets[$walletId])) {
            return new Money(0, $baseCurrency);
        }
        $total = '0';
        foreach ($this->wallets[$walletId]['currencies'] as $cur => $amount) {
            if ($cur === $baseCurrency) {
                $total = bcadd($total, (string)$amount, 0);
            } else {
                $rate = $rates->getRate($cur, $baseCurrency);
                $converted = bcmul((string)$amount, $rate, 0);
                $total = bcadd($total, $converted, 0);
            }
        }
        return new Money((int)$total, $baseCurrency);
    }
}
