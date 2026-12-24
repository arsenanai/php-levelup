<?php

namespace FintechLiveCoding\Task06;

use PHPUnit\Framework\TestCase;

class Task06Test extends TestCase
{
    private MerchantSearchAutocomplete $search;

    protected function setUp(): void
    {
        $this->search = new MerchantSearchAutocomplete();
        $this->search->indexMerchant('Starbucks Coffee', 100);
        $this->search->indexMerchant('Starbucks Reserve', 50);
        $this->search->indexMerchant('Staples', 200);
        $this->search->indexMerchant('Amazon', 500);
    }

    public function test_suggests_matching_prefix(): void
    {
        $results = $this->search->suggest('Sta', 5);
        self::assertNotEmpty($results);
        self::assertStringStartsWith('Sta', $results[0]);
    }

    public function test_returns_empty_for_no_match(): void
    {
        self::assertEmpty($this->search->suggest('Xyz', 5));
    }

    public function test_limits_results(): void
    {
        self::assertCount(2, $this->search->suggest('St', 2));
    }

    public function test_sorts_by_frequency_descending(): void
    {
        // Staples(200) should come before Starbucks(100)
        $results = $this->search->suggest('St', 5);
        self::assertSame('Staples', $results[0]);
    }

    public function test_case_insensitive(): void
    {
        $lower = $this->search->suggest('sta', 5);
        $upper = $this->search->suggest('STA', 5);
        self::assertSame($lower, $upper);
    }

    public function test_exact_prefix_ranked_first(): void
    {
        $this->search->indexMerchant('Amazon Web Services', 300);
        $this->search->indexMerchant('Amazon Fresh', 200);

        $results = $this->search->suggest('Amazon', 5);
        self::assertSame('Amazon', $results[0]);
    }

    public function test_exact_prefix_ranked_first_even_with_lower_frequency(): void
    {
        $this->search->indexMerchant('Aaaa', 10);
        $this->search->indexMerchant('Aaaaaa', 100);

        $results = $this->search->suggest('Aaaa', 5);
        self::assertSame('Aaaa', $results[0], 'Exact match should come first despite lower frequency');
    }

    public function test_record_selection_boosts_ranking(): void
    {
        $before = $this->search->suggest('Starbucks', 5);

        for ($i = 0; $i < 60; $i++) {
            $this->search->recordSelection('Starbucks Reserve');
        }
        $after = $this->search->suggest('Starbucks', 5);

        self::assertNotSame($before, $after);
    }

    public function test_returns_all_matching_when_fewer_than_limit(): void
    {
        $results = $this->search->suggest('Am', 100);
        self::assertCount(1, $results);
    }
}
