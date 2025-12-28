<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Atom;

use OpenCog\AtomSpace\Type;
use OpenCog\AtomSpace\Value\Value;
use OpenCog\AtomSpace\Value\AttentionValue;
use OpenCog\AtomSpace\TruthValue\TruthValue;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;

/**
 * Atom - Base class for all atoms in the AtomSpace.
 * 
 * Atoms are the fundamental units of knowledge representation in the AtomSpace.
 * They come in two basic types: Nodes (identified by name) and Links (identified
 * by their outgoing set). Atoms are immutable once created, but can have mutable
 * Values attached to them via a key-value mechanism.
 * 
 * Key properties:
 * - Type: The atom's type (ConceptNode, InheritanceLink, etc.)
 * - TruthValue: The degree of truth/probability
 * - AttentionValue: The importance/relevance
 * - Values: Arbitrary key-value data
 * - Incoming set: Links that point to this atom
 * 
 * @package OpenCog\AtomSpace\Atom
 */
abstract class Atom
{
    protected Type $type;
    protected ?TruthValue $truthValue = null;
    protected ?AttentionValue $attentionValue = null;
    
    /** @var array<string, Value> Key-value store for arbitrary values */
    protected array $values = [];
    
    /** @var array<string, Link> Incoming set - links that reference this atom */
    protected array $incomingSet = [];
    
    /** @var string|null Unique hash for content-addressing */
    protected ?string $hash = null;

    /**
     * Get the type of this atom.
     */
    public function getType(): Type
    {
        return $this->type;
    }

    /**
     * Get the type name.
     */
    public function getTypeName(): string
    {
        return $this->type->getName();
    }

    /**
     * Check if this atom is of a specific type (or subtype).
     */
    public function isType(string $typeName): bool
    {
        $targetType = Type::get($typeName);
        if ($targetType === null) {
            return false;
        }
        return $this->type->isA($targetType);
    }

    /**
     * Check if this atom is a Node.
     */
    public function isNode(): bool
    {
        return $this->type->isNode();
    }

    /**
     * Check if this atom is a Link.
     */
    public function isLink(): bool
    {
        return $this->type->isLink();
    }

    /**
     * Get the truth value of this atom.
     */
    public function getTruthValue(): TruthValue
    {
        return $this->truthValue ?? TruthValue::default();
    }

    /**
     * Set the truth value of this atom.
     */
    public function setTruthValue(TruthValue $tv): self
    {
        $this->truthValue = $tv;
        return $this;
    }

    /**
     * Get the attention value of this atom.
     */
    public function getAttentionValue(): AttentionValue
    {
        return $this->attentionValue ?? AttentionValue::default();
    }

    /**
     * Set the attention value of this atom.
     */
    public function setAttentionValue(AttentionValue $av): self
    {
        $this->attentionValue = $av;
        return $this;
    }

    /**
     * Get a value by key.
     */
    public function getValue(string $key): ?Value
    {
        return $this->values[$key] ?? null;
    }

    /**
     * Set a value by key.
     */
    public function setValue(string $key, Value $value): self
    {
        $this->values[$key] = $value;
        return $this;
    }

    /**
     * Check if a value exists for a key.
     */
    public function hasValue(string $key): bool
    {
        return isset($this->values[$key]);
    }

    /**
     * Remove a value by key.
     */
    public function removeValue(string $key): self
    {
        unset($this->values[$key]);
        return $this;
    }

    /**
     * Get all value keys.
     * 
     * @return array<string>
     */
    public function getValueKeys(): array
    {
        return array_keys($this->values);
    }

    /**
     * Get all values.
     * 
     * @return array<string, Value>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * Add a link to the incoming set.
     * This is called internally when a link references this atom.
     */
    public function addIncoming(Link $link): void
    {
        $this->incomingSet[$link->getHash()] = $link;
    }

    /**
     * Remove a link from the incoming set.
     */
    public function removeIncoming(Link $link): void
    {
        unset($this->incomingSet[$link->getHash()]);
    }

    /**
     * Get the incoming set (all links that reference this atom).
     * 
     * @return array<Link>
     */
    public function getIncomingSet(): array
    {
        return array_values($this->incomingSet);
    }

    /**
     * Get incoming links of a specific type.
     * 
     * @return array<Link>
     */
    public function getIncomingByType(string $typeName): array
    {
        return array_filter(
            $this->getIncomingSet(),
            fn(Link $link) => $link->isType($typeName)
        );
    }

    /**
     * Get the number of incoming links.
     */
    public function getIncomingCount(): int
    {
        return count($this->incomingSet);
    }

    /**
     * Get the unique hash of this atom.
     * The hash is used for content-addressing and uniqueness.
     */
    public function getHash(): string
    {
        if ($this->hash === null) {
            $this->hash = $this->computeHash();
        }
        return $this->hash;
    }

    /**
     * Compute the hash for this atom.
     */
    abstract protected function computeHash(): string;

    /**
     * Get the string representation of this atom (Atomese format).
     */
    abstract public function __toString(): string;

    /**
     * Convert to array representation for serialization.
     * 
     * @return array<string, mixed>
     */
    abstract public function toArray(): array;

    /**
     * Check if this atom equals another atom.
     */
    public function equals(Atom $other): bool
    {
        return $this->getHash() === $other->getHash();
    }

    /**
     * Get a short description of this atom.
     */
    abstract public function getShortDescription(): string;
}
