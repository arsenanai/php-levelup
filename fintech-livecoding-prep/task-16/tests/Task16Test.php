<?php

namespace FintechLiveCoding\Task16;

use PHPUnit\Framework\TestCase;

class Task16Test extends TestCase
{
    private HashChainLedger $ledger;

    protected function setUp(): void
    {
        $this->ledger = new HashChainLedger();
    }

    public function test_append_returns_hash(): void
    {
        $hash = $this->ledger->append('acc_1', 'payment_100');
        self::assertNotEmpty($hash);
        self::assertSame(64, strlen($hash));
    }

    public function test_verify_chain_returns_true(): void
    {
        $this->ledger->append('acc_1', 'payment_100');
        $this->ledger->append('acc_1', 'payment_200');
        $this->ledger->append('acc_2', 'payment_300');

        self::assertTrue($this->ledger->verifyChain());
    }

    public function test_detects_tampered_entry(): void
    {
        $h1 = $this->ledger->append('acc_1', 'payment_100');
        $this->ledger->append('acc_1', 'payment_200');

        self::assertTrue($this->ledger->verifyChain());

        $ref = new \ReflectionClass($this->ledger);
        $prop = $ref->getProperty('entries');
        $prop->setAccessible(true);
        $entries = $prop->getValue($this->ledger);
        
        $original = $entries[$h1];
        // Replace with tampered entry (manually constructed with same hash but different data)
        $entries[$h1] = new LedgerEntry($original->accountId, 'tampered', $original->previousHash, $original->timestamp, $original->hash);
        
        $prop->setValue($this->ledger, $entries);

        self::assertFalse($this->ledger->verifyChain());
    }

    public function test_get_entry_by_hash(): void
    {
        $hash = $this->ledger->append('acc_1', 'payment_100');
        $entry = $this->ledger->getEntry($hash);

        self::assertInstanceOf(LedgerEntry::class, $entry);
        self::assertSame('acc_1', $entry->accountId);
        self::assertSame('payment_100', $entry->data);
    }

    public function test_unknown_hash_returns_null(): void
    {
        self::assertNull($this->ledger->getEntry('invalid_hash'));
    }

    public function test_get_last_hash(): void
    {
        $h1 = $this->ledger->append('acc_1', 'first');
        $h2 = $this->ledger->append('acc_1', 'second');

        self::assertSame($h2, $this->ledger->getLastHash());
    }

    public function test_genesis_entry_has_null_previous(): void
    {
        $hash = $this->ledger->append('acc_1', 'genesis');
        $entry = $this->ledger->getEntry($hash);

        self::assertNull($entry->previousHash);
    }

    public function test_subsequent_entries_link_to_previous(): void
    {
        $h1 = $this->ledger->append('acc_1', 'first');
        $h2 = $this->ledger->append('acc_1', 'second');
        $entry2 = $this->ledger->getEntry($h2);

        self::assertSame($h1, $entry2->previousHash);
    }

    public function test_ledger_entry_serialize_roundtrip(): void
    {
        $hash = $this->ledger->append('acc_1', 'test_data');
        $entry = $this->ledger->getEntry($hash);

        $serialized = serialize($entry);
        $restored = unserialize($serialized);

        self::assertInstanceOf(LedgerEntry::class, $restored);
        self::assertSame($entry->data, $restored->data);
        self::assertSame($entry->accountId, $restored->accountId);
    }

    public function test_debug_info_hides_sensitive_data(): void
    {
        $hash = $this->ledger->append('acc_1', 'secret_data');
        $entry = $this->ledger->getEntry($hash);
        
        $debug = $entry->__debugInfo();
        self::assertArrayHasKey('accountId', $debug);
        self::assertArrayHasKey('timestamp', $debug);
        self::assertArrayHasKey('hash', $debug);
        self::assertArrayNotHasKey('data', $debug);
        self::assertArrayNotHasKey('previousHash', $debug);
    }
}
