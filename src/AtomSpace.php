<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace;

use OpenCog\AtomSpace\Atom\Atom;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;
use OpenCog\AtomSpace\TruthValue\TruthValue;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;

/**
 * AtomSpace - The main container for atoms.
 * 
 * The AtomSpace is an in-RAM hypergraph database that stores atoms and provides
 * indexing for fast lookup. Key features:
 * 
 * - Uniqueness: Each atom exists only once (content-addressed)
 * - Indexing: Fast lookup by type, name, and hash
 * - Incoming sets: Track which links reference each atom
 * - Signals: Callbacks for atom addition/removal
 * 
 * @package OpenCog\AtomSpace
 */
class AtomSpace
{
    /** @var array<string, Atom> All atoms indexed by hash */
    private array $atomsByHash = [];
    
    /** @var array<string, array<string, Atom>> Atoms indexed by type name */
    private array $atomsByType = [];
    
    /** @var array<string, Node> Nodes indexed by "type:name" */
    private array $nodeIndex = [];
    
    /** @var array<callable> Callbacks for atom addition */
    private array $addCallbacks = [];
    
    /** @var array<callable> Callbacks for atom removal */
    private array $removeCallbacks = [];
    
    /** @var string Name of this AtomSpace */
    private string $name;
    
    /** @var ?AtomSpace Parent AtomSpace (for layered/frame AtomSpaces) */
    private ?AtomSpace $parent = null;

    public function __construct(string $name = 'default', ?AtomSpace $parent = null)
    {
        Type::initialize();
        $this->name = $name;
        $this->parent = $parent;
    }

    /**
     * Get the name of this AtomSpace.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get the parent AtomSpace.
     */
    public function getParent(): ?AtomSpace
    {
        return $this->parent;
    }

    /**
     * Add an atom to the AtomSpace.
     * If the atom already exists, returns the existing atom.
     */
    public function add(Atom $atom): Atom
    {
        $hash = $atom->getHash();
        
        // Check if atom already exists
        if (isset($this->atomsByHash[$hash])) {
            return $this->atomsByHash[$hash];
        }
        
        // Check parent AtomSpace
        if ($this->parent !== null && $this->parent->has($atom)) {
            return $this->parent->get($hash);
        }
        
        // Add to main index
        $this->atomsByHash[$hash] = $atom;
        
        // Add to type index
        $typeName = $atom->getTypeName();
        if (!isset($this->atomsByType[$typeName])) {
            $this->atomsByType[$typeName] = [];
        }
        $this->atomsByType[$typeName][$hash] = $atom;
        
        // Add to node index if it's a node
        if ($atom instanceof Node) {
            $nodeKey = $typeName . ':' . $atom->getName();
            $this->nodeIndex[$nodeKey] = $atom;
        }
        
        // For links, ensure all outgoing atoms are in the AtomSpace
        if ($atom instanceof Link) {
            foreach ($atom->getOutgoing() as $outAtom) {
                $this->add($outAtom);
            }
        }
        
        // Fire add callbacks
        foreach ($this->addCallbacks as $callback) {
            $callback($atom, $this);
        }
        
        return $atom;
    }

    /**
     * Add a node to the AtomSpace.
     */
    public function addNode(string $typeName, string $name, ?TruthValue $tv = null): Node
    {
        $node = new Node($typeName, $name);
        if ($tv !== null) {
            $node->setTruthValue($tv);
        }
        return $this->add($node);
    }

    /**
     * Add a link to the AtomSpace.
     * 
     * @param array<Atom> $outgoing
     */
    public function addLink(string $typeName, array $outgoing, ?TruthValue $tv = null): Link
    {
        $link = new Link($typeName, $outgoing);
        if ($tv !== null) {
            $link->setTruthValue($tv);
        }
        return $this->add($link);
    }

    /**
     * Get an atom by hash.
     */
    public function get(string $hash): ?Atom
    {
        $atom = $this->atomsByHash[$hash] ?? null;
        if ($atom === null && $this->parent !== null) {
            return $this->parent->get($hash);
        }
        return $atom;
    }

    /**
     * Get a node by type and name.
     */
    public function getNode(string $typeName, string $name): ?Node
    {
        $nodeKey = $typeName . ':' . $name;
        $node = $this->nodeIndex[$nodeKey] ?? null;
        if ($node === null && $this->parent !== null) {
            return $this->parent->getNode($typeName, $name);
        }
        return $node;
    }

    /**
     * Get a link by type and outgoing set.
     * 
     * @param array<Atom> $outgoing
     */
    public function getLink(string $typeName, array $outgoing): ?Link
    {
        $link = new Link($typeName, $outgoing);
        $hash = $link->getHash();
        $found = $this->atomsByHash[$hash] ?? null;
        if ($found === null && $this->parent !== null) {
            return $this->parent->getLink($typeName, $outgoing);
        }
        return $found instanceof Link ? $found : null;
    }

    /**
     * Check if an atom exists in the AtomSpace.
     */
    public function has(Atom $atom): bool
    {
        $has = isset($this->atomsByHash[$atom->getHash()]);
        if (!$has && $this->parent !== null) {
            return $this->parent->has($atom);
        }
        return $has;
    }

    /**
     * Check if a node exists.
     */
    public function hasNode(string $typeName, string $name): bool
    {
        return $this->getNode($typeName, $name) !== null;
    }

    /**
     * Remove an atom from the AtomSpace.
     * Returns true if the atom was removed, false if it didn't exist.
     */
    public function remove(Atom $atom): bool
    {
        $hash = $atom->getHash();
        
        if (!isset($this->atomsByHash[$hash])) {
            return false;
        }
        
        // Remove from incoming sets of outgoing atoms (for links)
        if ($atom instanceof Link) {
            foreach ($atom->getOutgoing() as $outAtom) {
                $outAtom->removeIncoming($atom);
            }
        }
        
        // Check if any links reference this atom
        if ($atom->getIncomingCount() > 0) {
            throw new \RuntimeException(
                "Cannot remove atom with incoming links. Remove referencing links first."
            );
        }
        
        // Remove from main index
        unset($this->atomsByHash[$hash]);
        
        // Remove from type index
        $typeName = $atom->getTypeName();
        unset($this->atomsByType[$typeName][$hash]);
        
        // Remove from node index
        if ($atom instanceof Node) {
            $nodeKey = $typeName . ':' . $atom->getName();
            unset($this->nodeIndex[$nodeKey]);
        }
        
        // Fire remove callbacks
        foreach ($this->removeCallbacks as $callback) {
            $callback($atom, $this);
        }
        
        return true;
    }

    /**
     * Remove an atom and all links that reference it (recursive).
     */
    public function removeRecursive(Atom $atom): int
    {
        $count = 0;
        
        // First remove all incoming links
        foreach ($atom->getIncomingSet() as $link) {
            $count += $this->removeRecursive($link);
        }
        
        // Then remove the atom itself
        if ($this->remove($atom)) {
            $count++;
        }
        
        return $count;
    }

    /**
     * Get all atoms of a specific type.
     * 
     * @return array<Atom>
     */
    public function getAtomsByType(string $typeName, bool $includeSubtypes = true): array
    {
        $atoms = [];
        
        if ($includeSubtypes) {
            $targetType = Type::get($typeName);
            if ($targetType === null) {
                return [];
            }
            
            foreach ($this->atomsByType as $type => $typeAtoms) {
                $atomType = Type::get($type);
                if ($atomType !== null && $atomType->isA($targetType)) {
                    $atoms = array_merge($atoms, array_values($typeAtoms));
                }
            }
        } else {
            $atoms = array_values($this->atomsByType[$typeName] ?? []);
        }
        
        // Include parent atoms
        if ($this->parent !== null) {
            $parentAtoms = $this->parent->getAtomsByType($typeName, $includeSubtypes);
            foreach ($parentAtoms as $atom) {
                if (!isset($this->atomsByHash[$atom->getHash()])) {
                    $atoms[] = $atom;
                }
            }
        }
        
        return $atoms;
    }

    /**
     * Get all nodes.
     * 
     * @return array<Node>
     */
    public function getNodes(): array
    {
        return $this->getAtomsByType('Node', true);
    }

    /**
     * Get all links.
     * 
     * @return array<Link>
     */
    public function getLinks(): array
    {
        return $this->getAtomsByType('Link', true);
    }

    /**
     * Get all atoms.
     * 
     * @return array<Atom>
     */
    public function getAllAtoms(): array
    {
        $atoms = array_values($this->atomsByHash);
        
        if ($this->parent !== null) {
            foreach ($this->parent->getAllAtoms() as $atom) {
                if (!isset($this->atomsByHash[$atom->getHash()])) {
                    $atoms[] = $atom;
                }
            }
        }
        
        return $atoms;
    }

    /**
     * Get the number of atoms.
     */
    public function size(): int
    {
        $size = count($this->atomsByHash);
        if ($this->parent !== null) {
            // Count parent atoms not in this AtomSpace
            foreach ($this->parent->getAllAtoms() as $atom) {
                if (!isset($this->atomsByHash[$atom->getHash()])) {
                    $size++;
                }
            }
        }
        return $size;
    }

    /**
     * Get the number of atoms in this AtomSpace only (not parent).
     */
    public function localSize(): int
    {
        return count($this->atomsByHash);
    }

    /**
     * Clear all atoms from this AtomSpace.
     */
    public function clear(): void
    {
        $this->atomsByHash = [];
        $this->atomsByType = [];
        $this->nodeIndex = [];
    }

    /**
     * Register a callback for atom addition.
     */
    public function onAdd(callable $callback): void
    {
        $this->addCallbacks[] = $callback;
    }

    /**
     * Register a callback for atom removal.
     */
    public function onRemove(callable $callback): void
    {
        $this->removeCallbacks[] = $callback;
    }

    /**
     * Create a child AtomSpace (frame/layer).
     */
    public function createFrame(string $name): AtomSpace
    {
        return new AtomSpace($name, $this);
    }

    /**
     * Find nodes by name pattern (supports * wildcard).
     * 
     * @return array<Node>
     */
    public function findNodesByName(string $pattern, ?string $typeName = null): array
    {
        $regex = '/^' . str_replace('*', '.*', preg_quote($pattern, '/')) . '$/';
        $nodes = [];
        
        foreach ($this->nodeIndex as $key => $node) {
            if ($typeName !== null && !$node->isType($typeName)) {
                continue;
            }
            if (preg_match($regex, $node->getName())) {
                $nodes[] = $node;
            }
        }
        
        return $nodes;
    }

    /**
     * Get statistics about the AtomSpace.
     * 
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        $stats = [
            'total_atoms' => $this->size(),
            'local_atoms' => $this->localSize(),
            'types' => [],
        ];
        
        foreach ($this->atomsByType as $type => $atoms) {
            $stats['types'][$type] = count($atoms);
        }
        
        return $stats;
    }

    /**
     * Export the AtomSpace to array format.
     * 
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'atoms' => array_map(fn($a) => $a->toArray(), $this->getAllAtoms()),
        ];
    }

    /**
     * Print a summary of the AtomSpace.
     */
    public function __toString(): string
    {
        $stats = $this->getStats();
        $lines = ["AtomSpace '{$this->name}' ({$stats['total_atoms']} atoms)"];
        foreach ($stats['types'] as $type => $count) {
            $lines[] = "  {$type}: {$count}";
        }
        return implode("\n", $lines);
    }
}
