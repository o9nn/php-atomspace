<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Atom;

use OpenCog\AtomSpace\Type;
use OpenCog\AtomSpace\TruthValue\TruthValue;

/**
 * Node - An atom identified by its type and name.
 * 
 * Nodes are the leaves of the hypergraph. They are uniquely identified by
 * their type and name combination. For example, (ConceptNode "dog") is
 * different from (PredicateNode "dog").
 * 
 * Common node types:
 * - ConceptNode: General concepts ("dog", "cat", "love")
 * - PredicateNode: Predicates/relations ("is-a", "has", "loves")
 * - NumberNode: Numeric values ("42", "3.14")
 * - VariableNode: Variables in patterns ("$x", "$y")
 * 
 * @package OpenCog\AtomSpace\Atom
 */
class Node extends Atom
{
    protected string $name;

    public function __construct(string $typeName, string $name)
    {
        Type::initialize();
        $type = Type::get($typeName);
        if ($type === null) {
            throw new \InvalidArgumentException("Unknown type: {$typeName}");
        }
        if (!$type->isNode()) {
            throw new \InvalidArgumentException("Type {$typeName} is not a Node type");
        }
        
        $this->type = $type;
        $this->name = $name;
    }

    /**
     * Create a ConceptNode.
     */
    public static function concept(string $name): self
    {
        return new self('ConceptNode', $name);
    }

    /**
     * Create a PredicateNode.
     */
    public static function predicate(string $name): self
    {
        return new self('PredicateNode', $name);
    }

    /**
     * Create a NumberNode.
     */
    public static function number(float|int|string $value): self
    {
        return new self('NumberNode', (string)$value);
    }

    /**
     * Create a VariableNode.
     */
    public static function variable(string $name): self
    {
        return new self('VariableNode', $name);
    }

    /**
     * Create a TypeNode.
     */
    public static function type(string $name): self
    {
        return new self('TypeNode', $name);
    }

    /**
     * Create a SchemaNode.
     */
    public static function schema(string $name): self
    {
        return new self('SchemaNode', $name);
    }

    /**
     * Create an AnchorNode.
     */
    public static function anchor(string $name): self
    {
        return new self('AnchorNode', $name);
    }

    /**
     * Create an ItemNode.
     */
    public static function item(string $name): self
    {
        return new self('ItemNode', $name);
    }

    /**
     * Create a TagNode.
     */
    public static function tag(string $name): self
    {
        return new self('TagNode', $name);
    }

    /**
     * Create a GlobNode.
     */
    public static function glob(string $name): self
    {
        return new self('GlobNode', $name);
    }

    /**
     * Get the name of this node.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get the numeric value (for NumberNode).
     */
    public function getNumericValue(): ?float
    {
        if ($this->type->getName() !== 'NumberNode') {
            return null;
        }
        return (float)$this->name;
    }

    /**
     * Check if this is a variable node.
     */
    public function isVariable(): bool
    {
        return $this->type->getName() === 'VariableNode';
    }

    /**
     * Check if this is a glob node.
     */
    public function isGlob(): bool
    {
        return $this->type->getName() === 'GlobNode';
    }

    protected function computeHash(): string
    {
        return md5($this->type->getName() . ':' . $this->name);
    }

    public function __toString(): string
    {
        $tv = $this->truthValue !== null ? ' ' . $this->truthValue : '';
        return "({$this->type->getName()} \"{$this->name}\"{$tv})";
    }

    public function toArray(): array
    {
        $data = [
            'type' => $this->type->getName(),
            'name' => $this->name,
        ];
        
        if ($this->truthValue !== null) {
            $data['tv'] = $this->truthValue->toArray();
        }
        
        if ($this->attentionValue !== null) {
            $data['av'] = $this->attentionValue->toArray();
        }
        
        if (!empty($this->values)) {
            $data['values'] = array_map(fn($v) => $v->toArray(), $this->values);
        }
        
        return $data;
    }

    /**
     * Create a Node from array representation.
     * 
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $node = new self($data['type'], $data['name']);
        
        if (isset($data['tv'])) {
            $node->setTruthValue(TruthValue::fromArray($data['tv']));
        }
        
        return $node;
    }

    public function getShortDescription(): string
    {
        return "({$this->type->getName()} \"{$this->name}\")";
    }
}
