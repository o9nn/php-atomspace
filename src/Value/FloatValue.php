<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Value;

/**
 * FloatValue - A vector of floating-point numbers.
 * 
 * This is the most commonly used Value type, used for storing probabilities,
 * truth values, vector embeddings, and other numeric data.
 * 
 * @package OpenCog\AtomSpace\Value
 */
class FloatValue extends Value
{
    /** @var array<float> */
    private array $values;

    /**
     * @param array<float> $values
     */
    public function __construct(array $values = [])
    {
        parent::__construct('FloatValue');
        $this->values = array_map('floatval', $values);
    }

    /**
     * Create a FloatValue from variadic arguments.
     */
    public static function of(float ...$values): self
    {
        return new self($values);
    }

    /**
     * Get all values as an array.
     * 
     * @return array<float>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * Get value at specific index.
     */
    public function get(int $index): ?float
    {
        return $this->values[$index] ?? null;
    }

    /**
     * Set value at specific index.
     */
    public function set(int $index, float $value): self
    {
        $this->values[$index] = $value;
        return $this;
    }

    /**
     * Append a value.
     */
    public function append(float $value): self
    {
        $this->values[] = $value;
        return $this;
    }

    /**
     * Get the size of the vector.
     */
    public function size(): int
    {
        return count($this->values);
    }

    /**
     * Get the sum of all values.
     */
    public function sum(): float
    {
        return array_sum($this->values);
    }

    /**
     * Get the mean of all values.
     */
    public function mean(): float
    {
        if (empty($this->values)) {
            return 0.0;
        }
        return $this->sum() / count($this->values);
    }

    /**
     * Element-wise addition with another FloatValue.
     */
    public function add(FloatValue $other): self
    {
        $result = [];
        $maxLen = max(count($this->values), count($other->values));
        for ($i = 0; $i < $maxLen; $i++) {
            $a = $this->values[$i] ?? 0.0;
            $b = $other->values[$i] ?? 0.0;
            $result[] = $a + $b;
        }
        return new self($result);
    }

    /**
     * Element-wise multiplication with another FloatValue.
     */
    public function multiply(FloatValue $other): self
    {
        $result = [];
        $maxLen = max(count($this->values), count($other->values));
        for ($i = 0; $i < $maxLen; $i++) {
            $a = $this->values[$i] ?? 0.0;
            $b = $other->values[$i] ?? 0.0;
            $result[] = $a * $b;
        }
        return new self($result);
    }

    /**
     * Scalar multiplication.
     */
    public function scale(float $scalar): self
    {
        return new self(array_map(fn($v) => $v * $scalar, $this->values));
    }

    /**
     * Dot product with another FloatValue.
     */
    public function dot(FloatValue $other): float
    {
        return $this->multiply($other)->sum();
    }

    public function equals(Value $other): bool
    {
        if (!$other instanceof FloatValue) {
            return false;
        }
        if (count($this->values) !== count($other->values)) {
            return false;
        }
        foreach ($this->values as $i => $v) {
            if (abs($v - $other->values[$i]) > 1e-10) {
                return false;
            }
        }
        return true;
    }

    public function __toString(): string
    {
        $vals = implode(', ', array_map(fn($v) => sprintf('%.6f', $v), $this->values));
        return "(FloatValue {$vals})";
    }

    public function toArray(): array
    {
        return [
            'type' => 'FloatValue',
            'values' => $this->values,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static($data['values'] ?? []);
    }
}
