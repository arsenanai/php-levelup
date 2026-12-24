<?php

namespace FintechLiveCoding\Task13;

use PHPUnit\Framework\TestCase;

class Task13Test extends TestCase
{
    private WalletRepository $repo;

    protected function setUp(): void
    {
        $this->repo = new WalletRepository();
        $this->repo->beginTransaction();
        $this->repo->updateBalance('wallet_1', 10000);
        $this->repo->commit();
    }

    public function test_find_and_lock_returns_wallet(): void
    {
        $this->repo->beginTransaction();
        $wallet = $this->repo->findAndLock('wallet_1');
        $this->repo->commit();

        self::assertNotNull($wallet);
        self::assertSame(10000, $wallet['balance']);
    }

    public function test_locked_row_returns_null_for_other_transaction(): void
    {
        $this->repo->beginTransaction();
        $this->repo->findAndLock('wallet_1');

        $this->repo->beginTransaction();
        $locked = $this->repo->findAndLock('wallet_1');
        $this->repo->rollback();
        $this->repo->rollback();

        self::assertNull($locked);
    }

    public function test_commit_releases_lock(): void
    {
        $this->repo->beginTransaction();
        $this->repo->findAndLock('wallet_1');
        $this->repo->commit();

        $this->repo->beginTransaction();
        $wallet = $this->repo->findAndLock('wallet_1');
        $this->repo->commit();

        self::assertNotNull($wallet);
    }

    public function test_rollback_releases_lock(): void
    {
        $this->repo->beginTransaction();
        $this->repo->findAndLock('wallet_1');
        $this->repo->rollback();

        $this->repo->beginTransaction();
        $wallet = $this->repo->findAndLock('wallet_1');
        $this->repo->commit();

        self::assertNotNull($wallet);
    }

    public function test_update_balance_is_atomic(): void
    {
        $this->repo->beginTransaction();
        $wallet = $this->repo->findAndLock('wallet_1');
        $this->repo->updateBalance('wallet_1', $wallet['balance'] - 5000);
        $this->repo->commit();

        $this->repo->beginTransaction();
        $wallet = $this->repo->findAndLock('wallet_1');
        $this->repo->rollback();

        self::assertSame(5000, $wallet['balance']);
    }

    public function test_add_operation_records_audit_trail(): void
    {
        $this->repo->beginTransaction();
        $this->repo->findAndLock('wallet_1');
        $op = new Operation('op_1', 'wallet_1', 'debit', 5000, new \DateTimeImmutable());
        $this->repo->addOperation($op);
        $this->repo->commit();

        $this->repo->beginTransaction();
        $wallet = $this->repo->findAndLock('wallet_1');
        $this->repo->rollback();

        self::assertSame(5000, $wallet['balance']);
    }

    public function test_rollback_discards_changes(): void
    {
        $this->repo->beginTransaction();
        $this->repo->findAndLock('wallet_1');
        $this->repo->updateBalance('wallet_1', 0);
        $this->repo->rollback();

        $this->repo->beginTransaction();
        $wallet = $this->repo->findAndLock('wallet_1');
        $this->repo->commit();

        self::assertSame(10000, $wallet['balance']);
    }

    public function test_detects_deadlock(): void
    {
        $this->repo->beginTransaction(); // Root transaction
        $this->repo->updateBalance('wallet_2', 5000);
        $this->repo->commit();

        // Simulate two "sessions" using nested transactions
        // Tx 1
        $this->repo->beginTransaction();
        $this->repo->findAndLock('wallet_1');

        // Tx 2
        $this->repo->beginTransaction();
        $this->repo->findAndLock('wallet_2');

        // Tx 1 tries to lock wallet_2 (waits for Tx 2)
        // We need to switch back to Tx 1 context. In this sim, we can't really.
        // But we can simulate by calling findAndLock while Tx 2 is active,
        // IF we had a way to specify WHICH transaction is calling.
        
        // Since the current implementation uses txLevel, Tx 2 is level 2.
        // If Tx 2 tries to lock wallet_1, it's Tx 2 waiting for Tx 1.
        $this->repo->findAndLock('wallet_1'); 

        // Now Tx 1 (level 1) tries to lock wallet_2.
        // But our sim only knows about the current txLevel.
        
        // Let's manually manipulate the state to simulate the wait-for graph.
        $reflection = new \ReflectionClass($this->repo);
        $waitersProp = $reflection->getProperty('lockWaiters');
        $waitersProp->setAccessible(true);
        $waitersProp->setValue($this->repo, ['wallet_1' => 'wallet_2']);
        
        // Now 'wallet_1' (held by Tx 1) waits for 'wallet_2' (held by Tx 2).
        // If Tx 2 tries to lock 'wallet_1', it should detect deadlock.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Deadlock detected');
        $this->repo->findAndLock('wallet_1');
    }
}
