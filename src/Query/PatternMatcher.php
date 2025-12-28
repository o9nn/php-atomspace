<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Query;

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Atom;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;

/**
 * PatternMatcher - Performs pattern matching queries on the AtomSpace.
 * 
 * The pattern matcher finds all atoms that match a given pattern,
 * returning the variable bindings for each match.
 * 
 * Features:
 * - Variable matching (VariableNode)
 * - Type constraints
 * - Recursive matching for nested structures
 * - Support for unordered links (SetLink)
 * 
 * @package OpenCog\AtomSpace\Query
 */
class PatternMatcher
{
    private AtomSpace $atomSpace;

    public function __construct(AtomSpace $atomSpace)
    {
        $this->atomSpace = $atomSpace;
    }

    /**
     * Find all matches for a pattern.
     * 
     * @return array<Binding>
     */
    public function match(Pattern $pattern): array
    {
        $patternAtom = $pattern->getPattern();
        $results = [];
        
        if ($patternAtom instanceof Node) {
            // Pattern is a single node
            $results = $this->matchNode($patternAtom, $pattern);
        } elseif ($patternAtom instanceof Link) {
            // Pattern is a link
            $results = $this->matchLink($patternAtom, $pattern);
        }
        
        return $results;
    }

    /**
     * Match a node pattern against the AtomSpace.
     * 
     * @return array<Binding>
     */
    private function matchNode(Node $patternNode, Pattern $pattern): array
    {
        $results = [];
        
        if ($patternNode->isVariable()) {
            // Variable node - matches any atom
            $varName = $patternNode->getName();
            $typeConstraint = $pattern->getTypeConstraint($varName);
            
            foreach ($this->atomSpace->getAllAtoms() as $atom) {
                if ($typeConstraint !== null && !$atom->isType($typeConstraint)) {
                    continue;
                }
                $results[] = new Binding([$varName => $atom]);
            }
        } else {
            // Concrete node - must match exactly
            $found = $this->atomSpace->getNode(
                $patternNode->getTypeName(),
                $patternNode->getName()
            );
            if ($found !== null) {
                $results[] = new Binding();
            }
        }
        
        return $results;
    }

    /**
     * Match a link pattern against the AtomSpace.
     * 
     * @return array<Binding>
     */
    private function matchLink(Link $patternLink, Pattern $pattern): array
    {
        $results = [];
        $typeName = $patternLink->getTypeName();
        
        // Get all links of the same type
        $candidates = $this->atomSpace->getAtomsByType($typeName, true);
        
        foreach ($candidates as $candidate) {
            if (!$candidate instanceof Link) {
                continue;
            }
            
            // Try to match the outgoing sets
            $binding = $this->matchOutgoing(
                $patternLink->getOutgoing(),
                $candidate->getOutgoing(),
                $pattern
            );
            
            if ($binding !== null) {
                $results[] = $binding;
            }
        }
        
        return $results;
    }

    /**
     * Match two outgoing sets.
     */
    private function matchOutgoing(array $patternOutgoing, array $candidateOutgoing, Pattern $pattern): ?Binding
    {
        if (count($patternOutgoing) !== count($candidateOutgoing)) {
            return null;
        }
        
        $binding = new Binding();
        
        for ($i = 0; $i < count($patternOutgoing); $i++) {
            $patternAtom = $patternOutgoing[$i];
            $candidateAtom = $candidateOutgoing[$i];
            
            $atomBinding = $this->matchAtom($patternAtom, $candidateAtom, $pattern);
            if ($atomBinding === null) {
                return null;
            }
            
            $binding = $binding->merge($atomBinding);
            if ($binding === null) {
                return null;
            }
        }
        
        return $binding;
    }

    /**
     * Match a single atom against a candidate.
     */
    private function matchAtom(Atom $patternAtom, Atom $candidateAtom, Pattern $pattern): ?Binding
    {
        if ($patternAtom instanceof Node && $patternAtom->isVariable()) {
            // Variable - bind to candidate
            $varName = $patternAtom->getName();
            
            // Check type constraint
            if (!$pattern->satisfiesTypeConstraint($varName, $candidateAtom)) {
                return null;
            }
            
            return new Binding([$varName => $candidateAtom]);
        }
        
        if ($patternAtom instanceof Node && $candidateAtom instanceof Node) {
            // Both are concrete nodes - must match exactly
            if ($patternAtom->getTypeName() !== $candidateAtom->getTypeName()) {
                return null;
            }
            if ($patternAtom->getName() !== $candidateAtom->getName()) {
                return null;
            }
            return new Binding();
        }
        
        if ($patternAtom instanceof Link && $candidateAtom instanceof Link) {
            // Both are links - match recursively
            if ($patternAtom->getTypeName() !== $candidateAtom->getTypeName()) {
                return null;
            }
            return $this->matchOutgoing(
                $patternAtom->getOutgoing(),
                $candidateAtom->getOutgoing(),
                $pattern
            );
        }
        
        // Type mismatch
        return null;
    }

    /**
     * Execute a query and return matching atoms.
     * 
     * @return array<Atom>
     */
    public function query(Pattern $pattern): array
    {
        $bindings = $this->match($pattern);
        $atoms = [];
        
        foreach ($bindings as $binding) {
            // Return the atoms that matched the pattern
            $boundAtoms = $binding->getAll();
            foreach ($boundAtoms as $atom) {
                $atoms[$atom->getHash()] = $atom;
            }
        }
        
        return array_values($atoms);
    }

    /**
     * Find atoms by type.
     * 
     * @return array<Atom>
     */
    public function findByType(string $typeName): array
    {
        return $this->atomSpace->getAtomsByType($typeName, true);
    }

    /**
     * Find links containing a specific atom.
     * 
     * @return array<Link>
     */
    public function findLinksContaining(Atom $atom): array
    {
        return $atom->getIncomingSet();
    }

    /**
     * Find links of a specific type containing an atom.
     * 
     * @return array<Link>
     */
    public function findLinksOfTypeContaining(string $typeName, Atom $atom): array
    {
        return $atom->getIncomingByType($typeName);
    }

    /**
     * Check if a pattern has any matches.
     */
    public function exists(Pattern $pattern): bool
    {
        return !empty($this->match($pattern));
    }

    /**
     * Count the number of matches for a pattern.
     */
    public function count(Pattern $pattern): int
    {
        return count($this->match($pattern));
    }
}
