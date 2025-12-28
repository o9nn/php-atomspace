<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Value;

/**
 * Value - Base class for all mutable values in AtomSpace.
 * 
 * Values are mutable data that can be attached to Atoms via a key-value mechanism.
 * Unlike Atoms, Values are not indexed and not searchable, but they are fast to
 * update. The metaphor is: Atoms are the pipes (plumbing), Values are the water
 * that flows through them.
 * 
 * @package OpenCog\AtomSpace\Value
 */
abstract class Value
{
    protected string $type;

    public function __construct(string $type = 'Value')
    {
        $this->type = $type;
    }

    /**
     * Get the type name of this value.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Check if this value equals another value.
     */
    abstract public function equals(Value $other): bool;

    /**
     * Convert to string representation.
     */
    abstract public function __toString(): string;

    /**
     * Convert to array representation for serialization.
     * 
     * @return array<string, mixed>
     */
    abstract public function toArray(): array;

    /**
     * Create a value from array representation.
     * 
     * @param array<string, mixed> $data
     */
    abstract public static function fromArray(array $data): static;
}
