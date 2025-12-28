<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Atom;

use OpenCog\AtomSpace\Type;
use OpenCog\AtomSpace\TruthValue\TruthValue;

/**
 * Link - An atom identified by its type and outgoing set.
 * 
 * Links connect atoms together, forming the edges of the hypergraph.
 * They are uniquely identified by their type and outgoing set (the ordered
 * list of atoms they connect). Links can connect any number of atoms,
 * including other links, which is what makes this a hypergraph.
 * 
 * Common link types:
 * - ListLink: Ordered list of atoms
 * - SetLink: Unordered set of atoms
 * - InheritanceLink: "is-a" relationship
 * - EvaluationLink: Predicate evaluation P(x, y, ...)
 * - MemberLink: Set membership
 * 
 * @package OpenCog\AtomSpace\Atom
 */
class Link extends Atom
{
    /** @var array<Atom> The outgoing set (atoms this link connects) */
    protected array $outgoing;

    /**
     * @param string $typeName The type name of this link
     * @param array<Atom> $outgoing The outgoing set
     */
    public function __construct(string $typeName, array $outgoing = [])
    {
        Type::initialize();
        $type = Type::get($typeName);
        if ($type === null) {
            throw new \InvalidArgumentException("Unknown type: {$typeName}");
        }
        if (!$type->isLink()) {
            throw new \InvalidArgumentException("Type {$typeName} is not a Link type");
        }
        
        $this->type = $type;
        $this->outgoing = $outgoing;
        
        // Register this link in the incoming set of all outgoing atoms
        foreach ($this->outgoing as $atom) {
            $atom->addIncoming($this);
        }
    }

    /**
     * Create a ListLink.
     * 
     * @param array<Atom> $atoms
     */
    public static function list(array $atoms): self
    {
        return new self('ListLink', $atoms);
    }

    /**
     * Create a SetLink.
     * 
     * @param array<Atom> $atoms
     */
    public static function set(array $atoms): self
    {
        return new self('SetLink', $atoms);
    }

    /**
     * Create an InheritanceLink (A is-a B).
     */
    public static function inheritance(Atom $subclass, Atom $superclass): self
    {
        return new self('InheritanceLink', [$subclass, $superclass]);
    }

    /**
     * Create an EvaluationLink (predicate(args...)).
     */
    public static function evaluation(Atom $predicate, Atom $arguments): self
    {
        return new self('EvaluationLink', [$predicate, $arguments]);
    }

    /**
     * Create a MemberLink (member is-member-of set).
     */
    public static function member(Atom $member, Atom $set): self
    {
        return new self('MemberLink', [$member, $set]);
    }

    /**
     * Create a SimilarityLink.
     */
    public static function similarity(Atom $a, Atom $b): self
    {
        return new self('SimilarityLink', [$a, $b]);
    }

    /**
     * Create an ImplicationLink (A implies B).
     */
    public static function implication(Atom $antecedent, Atom $consequent): self
    {
        return new self('ImplicationLink', [$antecedent, $consequent]);
    }

    /**
     * Create an EquivalenceLink (A equivalent-to B).
     */
    public static function equivalence(Atom $a, Atom $b): self
    {
        return new self('EquivalenceLink', [$a, $b]);
    }

    /**
     * Create an AndLink.
     * 
     * @param array<Atom> $atoms
     */
    public static function and(array $atoms): self
    {
        return new self('AndLink', $atoms);
    }

    /**
     * Create an OrLink.
     * 
     * @param array<Atom> $atoms
     */
    public static function or(array $atoms): self
    {
        return new self('OrLink', $atoms);
    }

    /**
     * Create a NotLink.
     */
    public static function not(Atom $atom): self
    {
        return new self('NotLink', [$atom]);
    }

    /**
     * Create a ContextLink.
     */
    public static function context(Atom $context, Atom $content): self
    {
        return new self('ContextLink', [$context, $content]);
    }

    /**
     * Create an ExecutionLink.
     */
    public static function execution(Atom $schema, Atom $arguments, Atom $result): self
    {
        return new self('ExecutionLink', [$schema, $arguments, $result]);
    }

    /**
     * Create a DefineLink.
     */
    public static function define(Atom $name, Atom $definition): self
    {
        return new self('DefineLink', [$name, $definition]);
    }

    /**
     * Create a LambdaLink.
     */
    public static function lambda(Atom $variables, Atom $body): self
    {
        return new self('LambdaLink', [$variables, $body]);
    }

    /**
     * Create an EdgeLink (generic graph edge).
     */
    public static function edge(Atom $from, Atom $to): self
    {
        return new self('EdgeLink', [$from, $to]);
    }

    /**
     * Create a PlusLink.
     * 
     * @param array<Atom> $atoms
     */
    public static function plus(array $atoms): self
    {
        return new self('PlusLink', $atoms);
    }

    /**
     * Create a TimesLink.
     * 
     * @param array<Atom> $atoms
     */
    public static function times(array $atoms): self
    {
        return new self('TimesLink', $atoms);
    }

    /**
     * Get the outgoing set.
     * 
     * @return array<Atom>
     */
    public function getOutgoing(): array
    {
        return $this->outgoing;
    }

    /**
     * Get the atom at a specific position in the outgoing set.
     */
    public function getOutgoingAtom(int $index): ?Atom
    {
        return $this->outgoing[$index] ?? null;
    }

    /**
     * Get the arity (number of atoms in outgoing set).
     */
    public function getArity(): int
    {
        return count($this->outgoing);
    }

    /**
     * Check if this link contains a specific atom.
     */
    public function contains(Atom $atom): bool
    {
        foreach ($this->outgoing as $out) {
            if ($out->equals($atom)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if this link contains a variable.
     */
    public function containsVariable(): bool
    {
        foreach ($this->outgoing as $atom) {
            if ($atom instanceof Node && $atom->isVariable()) {
                return true;
            }
            if ($atom instanceof Link && $atom->containsVariable()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get all variables in this link (recursively).
     * 
     * @return array<Node>
     */
    public function getVariables(): array
    {
        $variables = [];
        foreach ($this->outgoing as $atom) {
            if ($atom instanceof Node && $atom->isVariable()) {
                $variables[$atom->getName()] = $atom;
            } elseif ($atom instanceof Link) {
                foreach ($atom->getVariables() as $name => $var) {
                    $variables[$name] = $var;
                }
            }
        }
        return array_values($variables);
    }

    /**
     * Get all atoms in this link (recursively, including self).
     * 
     * @return array<Atom>
     */
    public function getAllAtoms(): array
    {
        $atoms = [$this];
        foreach ($this->outgoing as $atom) {
            $atoms[] = $atom;
            if ($atom instanceof Link) {
                $atoms = array_merge($atoms, $atom->getAllAtoms());
            }
        }
        return $atoms;
    }

    protected function computeHash(): string
    {
        $hashes = array_map(fn($a) => $a->getHash(), $this->outgoing);
        return md5($this->type->getName() . ':' . implode(',', $hashes));
    }

    public function __toString(): string
    {
        $tv = $this->truthValue !== null ? ' ' . $this->truthValue : '';
        $outStr = implode(' ', array_map(fn($a) => (string)$a, $this->outgoing));
        return "({$this->type->getName()}{$tv}\n  {$outStr})";
    }

    /**
     * Get a compact string representation (single line).
     */
    public function toCompactString(): string
    {
        $outStr = implode(' ', array_map(
            fn($a) => $a instanceof Link ? $a->toCompactString() : (string)$a,
            $this->outgoing
        ));
        return "({$this->type->getName()} {$outStr})";
    }

    public function toArray(): array
    {
        $data = [
            'type' => $this->type->getName(),
            'outgoing' => array_map(fn($a) => $a->toArray(), $this->outgoing),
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

    public function getShortDescription(): string
    {
        $outStr = implode(', ', array_map(fn($a) => $a->getShortDescription(), $this->outgoing));
        return "({$this->type->getName()} {$outStr})";
    }
}
