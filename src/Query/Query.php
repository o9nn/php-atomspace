<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Query;

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Atom;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;

/**
 * Query - Fluent interface for building and executing queries.
 * 
 * Provides a convenient way to construct patterns and execute queries
 * against the AtomSpace.
 * 
 * Example:
 *   $results = Query::on($atomSpace)
 *       ->find('InheritanceLink')
 *       ->where('$x', 'ConceptNode')
 *       ->where('$y', 'ConceptNode')
 *       ->execute();
 * 
 * @package OpenCog\AtomSpace\Query
 */
class Query
{
    private AtomSpace $atomSpace;
    private PatternMatcher $matcher;
    
    private ?string $linkType = null;
    
    /** @var array<string, string> Variable type constraints */
    private array $typeConstraints = [];
    
    /** @var array<Atom> Pattern atoms */
    private array $patternAtoms = [];
    
    /** @var ?callable Filter function */
    private $filter = null;
    
    /** @var int|null Limit on results */
    private ?int $limit = null;

    public function __construct(AtomSpace $atomSpace)
    {
        $this->atomSpace = $atomSpace;
        $this->matcher = new PatternMatcher($atomSpace);
    }

    /**
     * Create a new query on an AtomSpace.
     */
    public static function on(AtomSpace $atomSpace): self
    {
        return new self($atomSpace);
    }

    /**
     * Specify the link type to find.
     */
    public function find(string $linkType): self
    {
        $this->linkType = $linkType;
        return $this;
    }

    /**
     * Add a type constraint for a variable.
     */
    public function where(string $variableName, string $typeName): self
    {
        $this->typeConstraints[$variableName] = $typeName;
        return $this;
    }

    /**
     * Add a pattern atom.
     */
    public function with(Atom $atom): self
    {
        $this->patternAtoms[] = $atom;
        return $this;
    }

    /**
     * Add a filter function.
     */
    public function filter(callable $filter): self
    {
        $this->filter = $filter;
        return $this;
    }

    /**
     * Limit the number of results.
     */
    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    /**
     * Execute the query and return bindings.
     * 
     * @return array<Binding>
     */
    public function execute(): array
    {
        if ($this->linkType === null && empty($this->patternAtoms)) {
            throw new \RuntimeException('Query must specify a link type or pattern atoms');
        }
        
        // Build the pattern
        $pattern = $this->buildPattern();
        
        // Execute the query
        $results = $this->matcher->match($pattern);
        
        // Apply filter if set
        if ($this->filter !== null) {
            $results = array_filter($results, $this->filter);
        }
        
        // Apply limit if set
        if ($this->limit !== null) {
            $results = array_slice($results, 0, $this->limit);
        }
        
        return array_values($results);
    }

    /**
     * Execute and return the first result.
     */
    public function first(): ?Binding
    {
        $this->limit = 1;
        $results = $this->execute();
        return $results[0] ?? null;
    }

    /**
     * Execute and return matched atoms.
     * 
     * @return array<Atom>
     */
    public function atoms(): array
    {
        $bindings = $this->execute();
        $atoms = [];
        
        foreach ($bindings as $binding) {
            foreach ($binding->getAll() as $atom) {
                $atoms[$atom->getHash()] = $atom;
            }
        }
        
        return array_values($atoms);
    }

    /**
     * Check if any matches exist.
     */
    public function exists(): bool
    {
        $this->limit = 1;
        return !empty($this->execute());
    }

    /**
     * Count the number of matches.
     */
    public function count(): int
    {
        return count($this->execute());
    }

    /**
     * Build the pattern from query parameters.
     */
    private function buildPattern(): Pattern
    {
        if (!empty($this->patternAtoms)) {
            // Use provided pattern atoms
            if (count($this->patternAtoms) === 1) {
                $patternAtom = $this->patternAtoms[0];
            } else {
                $patternAtom = new Link($this->linkType ?? 'ListLink', $this->patternAtoms);
            }
        } else {
            // Build pattern from type constraints
            $variables = [];
            foreach ($this->typeConstraints as $varName => $typeName) {
                $variables[] = Node::variable($varName);
            }
            
            if (empty($variables)) {
                // No variables - just find all links of the type
                $variables = [Node::variable('$x'), Node::variable('$y')];
            }
            
            $patternAtom = new Link($this->linkType, $variables);
        }
        
        $pattern = new Pattern($patternAtom);
        
        // Add type constraints
        foreach ($this->typeConstraints as $varName => $typeName) {
            $pattern->addTypeConstraint($varName, $typeName);
        }
        
        return $pattern;
    }

    /**
     * Find all inheritance relationships.
     * 
     * @return array<array{subclass: Atom, superclass: Atom}>
     */
    public function findInheritance(): array
    {
        $links = $this->atomSpace->getAtomsByType('InheritanceLink');
        $results = [];
        
        foreach ($links as $link) {
            if ($link instanceof Link && $link->getArity() >= 2) {
                $results[] = [
                    'subclass' => $link->getOutgoingAtom(0),
                    'superclass' => $link->getOutgoingAtom(1),
                ];
            }
        }
        
        return $results;
    }

    /**
     * Find all evaluations of a predicate.
     * 
     * @return array<array{predicate: string, arguments: array<Atom>}>
     */
    public function findEvaluations(?string $predicateName = null): array
    {
        $links = $this->atomSpace->getAtomsByType('EvaluationLink');
        $results = [];
        
        foreach ($links as $link) {
            if (!$link instanceof Link || $link->getArity() < 2) {
                continue;
            }
            
            $predicate = $link->getOutgoingAtom(0);
            if (!$predicate instanceof Node) {
                continue;
            }
            
            if ($predicateName !== null && $predicate->getName() !== $predicateName) {
                continue;
            }
            
            $argList = $link->getOutgoingAtom(1);
            $arguments = $argList instanceof Link ? $argList->getOutgoing() : [$argList];
            
            $results[] = [
                'predicate' => $predicate->getName(),
                'arguments' => $arguments,
                'link' => $link,
            ];
        }
        
        return $results;
    }

    /**
     * Find all members of a set.
     * 
     * @return array<Atom>
     */
    public function findMembers(string $setName): array
    {
        $setNode = $this->atomSpace->getNode('ConceptNode', $setName);
        if ($setNode === null) {
            return [];
        }
        
        $members = [];
        foreach ($setNode->getIncomingByType('MemberLink') as $link) {
            $member = $link->getOutgoingAtom(0);
            if ($member !== null) {
                $members[] = $member;
            }
        }
        
        return $members;
    }

    /**
     * Find all sets an atom is a member of.
     * 
     * @return array<Atom>
     */
    public function findSetsContaining(Atom $atom): array
    {
        $sets = [];
        foreach ($atom->getIncomingByType('MemberLink') as $link) {
            $set = $link->getOutgoingAtom(1);
            if ($set !== null) {
                $sets[] = $set;
            }
        }
        
        return $sets;
    }
}
