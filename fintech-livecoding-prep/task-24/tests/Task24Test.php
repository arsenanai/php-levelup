<?php

namespace FintechLiveCoding\Task24;

use PHPUnit\Framework\TestCase;

class Task24Test extends TestCase
{
    private GatewayLoadBalancer $lb;

    protected function setUp(): void
    {
        $this->lb = new GatewayLoadBalancer();
        $this->lb->addTarget('gw_a', 'https://api-a.com', 3);
        $this->lb->addTarget('gw_b', 'https://api-b.com', 1);
    }

    public function test_weighted_round_robin_distribution(): void
    {
        $results = [];
        for ($i = 0; $i < 8; $i++) {
            $results[] = $this->lb->getNextTarget();
        }

        $aCount = count(array_filter($results, fn($r) => $r === 'gw_a'));
        $bCount = count(array_filter($results, fn($r) => $r === 'gw_b'));

        self::assertSame(6, $aCount);
        self::assertSame(2, $bCount);
    }

    public function test_skips_unhealthy_targets(): void
    {
        $this->lb->markUnhealthy('gw_a');

        for ($i = 0; $i < 5; $i++) {
            self::assertSame('gw_b', $this->lb->getNextTarget());
        }
    }

    public function test_healthy_target_returns_to_rotation(): void
    {
        $this->lb->markUnhealthy('gw_a');
        $this->lb->markHealthy('gw_a');

        self::assertSame('gw_a', $this->lb->getNextTarget());
    }

    public function test_returns_null_when_all_unhealthy(): void
    {
        $this->lb->markUnhealthy('gw_a');
        $this->lb->markUnhealthy('gw_b');

        self::assertNull($this->lb->getNextTarget());
    }

    public function test_dynamic_add(): void
    {
        $this->lb->addTarget('gw_c', 'https://api-c.com', 2);

        $results = [];
        for ($i = 0; $i < 6; $i++) {
            $results[] = $this->lb->getNextTarget();
        }

        self::assertContains('gw_c', $results);
    }

    public function test_remove_target(): void
    {
        $this->lb->removeTarget('gw_b');

        for ($i = 0; $i < 5; $i++) {
            self::assertSame('gw_a', $this->lb->getNextTarget());
        }
    }

    public function test_get_targets(): void
    {
        $targets = $this->lb->getTargets();
        self::assertCount(2, $targets);
        self::assertArrayHasKey('gw_a', $targets);
        self::assertArrayHasKey('gw_b', $targets);
    }
}
