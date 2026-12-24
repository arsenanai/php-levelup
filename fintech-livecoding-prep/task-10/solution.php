<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task10;

class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {}
}

class TransferResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message = '',
    ) {}
}

class WalletTransferService
{
    private array $balances = [];
    private array $locks = [];
    private array $auditLog = [];

    public function __construct()
    {
        $this->balances = [
            'wallet_a' => 0,
            'wallet_b' => 0,
            'wallet_c' => 0,
        ];
    }

    public function transfer(string $fromWalletId, string $toWalletId, Money $amount): TransferResult
    {
        if ($fromWalletId === $toWalletId) {
            throw new \InvalidArgumentException('Cannot transfer to the same wallet');
        }
        if ($amount->amount <= 0) {
            throw new \InvalidArgumentException('Amount must be positive');
        }

        $wallets = [$fromWalletId, $toWalletId];
        sort($wallets);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $acquired = [];
            foreach ($wallets as $w) {
                if (!isset($this->locks[$w])) {
                    $this->locks[$w] = true;
                    $acquired[] = $w;
                } else {
                    foreach ($acquired as $rw) { unset($this->locks[$rw]); }
                    usleep(50 * ($attempt + 1));
                    continue 2;
                }
            }

            try {
                if (!isset($this->balances[$fromWalletId]) || $this->balances[$fromWalletId] < $amount->amount) {
                    throw new \RuntimeException('Insufficient funds');
                }
                $this->balances[$fromWalletId] -= $amount->amount;
                $this->balances[$toWalletId] = ($this->balances[$toWalletId] ?? 0) + $amount->amount;

                $this->auditLog[] = [
                    'from' => $fromWalletId,
                    'to' => $toWalletId,
                    'amount' => $amount->amount,
                    'currency' => $amount->currency,
                    'timestamp' => new \DateTimeImmutable(),
                ];

                return new TransferResult(true, 'Transfer completed');
            } finally {
                foreach ($acquired as $w) {
                    unset($this->locks[$w]);
                }
            }
        }

        throw new \RuntimeException('Failed to acquire locks after retries');
    }

    public function getBalance(string $walletId): Money
    {
        return new Money($this->balances[$walletId] ?? 0, 'USD');
    }

    public function getAuditLog(): array
    {
        return $this->auditLog;
    }
}
