<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Query;

use OpenCog\AtomSpace\Atom\Atom;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;

/**
 * Pattern - Represents a pattern for matching atoms.
 * 
 * Patterns can contain:
 * - Concrete atoms (must match exactly)
 * - Variable nodes (can match any atom)
 * - Glob nodes (can match multiple atoms)
 * - Type constraints (match atoms of specific types)
 * 
 * @package OpenCog\AtomSpace\Query
 */
class Pattern
{
    private Atom $pattern;
    
    /** @var array<string, Node> Variables in this pattern */
    private array $variables = [];
    
    /** @var array<string, string> Type constraints for variables */
    private array $typeConstraints = [];

    public function __construct(Atom $pattern)
    {
        $this->pattern = $pattern;
        $this->extractVariables();
    }

    /**
     * Extract all variables from the pattern.
     */
    private function extractVariables(): void
    {
        $this->extractVariablesRecursive($this->pattern);
    }

    private function extractVariablesRecursive(Atom $atom): void
    {
        if ($atom instanceof Node && $atom->isVariable()) {
            $this->variables[$atom->getName()] = $atom;
        } elseif ($atom instanceof Link) {
            foreach ($atom->getOutgoing() as $child) {
                $this->extractVariablesRecursive($child);
            }
        }
    }

    /**
     * Get the pattern atom.
     */
    public function getPattern(): Atom
    {
        return $this->pattern;
    }

    /**
     * Get all variables in this pattern.
     * 
     * @return array<string, Node>
     */
    public function getVariables(): array
    {
        return $this->variables;
    }

    /**
     * Get variable names.
     * 
     * @return array<string>
     */
    public function getVariableNames(): array
    {
        return array_keys($this->variables);
    }

    /**
     * Check if this pattern has variables.
     */
    public function hasVariables(): bool
    {
        return !empty($this->variables);
    }

    /**
     * Add a type constraint for a variable.
     */
    public function addTypeConstraint(string $variableName, string $typeName): self
    {
        $this->typeConstraints[$variableName] = $typeName;
        return $this;
    }

    /**
     * Get type constraint for a variable.
     */
    public function getTypeConstraint(string $variableName): ?string
    {
        return $this->typeConstraints[$variableName] ?? null;
    }

    /**
     * Check if a variable has a type constraint.
     */
    public function hasTypeConstraint(string $variableName): bool
    {
        return isset($this->typeConstraints[$variableName]);
    }

    /**
     * Check if an atom satisfies the type constraint for a variable.
     */
    public function satisfiesTypeConstraint(string $variableName, Atom $atom): bool
    {
        if (!isset($this->typeConstraints[$variableName])) {
            return true;
        }
        return $atom->isType($this->typeConstraints[$variableName]);
    }
}
