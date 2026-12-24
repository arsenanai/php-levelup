<?php

require_once __DIR__ . '/calculator.php';

class InvalidInputException extends Exception {}
class DigitCountOverflowException extends Exception {}
class DivisionByZeroException extends Exception {}

$passed = 0;
$failed = 0;

function test(string $label, callable $fn): void {
    global $passed, $failed;
    try {
        $fn();
        echo "  PASS: $label\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  FAIL: $label - " . $e->getMessage() . "\n";
        $failed++;
    }
}

function assertSame($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) {
        throw new RuntimeException(
            $msg ?: "Expected " . var_export($expected, true) . ", got " . var_export($actual, true)
        );
    }
}

function assertThrows(string $exceptionClass, callable $fn): void {
    try {
        $fn();
        throw new RuntimeException("Expected $exceptionClass but no exception was thrown");
    } catch (Throwable $e) {
        if (!$e instanceof $exceptionClass) {
            throw new RuntimeException(
                "Expected $exceptionClass, got " . get_class($e) . ": " . $e->getMessage()
            );
        }
    }
}

echo "Testing FluentCalculator...\n";

// Basic number tests
echo "\n--- Basic Number Tests ---\n";
test('zero() returns 0', fn() => assertSame(0, FluentCalculator::init()->zero()));
test('one() returns 1', fn() => assertSame(1, FluentCalculator::init()->one()));
test('two() returns 2', fn() => assertSame(2, FluentCalculator::init()->two()));
test('three() returns 3', fn() => assertSame(3, FluentCalculator::init()->three()));
test('four() returns 4', fn() => assertSame(4, FluentCalculator::init()->four()));
test('five() returns 5', fn() => assertSame(5, FluentCalculator::init()->five()));
test('six() returns 6', fn() => assertSame(6, FluentCalculator::init()->six()));
test('seven() returns 7', fn() => assertSame(7, FluentCalculator::init()->seven()));
test('eight() returns 8', fn() => assertSame(8, FluentCalculator::init()->eight()));
test('nine() returns 9', fn() => assertSame(9, FluentCalculator::init()->nine()));
test('one->zero() returns 10', fn() => assertSame(10, FluentCalculator::init()->one->zero()));
test('one->two->three() returns 123', fn() => assertSame(123, FluentCalculator::init()->one->two->three()));
test('nine->nine->nine... (9 digits) returns 999999999', fn() => assertSame(999999999, FluentCalculator::init()->nine->nine->nine->nine->nine->nine->nine->nine->nine()));

// Basic operation tests
echo "\n--- Basic Operation Tests ---\n";
test('two->one->plus->three() = 24', fn() => assertSame(24, FluentCalculator::init()->two->one->plus->three()));
test('one->minus->three() = -2', fn() => assertSame(-2, FluentCalculator::init()->one->minus->three()));
test('two->times->four->five() = 90', fn() => assertSame(90, FluentCalculator::init()->two->times->four->five()));
test('three->three->dividedBy->six() = 5', fn() => assertSame(5, FluentCalculator::init()->three->three->dividedBy->six()));

// Operation called as method (triggers evaluation)
echo "\n--- Operation as Method Call Tests ---\n";
test('two->one->plus->three->times() = 24', fn() => assertSame(24, FluentCalculator::init()->two->one->plus->three->times()));
test('one->minus->three->times() = -2', fn() => assertSame(-2, FluentCalculator::init()->one->minus->three->times()));
test('two->times->four->five->minus() = 90', fn() => assertSame(90, FluentCalculator::init()->two->times->four->five->minus()));
test('three->three->dividedBy->six->dividedBy() = 5', fn() => assertSame(5, FluentCalculator::init()->three->three->dividedBy->six->dividedBy()));

// More complex chains
echo "\n--- Complex Chain Tests ---\n";
test('two->one->plus->dividedBy->three() = 7', fn() => assertSame(7, FluentCalculator::init()->two->one->plus->dividedBy->three()));
test('one->zero->times->minus->three->three() = -23', fn() => assertSame(-23, FluentCalculator::init()->one->zero->times->minus->three->three()));
test('two->times->minus->four->five->seven() = -455', fn() => assertSame(-455, FluentCalculator::init()->two->times->minus->four->five->seven()));

// Negative numbers
echo "\n--- Negative Number Tests ---\n";
test('minus->three->zero() = -30', fn() => assertSame(-30, FluentCalculator::init()->minus->three->zero()));

// Long chains from the test
echo "\n--- Long Chain Tests ---\n";
test('1+2/3*10-3+8 = 15', fn() => assertSame(
    15,
    FluentCalculator::init()->one->plus->two->dividedBy->three->times->one->zero->minus->three->plus->eight()
));
test('10+7+4+1+0+2+9+5+8+6+3 = 55', fn() => assertSame(
    55,
    FluentCalculator::init()->one->zero->plus->seven->plus->four->plus->one->plus->zero->plus->two->plus->nine->plus->five->plus->eight->plus->six->plus->three()
));
test('5-1-9-2-8-7-3-10-0 = -35', fn() => assertSame(
    -35,
    FluentCalculator::init()->five->minus->one->minus->nine->minus->two->minus->eight->minus->seven->minus->three->minus->one->zero->minus->zero()
));
test('7*3*2*9*1*8*4*6*5 = 362880', fn() => assertSame(
    362880,
    FluentCalculator::init()->seven->times->three->times->two->times->nine->times->one->times->eight->times->four->times->six->times->five()
));
test('10/1/2/5/6/7/4 = 0', fn() => assertSame(
    0,
    FluentCalculator::init()->one->zero->dividedBy->one->dividedBy->two->dividedBy->five->dividedBy->six->dividedBy->seven->dividedBy->four()
));
test('0+3+1 = 4', fn() => assertSame(4, FluentCalculator::init()->zero->plus->three->plus->one()));
test('1-10/9+3*7 = 14', fn() => assertSame(
    14,
    FluentCalculator::init()->one->minus->one->zero->dividedBy->nine->plus->three->times->seven()
));
test('3/6*10+3-7 = -4', fn() => assertSame(
    -4,
    FluentCalculator::init()->three->dividedBy->six->times->one->zero->plus->three->minus->seven()
));

// Exception tests
echo "\n--- Exception Tests ---\n";
test('InvalidInputException: limit', fn() => assertThrows(InvalidInputException::class, fn() => FluentCalculator::init()->limit()));
test('InvalidInputException: power', fn() => assertThrows(InvalidInputException::class, fn() => FluentCalculator::init()->power()));
test('InvalidInputException: sin', fn() => assertThrows(InvalidInputException::class, fn() => FluentCalculator::init()->sin()));
test('InvalidInputException: cos', fn() => assertThrows(InvalidInputException::class, fn() => FluentCalculator::init()->cos()));
test('DigitCountOverflowException: 10 digits', fn() => assertThrows(DigitCountOverflowException::class, fn() => FluentCalculator::init()->one->two->three->four->five->six->seven->eight->nine->zero()));
test('DigitCountOverflowException: 9 digits + op + 2 more', fn() => assertThrows(DigitCountOverflowException::class, fn() => FluentCalculator::init()->one->two->three->four->five->six->seven->eight->nine->times->one->two()));
test('DigitCountOverflowException: 999999999 + 1', fn() => assertThrows(DigitCountOverflowException::class, fn() => FluentCalculator::init()->nine->nine->nine->nine->nine->nine->nine->nine->nine->plus->one()));
test('DigitCountOverflowException: 100000 * 100000', fn() => assertThrows(DigitCountOverflowException::class, fn() => FluentCalculator::init()->one->zero->zero->zero->zero->zero->times->one->zero->zero->zero->zero->zero()));

// User's failing tests
echo "\n--- User's Failing Tests ---\n";
test('DivisionByZeroException in long chain', fn() => assertThrows(DivisionByZeroException::class, fn() => FluentCalculator::init()->four->dividedBy->five->zero->minus->dividedBy->two->plus->seven->nine->one->plus->four->times->times->dividedBy->six->times->one->five->three->three->dividedBy->zero->times->zero->nine->five->minus->plus->plus->plus()));
test('one->plus->two->minus->times->zero->times->four() = 0', fn() => assertSame(0, FluentCalculator::init()->one->plus->two->minus->times->zero->times->four()));
test('plus->one->five->three->three->zero->minus->eight->eight->times->times->two->plus->plus->times->two->eight->one->four->dividedBy->times() = 85781976', fn() => assertSame(85781976, FluentCalculator::init()->plus->one->five->three->three->zero->minus->eight->eight->times->times->two->plus->plus->times->two->eight->one->four->dividedBy->times()));

// Summary
echo "\n" . str_repeat('=', 40) . "\n";
echo "Results: $passed passed, $failed failed\n";
if ($failed === 0) {
    echo "All tests passed!\n";
} else {
    echo "Some tests failed.\n";
    exit(1);
}
