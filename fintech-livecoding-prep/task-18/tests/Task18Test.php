<?php

namespace FintechLiveCoding\Task18;

use PHPUnit\Framework\TestCase;

class Task18Test extends TestCase
{
    private PaymentStateMachine $machine;

    protected function setUp(): void
    {
        $this->machine = new PaymentStateMachine();
    }

    public function test_valid_transition(): void
    {
        $this->machine->transition('pay_1', PaymentStatus::REQUIRES_CONFIRMATION);
        self::assertSame(PaymentStatus::REQUIRES_CONFIRMATION, $this->machine->getStatus('pay_1'));
    }

    public function test_throws_on_invalid_transition(): void
    {
        $this->machine->transition('pay_1', PaymentStatus::REQUIRES_CONFIRMATION);

        $this->expectException(InvalidTransitionException::class);
        $this->machine->transition('pay_1', PaymentStatus::SUCCEEDED);
    }

    public function test_full_lifecycle(): void
    {
        $this->machine->transition('pay_1', PaymentStatus::REQUIRES_CONFIRMATION);
        $this->machine->transition('pay_1', PaymentStatus::PROCESSING);
        $this->machine->transition('pay_1', PaymentStatus::SUCCEEDED);

        self::assertSame(PaymentStatus::SUCCEEDED, $this->machine->getStatus('pay_1'));
    }

    public function test_succeeded_to_refunded(): void
    {
        $this->machine->transition('pay_1', PaymentStatus::REQUIRES_CONFIRMATION);
        $this->machine->transition('pay_1', PaymentStatus::PROCESSING);
        $this->machine->transition('pay_1', PaymentStatus::SUCCEEDED);
        $this->machine->transition('pay_1', PaymentStatus::REFUNDED);

        self::assertSame(PaymentStatus::REFUNDED, $this->machine->getStatus('pay_1'));
    }

    public function test_cancel_from_requires_payment_method(): void
    {
        $this->machine->transition('pay_1', PaymentStatus::CANCELED);
        self::assertSame(PaymentStatus::CANCELED, $this->machine->getStatus('pay_1'));
    }

    public function test_cannot_cancel_from_processing(): void
    {
        $this->machine->transition('pay_1', PaymentStatus::REQUIRES_CONFIRMATION);
        $this->machine->transition('pay_1', PaymentStatus::PROCESSING);

        $this->expectException(InvalidTransitionException::class);
        $this->machine->transition('pay_1', PaymentStatus::CANCELED);
    }

    public function test_get_valid_transitions(): void
    {
        $transitions = $this->machine->getValidTransitions('pay_1');
        self::assertContains(PaymentStatus::REQUIRES_CONFIRMATION, $transitions);
        self::assertContains(PaymentStatus::CANCELED, $transitions);
        self::assertNotContains(PaymentStatus::SUCCEEDED, $transitions);
    }

    public function test_partial_refund_then_full_refund(): void
    {
        $this->machine->transition('pay_1', PaymentStatus::REQUIRES_CONFIRMATION);
        $this->machine->transition('pay_1', PaymentStatus::PROCESSING);
        $this->machine->transition('pay_1', PaymentStatus::SUCCEEDED);

        $this->machine->transition('pay_1', PaymentStatus::PARTIALLY_REFUNDED);
        $this->machine->transition('pay_1', PaymentStatus::REFUNDED);

        self::assertSame(PaymentStatus::REFUNDED, $this->machine->getStatus('pay_1'));
    }

    public function test_can_transition_returns_bool(): void
    {
        self::assertTrue($this->machine->canTransition('pay_1', PaymentStatus::REQUIRES_CONFIRMATION));
        self::assertFalse($this->machine->canTransition('pay_1', PaymentStatus::SUCCEEDED));
    }

    // ─── PHP Language: match expression, enum with methods ─────────────

    public function test_payment_status_enum_has_transitions_method(): void
    {
        $transitions = PaymentStatus::REQUIRES_PAYMENT_METHOD->transitions();
        self::assertContains(PaymentStatus::REQUIRES_CONFIRMATION, $transitions);
        self::assertContains(PaymentStatus::CANCELED, $transitions);
    }

    public function test_enum_transitions_use_match(): void
    {
        $transitions = PaymentStatus::SUCCEEDED->transitions();
        self::assertContains(PaymentStatus::REFUNDED, $transitions);
        self::assertContains(PaymentStatus::PARTIALLY_REFUNDED, $transitions);
    }

    public function test_state_is_immutable_after_transition(): void
    {
        $this->machine->transition('pay_imm', PaymentStatus::REQUIRES_CONFIRMATION);
        $this->machine->transition('pay_imm', PaymentStatus::PROCESSING);
        $this->machine->transition('pay_imm', PaymentStatus::SUCCEEDED);

        self::assertSame(PaymentStatus::SUCCEEDED, $this->machine->getStatus('pay_imm'));
    }

    public function test_concurrency_conflict(): void
    {
        $this->machine->transition('pay_1', PaymentStatus::REQUIRES_CONFIRMATION);
        
        // Version should now be 1.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Concurrency conflict');
        
        // Attempt transition from version 0 (stale)
        $this->machine->transition('pay_1', PaymentStatus::PROCESSING, [], 0);
    }

    public function test_payment_transition_set_state(): void
    {
        $transition = new PaymentTransition(
            PaymentStatus::REQUIRES_PAYMENT_METHOD,
            PaymentStatus::REQUIRES_CONFIRMATION,
            new \DateTimeImmutable('2026-01-01'),
            ['foo' => 'bar']
        );

        // var_export uses __set_state if it exists
        $exported = var_export($transition, true);
        
        // Ensure the namespace is handled if eval is used, or just check the string
        self::assertStringContainsString('PaymentTransition::__set_state', $exported);
        
        $restored = eval("return $exported;");

        self::assertInstanceOf(PaymentTransition::class, $restored);
        self::assertSame(PaymentStatus::REQUIRES_PAYMENT_METHOD, $restored->from);
        self::assertSame(PaymentStatus::REQUIRES_CONFIRMATION, $restored->to);
        self::assertEquals(new \DateTimeImmutable('2026-01-01'), $restored->timestamp);
        self::assertSame(['foo' => 'bar'], $restored->context);
    }
}
