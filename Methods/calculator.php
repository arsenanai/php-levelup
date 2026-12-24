<?php

class FluentCalculator
{
    private const VALUES = [
        'zero' => 0, 'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4,
        'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9,
    ];

    private const OPERATIONS = ['plus', 'minus', 'times', 'dividedBy'];

    private int $result = 0;
    private string $operation = 'plus';
    private int $currentNumber = 0;
    private bool $hasDigits = false;
    private int $significantDigits = 0;

    private function __construct() {}

    public static function init(): self
    {
        return new self();
    }

    public static function __callStatic(string $name, array $args): int
    {
        $instance = new self();
        if (isset(self::VALUES[$name])) {
            $instance->appendDigit(self::VALUES[$name]);
        } elseif (!in_array($name, self::OPERATIONS, true)) {
            throw new InvalidInputException();
        }
        return $instance->evaluate();
    }

    public function __get(string $name): self
    {
        if (isset(self::VALUES[$name])) {
            $this->appendDigit(self::VALUES[$name]);
        } elseif (in_array($name, self::OPERATIONS, true)) {
            if ($this->hasDigits) {
                $this->applyOperation();
            }
            $this->operation = $name;
        } else {
            throw new InvalidInputException();
        }
        return $this;
    }

    public function __call(string $name, array $args): int
    {
        if (isset(self::VALUES[$name])) {
            $this->appendDigit(self::VALUES[$name]);
        } elseif (!in_array($name, self::OPERATIONS, true)) {
            throw new InvalidInputException();
        }
        return $this->evaluate();
    }

    private function appendDigit(int $digit): void
    {
        if ($this->significantDigits === 0 && $digit === 0) {
            $this->currentNumber = 0;
            $this->hasDigits = true;
            return;
        }

        $this->currentNumber = $this->currentNumber * 10 + $digit;
        $this->hasDigits = true;

        if ($digit !== 0 || $this->significantDigits > 0) {
            $this->significantDigits++;
        }

        if ($this->significantDigits > 9) {
            throw new DigitCountOverflowException();
        }
    }

    private function applyOperation(): void
    {
        switch ($this->operation) {
            case 'plus':
                $this->result += $this->currentNumber;
                break;
            case 'minus':
                $this->result -= $this->currentNumber;
                break;
            case 'times':
                $this->result *= $this->currentNumber;
                break;
            case 'dividedBy':
                if ($this->currentNumber === 0) {
                    throw new DivisionByZeroException();
                }
                $this->result = (int)($this->result / $this->currentNumber);
                break;
        }

        if (abs($this->result) >= 10 ** 9) {
            throw new DigitCountOverflowException();
        }

        $this->currentNumber = 0;
        $this->hasDigits = false;
        $this->significantDigits = 0;
    }

    private function evaluate(): int
    {
        if ($this->hasDigits) {
            $this->applyOperation();
        }
        return $this->result;
    }
}
