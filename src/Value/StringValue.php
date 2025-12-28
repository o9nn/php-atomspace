<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Value;

/**
 * StringValue - A vector of strings.
 * 
 * Used for storing text data, labels, annotations, and other string-based
 * information attached to Atoms.
 * 
 * @package OpenCog\AtomSpace\Value
 */
class StringValue extends Value
{
    /** @var array<string> */
    private array $values;

    /**
     * @param array<string> $values
     */
    public function __construct(array $values = [])
    {
        parent::__construct('StringValue');
        $this->values = array_map('strval', $values);
    }

    /**
     * Create a StringValue from variadic arguments.
     */
    public static function of(string ...$values): self
    {
        return new self($values);
    }

    /**
     * Get all values as an array.
     * 
     * @return array<string>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * Get value at specific index.
     */
    public function get(int $index): ?string
    {
        return $this->values[$index] ?? null;
    }

    /**
     * Set value at specific index.
     */
    public function set(int $index, string $value): self
    {
        $this->values[$index] = $value;
        return $this;
    }

    /**
     * Append a value.
     */
    public function append(string $value): self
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
     * Concatenate all strings.
     */
    public function concat(string $separator = ''): string
    {
        return implode($separator, $this->values);
    }

    public function equals(Value $other): bool
    {
        if (!$other instanceof StringValue) {
            return false;
        }
        return $this->values === $other->values;
    }

    public function __toString(): string
    {
        $vals = implode(', ', array_map(fn($v) => '"' . addslashes($v) . '"', $this->values));
        return "(StringValue {$vals})";
    }

    public function toArray(): array
    {
        return [
            'type' => 'StringValue',
            'values' => $this->values,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static($data['values'] ?? []);
    }
}
