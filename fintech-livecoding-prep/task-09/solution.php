<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task09;

class DistributedLockManager
{
    private array $locks = [];
    private int $fencingTokenCounter = 0;

    public function acquire(string $resource, string $owner, int $ttlMs): bool
    {
        $now = microtime(true) * 1000;

        if (isset($this->locks[$resource])) {
            $lock = $this->locks[$resource];
            if ($lock['owner'] === $owner) {
                $this->locks[$resource]['expires'] = $now + $ttlMs;
                return true;
            }
            if ($now < $lock['expires']) {
                return false;
            }
        }

        $this->fencingTokenCounter++;
        $this->locks[$resource] = [
            'owner' => $owner,
            'expires' => $now + $ttlMs,
            'fencingToken' => $this->fencingTokenCounter,
        ];
        return true;
    }

    public function release(string $resource, string $owner): bool
    {
        if (!isset($this->locks[$resource])) {
            return false;
        }
        if ($this->locks[$resource]['owner'] !== $owner) {
            return false;
        }
        unset($this->locks[$resource]);
        return true;
    }

    public function extend(string $resource, string $owner, int $additionalTtlMs): bool
    {
        $now = microtime(true) * 1000;

        if (!isset($this->locks[$resource])) {
            return false;
        }
        if ($this->locks[$resource]['owner'] !== $owner) {
            return false;
        }
        if ($now >= $this->locks[$resource]['expires']) {
            return false;
        }

        $this->locks[$resource]['expires'] = $now + $additionalTtlMs;
        return true;
    }

    public function getFencingToken(string $resource): ?int
    {
        if (!isset($this->locks[$resource])) {
            return null;
        }
        return $this->locks[$resource]['fencingToken'];
    }
}

class LockProxy
{
    private object $target;
    private DistributedLockManager $locker;
    private string $resource;
    private string $owner;

    public function __construct(object $target, DistributedLockManager $locker, string $resource, string $owner)
    {
        $this->target = $target;
        $this->locker = $locker;
        $this->resource = $resource;
        $this->owner = $owner;
    }

    public function __call(string $name, array $arguments): mixed
    {
        if (!$this->locker->acquire($this->resource, $this->owner, 10000)) {
            throw new \RuntimeException("Could not acquire lock for resource: {$this->resource}");
        }
        try {
            return $this->target->{$name}(...$arguments);
        } finally {
            $this->locker->release($this->resource, $this->owner);
        }
    }

    public static function __callStatic(string $name, array $arguments): mixed
    {
        throw new \RuntimeException('Static proxy not implemented');
    }
}
