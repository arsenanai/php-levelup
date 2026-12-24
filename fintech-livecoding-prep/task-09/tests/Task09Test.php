<?php

namespace FintechLiveCoding\Task09;

use PHPUnit\Framework\TestCase;

class Task09Test extends TestCase
{
    private DistributedLockManager $locker;

    protected function setUp(): void
    {
        $this->locker = new DistributedLockManager();
    }

    public function test_acquires_lock(): void
    {
        self::assertTrue($this->locker->acquire('resource:1', 'owner_a', 1000));
    }

    public function test_prevents_concurrent_acquisition(): void
    {
        $this->locker->acquire('resource:1', 'owner_a', 1000);
        self::assertFalse($this->locker->acquire('resource:1', 'owner_b', 1000));
    }

    public function test_releases_lock(): void
    {
        $this->locker->acquire('resource:1', 'owner_a', 1000);
        $this->locker->release('resource:1', 'owner_a');
        self::assertTrue($this->locker->acquire('resource:1', 'owner_b', 1000));
    }

    public function test_only_owner_can_release(): void
    {
        $this->locker->acquire('resource:1', 'owner_a', 1000);
        self::assertFalse($this->locker->release('resource:1', 'owner_b'));
    }

    public function test_lock_expires_after_ttl(): void
    {
        $this->locker->acquire('resource:1', 'owner_a', 100);
        usleep(200_000);
        self::assertTrue($this->locker->acquire('resource:1', 'owner_b', 1000));
    }

    public function test_extends_lock_ttl(): void
    {
        $this->locker->acquire('resource:1', 'owner_a', 1000);
        self::assertTrue($this->locker->extend('resource:1', 'owner_a', 2000));
    }

    public function test_non_owner_cannot_extend(): void
    {
        $this->locker->acquire('resource:1', 'owner_a', 1000);
        self::assertFalse($this->locker->extend('resource:1', 'owner_b', 2000));
    }

    public function test_independent_resources(): void
    {
        $this->locker->acquire('resource:1', 'owner_a', 1000);
        self::assertTrue($this->locker->acquire('resource:2', 'owner_b', 1000));
    }

    // ─── PHP Language: Magic methods ───────────────────────────────────

    public function test_lock_proxy_forwards_call_via_magic_call(): void
    {
        $locker = new DistributedLockManager();
        $service = new class {
            public function doWork(): string { return 'done'; }
        };

        $proxy = new LockProxy($service, $locker, 'resource:x', 'proxy_owner');
        $result = $proxy->doWork();
        self::assertSame('done', $result);
    }

    public function test_lock_proxy_holds_lock_during_call(): void
    {
        $locker = new DistributedLockManager();
        $lockedDuringCall = false;
        $service = new class($locker) {
            public bool $lockedDuringCall = false;
            public function __construct(
                private DistributedLockManager $locker,
            ) {}
            public function checkLock(): void {
                $this->lockedDuringCall = !$this->locker->acquire('resource:y', 'intruder', 100);
            }
        };

        $proxy = new LockProxy($service, $locker, 'resource:y', 'proxy_owner');
        $proxy->checkLock();

        self::assertTrue($service->lockedDuringCall);
    }

    public function test_lock_proxy_releases_lock_after_call(): void
    {
        $locker = new DistributedLockManager();
        $service = new class {
            public function work(): void {}
        };

        $proxy = new LockProxy($service, $locker, 'resource:z', 'proxy_owner');
        $proxy->work();

        self::assertTrue($locker->acquire('resource:z', 'next', 100));
    }

    public function test_lock_proxy_releases_on_exception(): void
    {
        $locker = new DistributedLockManager();
        $service = new class {
            public function fail(): void { throw new \RuntimeException('oops'); }
        };

        $proxy = new LockProxy($service, $locker, 'resource:w', 'proxy_owner');
        try {
            $proxy->fail();
        } catch (\RuntimeException) {
        }

        self::assertTrue($locker->acquire('resource:w', 'recovery', 100));
    }

    public function test_lock_proxy_fails_if_lock_cannot_be_acquired(): void
    {
        $locker = new DistributedLockManager();
        $locker->acquire('resource:locked', 'other', 1000);

        $service = new class {
            public function work(): string { return 'should not happen'; }
        };

        $proxy = new LockProxy($service, $locker, 'resource:locked', 'proxy_owner');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Could not acquire lock');
        $proxy->work();
    }
}
