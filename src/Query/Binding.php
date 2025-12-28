<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Query;

use OpenCog\AtomSpace\Atom\Atom;

/**
 * Binding - Represents a set of variable bindings from pattern matching.
 * 
 * A binding maps variable names to the atoms they matched.
 * 
 * @package OpenCog\AtomSpace\Query
 */
class Binding
{
    /** @var array<string, Atom> Variable name to atom mapping */
    private array $bindings = [];

    /**
     * @param array<string, Atom> $bindings
     */
    public function __construct(array $bindings = [])
    {
        $this->bindings = $bindings;
    }

    /**
     * Get the atom bound to a variable.
     */
    public function get(string $variableName): ?Atom
    {
        return $this->bindings[$variableName] ?? null;
    }

    /**
     * Set a variable binding.
     */
    public function set(string $variableName, Atom $atom): self
    {
        $this->bindings[$variableName] = $atom;
        return $this;
    }

    /**
     * Check if a variable is bound.
     */
    public function has(string $variableName): bool
    {
        return isset($this->bindings[$variableName]);
    }

    /**
     * Get all bindings.
     * 
     * @return array<string, Atom>
     */
    public function getAll(): array
    {
        return $this->bindings;
    }

    /**
     * Get all variable names.
     * 
     * @return array<string>
     */
    public function getVariableNames(): array
    {
        return array_keys($this->bindings);
    }

    /**
     * Check if this binding is empty.
     */
    public function isEmpty(): bool
    {
        return empty($this->bindings);
    }

    /**
     * Get the number of bindings.
     */
    public function count(): int
    {
        return count($this->bindings);
    }

    /**
     * Merge with another binding.
     * Returns null if there's a conflict.
     */
    public function merge(Binding $other): ?self
    {
        $merged = new self($this->bindings);
        
        foreach ($other->bindings as $name => $atom) {
            if (isset($merged->bindings[$name])) {
                // Check for conflict
                if (!$merged->bindings[$name]->equals($atom)) {
                    return null;
                }
            } else {
                $merged->bindings[$name] = $atom;
            }
        }
        
        return $merged;
    }

    /**
     * Create a copy of this binding.
     */
    public function copy(): self
    {
        return new self($this->bindings);
    }

    /**
     * Check if this binding equals another.
     */
    public function equals(Binding $other): bool
    {
        if (count($this->bindings) !== count($other->bindings)) {
            return false;
        }
        
        foreach ($this->bindings as $name => $atom) {
            if (!isset($other->bindings[$name])) {
                return false;
            }
            if (!$atom->equals($other->bindings[$name])) {
                return false;
            }
        }
        
        return true;
    }

    public function __toString(): string
    {
        $parts = [];
        foreach ($this->bindings as $name => $atom) {
            $parts[] = "{$name} -> {$atom->getShortDescription()}";
        }
        return '{' . implode(', ', $parts) . '}';
    }
}
