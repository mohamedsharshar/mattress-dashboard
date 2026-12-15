<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    private const SCALE = 100;

    private function __construct(
        private readonly int $minorUnits,
    ) {}

    public static function zero(): self
    {
        return new self(0);
    }

    public static function fromMinor(int $minorUnits): self
    {
        return new self($minorUnits);
    }

    public static function of(int|float|string|self|null $amount): self
    {
        if ($amount instanceof self) {
            return $amount;
        }

        if ($amount === null || $amount === '') {
            return self::zero();
        }

        if (is_int($amount)) {
            return new self($amount * self::SCALE);
        }

        $normalized = trim((string) $amount);

        if (! is_numeric($normalized)) {
            throw new InvalidArgumentException("Invalid monetary amount: {$normalized}");
        }

        $negative = str_starts_with($normalized, '-');
        if ($negative || str_starts_with($normalized, '+')) {
            $normalized = substr($normalized, 1);
        }

        $parts = explode('.', $normalized, 2);
        $whole = (int) ($parts[0] === '' ? '0' : $parts[0]);
        $fracRaw = $parts[1] ?? '';
        $fracPadded = str_pad($fracRaw, 3, '0');
        $cents = (int) substr($fracPadded, 0, 2);
        $roundDigit = (int) substr($fracPadded, 2, 1);

        $minor = ($whole * self::SCALE) + $cents;
        if ($roundDigit >= 5) {
            $minor++;
        }

        return new self($negative ? -$minor : $minor);
    }

    public function minorUnits(): int
    {
        return $this->minorUnits;
    }

    public function toDecimal(): string
    {
        $negative = $this->minorUnits < 0;
        $abs = abs($this->minorUnits);
        $whole = intdiv($abs, self::SCALE);
        $cents = $abs % self::SCALE;

        return ($negative ? '-' : '').sprintf('%d.%02d', $whole, $cents);
    }

    public function toFloat(): float
    {
        return $this->minorUnits / self::SCALE;
    }

    public function add(self $other): self
    {
        return new self($this->minorUnits + $other->minorUnits);
    }

    public function subtract(self $other): self
    {
        return new self($this->minorUnits - $other->minorUnits);
    }

    public function multiply(int|float|string $factor): self
    {
        $scaledFactor = self::parseDecimalToMilli($factor);
        $product = $this->minorUnits * $scaledFactor;
        $rounded = self::divideAndRoundHalfUp($product, 1000);

        return new self($rounded);
    }

    public function divide(int|float|string $divisor): self
    {
        $scaledDivisor = self::parseDecimalToMilli($divisor);

        if ($scaledDivisor === 0) {
            throw new InvalidArgumentException('Cannot divide money by zero.');
        }

        $numerator = $this->minorUnits * 1000;

        return new self(self::divideAndRoundHalfUp($numerator, $scaledDivisor));
    }

    public function maxZero(): self
    {
        return $this->minorUnits < 0 ? self::zero() : $this;
    }

    public function isPositive(): bool
    {
        return $this->minorUnits > 0;
    }

    public function isZero(): bool
    {
        return $this->minorUnits === 0;
    }

    public function greaterThan(self $other): bool
    {
        return $this->minorUnits > $other->minorUnits;
    }

    public function lessThan(self $other): bool
    {
        return $this->minorUnits < $other->minorUnits;
    }

    public function equals(self $other): bool
    {
        return $this->minorUnits === $other->minorUnits;
    }

    /**
     * Weighted average unit cost: ((oldQty * oldAvg) + (addedQty * unitCost)) / newQty.
     */
    public static function weightedAverage(
        int|float|string $oldQty,
        self $oldAverage,
        int|float|string $addedQty,
        self $unitCost,
        int|float|string $newQty,
    ): self {
        $oldQtyMilli = self::parseDecimalToMilli($oldQty);
        $addedQtyMilli = self::parseDecimalToMilli($addedQty);
        $newQtyMilli = self::parseDecimalToMilli($newQty);

        if ($newQtyMilli <= 0) {
            return self::zero();
        }

        $totalValueMilli = ($oldQtyMilli * $oldAverage->minorUnits) + ($addedQtyMilli * $unitCost->minorUnits);

        return new self(self::divideAndRoundHalfUp($totalValueMilli, $newQtyMilli));
    }

    private static function parseDecimalToMilli(int|float|string $value): int
    {
        $normalized = trim((string) $value);

        if (! is_numeric($normalized)) {
            throw new InvalidArgumentException("Invalid numeric factor: {$normalized}");
        }

        $negative = str_starts_with($normalized, '-');
        if ($negative || str_starts_with($normalized, '+')) {
            $normalized = substr($normalized, 1);
        }

        $parts = explode('.', $normalized, 2);
        $whole = (int) ($parts[0] === '' ? '0' : $parts[0]);
        $fracRaw = $parts[1] ?? '';
        $fracPadded = str_pad($fracRaw, 4, '0');
        $milli = (int) substr($fracPadded, 0, 3);
        $roundDigit = (int) substr($fracPadded, 3, 1);

        $result = ($whole * 1000) + $milli;
        if ($roundDigit >= 5) {
            $result++;
        }

        return $negative ? -$result : $result;
    }

    private static function divideAndRoundHalfUp(int $numerator, int $denominator): int
    {
        if ($denominator < 0) {
            $numerator = -$numerator;
            $denominator = -$denominator;
        }

        $negative = $numerator < 0;
        $absNum = abs($numerator);
        $quotient = intdiv($absNum, $denominator);
        $remainder = $absNum % $denominator;

        if (($remainder * 2) >= $denominator) {
            $quotient++;
        }

        return $negative ? -$quotient : $quotient;
    }
}
