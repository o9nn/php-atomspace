<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Value;

/**
 * LinkValue - A vector of Values (can contain any Value type).
 * 
 * Used for storing hierarchical or composite value structures,
 * such as formulas or nested data.
 * 
 * @package OpenCog\AtomSpace\Value
 */
class LinkValue extends Value
{
    /** @var array<Value> */
    private array $values;

    /**
     * @param array<Value> $values
     */
    public function __construct(array $values = [])
    {
        parent::__construct('LinkValue');
        $this->values = $values;
    }

    /**
     * Create a LinkValue from variadic arguments.
     */
    public static function of(Value ...$values): self
    {
        return new self($values);
    }

    /**
     * Get all values as an array.
     * 
     * @return array<Value>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * Get value at specific index.
     */
    public function get(int $index): ?Value
    {
        return $this->values[$index] ?? null;
    }

    /**
     * Set value at specific index.
     */
    public function set(int $index, Value $value): self
    {
        $this->values[$index] = $value;
        return $this;
    }

    /**
     * Append a value.
     */
    public function append(Value $value): self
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

    public function equals(Value $other): bool
    {
        if (!$other instanceof LinkValue) {
            return false;
        }
        if (count($this->values) !== count($other->values)) {
            return false;
        }
        foreach ($this->values as $i => $v) {
            if (!$v->equals($other->values[$i])) {
                return false;
            }
        }
        return true;
    }

    public function __toString(): string
    {
        $vals = implode(', ', array_map(fn($v) => (string)$v, $this->values));
        return "(LinkValue {$vals})";
    }

    public function toArray(): array
    {
        return [
            'type' => 'LinkValue',
            'values' => array_map(fn($v) => $v->toArray(), $this->values),
        ];
    }

    public static function fromArray(array $data): static
    {
        $values = [];
        foreach ($data['values'] ?? [] as $item) {
            $values[] = ValueFactory::fromArray($item);
        }
        return new static($values);
    }
}
