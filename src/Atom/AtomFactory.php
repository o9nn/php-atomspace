<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Atom;

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\TruthValue\TruthValue;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;

/**
 * AtomFactory - Factory for creating atoms from various representations.
 * 
 * Provides methods for parsing Atomese strings, creating atoms from arrays,
 * and building common atom patterns.
 * 
 * @package OpenCog\AtomSpace\Atom
 */
class AtomFactory
{
    private AtomSpace $atomSpace;

    public function __construct(AtomSpace $atomSpace)
    {
        $this->atomSpace = $atomSpace;
    }

    /**
     * Create an atom from array representation.
     * 
     * @param array<string, mixed> $data
     */
    public function fromArray(array $data): Atom
    {
        $type = $data['type'] ?? throw new \InvalidArgumentException('Missing type');
        
        // Check if it's a node (has 'name') or link (has 'outgoing')
        if (isset($data['name'])) {
            $atom = $this->atomSpace->addNode($type, $data['name']);
        } elseif (isset($data['outgoing'])) {
            $outgoing = array_map(fn($d) => $this->fromArray($d), $data['outgoing']);
            $atom = $this->atomSpace->addLink($type, $outgoing);
        } else {
            throw new \InvalidArgumentException('Atom must have either name or outgoing');
        }
        
        // Set truth value if provided
        if (isset($data['tv'])) {
            $tv = $this->parseTruthValue($data['tv']);
            $atom->setTruthValue($tv);
        }
        
        return $atom;
    }

    /**
     * Parse a truth value from array.
     * 
     * @param array<string, mixed> $data
     */
    private function parseTruthValue(array $data): TruthValue
    {
        return new SimpleTruthValue(
            $data['strength'] ?? 0.0,
            $data['confidence'] ?? 0.0
        );
    }

    /**
     * Parse an Atomese string into atoms.
     * 
     * Example: (ConceptNode "dog")
     *          (InheritanceLink (ConceptNode "dog") (ConceptNode "animal"))
     */
    public function parse(string $atomese): Atom
    {
        $atomese = trim($atomese);
        if (empty($atomese)) {
            throw new \InvalidArgumentException('Empty Atomese string');
        }
        
        return $this->parseExpression($atomese);
    }

    /**
     * Parse an Atomese expression.
     */
    private function parseExpression(string $expr): Atom
    {
        $expr = trim($expr);
        
        if ($expr[0] !== '(') {
            throw new \InvalidArgumentException("Expected '(' at start of expression: {$expr}");
        }
        
        // Find matching closing paren
        $depth = 0;
        $end = -1;
        for ($i = 0; $i < strlen($expr); $i++) {
            if ($expr[$i] === '(') {
                $depth++;
            } elseif ($expr[$i] === ')') {
                $depth--;
                if ($depth === 0) {
                    $end = $i;
                    break;
                }
            }
        }
        
        if ($end === -1) {
            throw new \InvalidArgumentException("Unmatched parentheses in: {$expr}");
        }
        
        // Extract content between parens
        $content = trim(substr($expr, 1, $end - 1));
        
        // Parse type name
        $spacePos = strpos($content, ' ');
        $newlinePos = strpos($content, "\n");
        
        if ($spacePos === false && $newlinePos === false) {
            // Just a type name with no content (empty link)
            return $this->atomSpace->addLink($content, []);
        }
        
        $firstBreak = $spacePos;
        if ($newlinePos !== false && ($firstBreak === false || $newlinePos < $firstBreak)) {
            $firstBreak = $newlinePos;
        }
        
        $typeName = substr($content, 0, $firstBreak);
        $rest = trim(substr($content, $firstBreak + 1));
        
        // Check for truth value at start
        $tv = null;
        if (str_starts_with($rest, '(stv ') || str_starts_with($rest, '(ctv ')) {
            $tvEnd = strpos($rest, ')');
            $tvStr = substr($rest, 0, $tvEnd + 1);
            $tv = $this->parseTruthValueString($tvStr);
            $rest = trim(substr($rest, $tvEnd + 1));
        }
        
        // Check if this is a node (has quoted string) or link (has nested expressions)
        if (str_starts_with($rest, '"')) {
            // Node with name
            $nameEnd = strpos($rest, '"', 1);
            $name = substr($rest, 1, $nameEnd - 1);
            $node = $this->atomSpace->addNode($typeName, $name);
            if ($tv !== null) {
                $node->setTruthValue($tv);
            }
            return $node;
        } else {
            // Link with outgoing atoms
            $outgoing = $this->parseOutgoing($rest);
            $link = $this->atomSpace->addLink($typeName, $outgoing);
            if ($tv !== null) {
                $link->setTruthValue($tv);
            }
            return $link;
        }
    }

    /**
     * Parse the outgoing set of a link.
     * 
     * @return array<Atom>
     */
    private function parseOutgoing(string $content): array
    {
        $outgoing = [];
        $content = trim($content);
        
        while (!empty($content)) {
            if ($content[0] === '(') {
                // Find matching paren
                $depth = 0;
                $end = -1;
                for ($i = 0; $i < strlen($content); $i++) {
                    if ($content[$i] === '(') {
                        $depth++;
                    } elseif ($content[$i] === ')') {
                        $depth--;
                        if ($depth === 0) {
                            $end = $i;
                            break;
                        }
                    }
                }
                
                if ($end === -1) {
                    throw new \InvalidArgumentException("Unmatched parentheses");
                }
                
                $atomExpr = substr($content, 0, $end + 1);
                $outgoing[] = $this->parseExpression($atomExpr);
                $content = trim(substr($content, $end + 1));
            } else {
                // Skip whitespace
                $content = ltrim($content);
                if (empty($content)) {
                    break;
                }
                throw new \InvalidArgumentException("Unexpected content: {$content}");
            }
        }
        
        return $outgoing;
    }

    /**
     * Parse a truth value string like "(stv 0.8 0.9)".
     */
    private function parseTruthValueString(string $tvStr): TruthValue
    {
        if (preg_match('/\(stv\s+([\d.]+)\s+([\d.]+)\)/', $tvStr, $matches)) {
            return new SimpleTruthValue((float)$matches[1], (float)$matches[2]);
        }
        if (preg_match('/\(ctv\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)\)/', $tvStr, $matches)) {
            return new \OpenCog\AtomSpace\TruthValue\CountTruthValue(
                (float)$matches[1],
                (float)$matches[2],
                (float)$matches[3]
            );
        }
        throw new \InvalidArgumentException("Invalid truth value: {$tvStr}");
    }

    /**
     * Create an EvaluationLink with predicate and arguments.
     * 
     * Example: evaluation("owns", ["Jack", "computer"])
     * Creates: (EvaluationLink (PredicateNode "owns") (ListLink (ConceptNode "Jack") (ConceptNode "computer")))
     * 
     * @param array<string> $arguments
     */
    public function evaluation(string $predicate, array $arguments, ?TruthValue $tv = null): Link
    {
        $pred = $this->atomSpace->addNode('PredicateNode', $predicate);
        $args = array_map(
            fn($arg) => $this->atomSpace->addNode('ConceptNode', $arg),
            $arguments
        );
        $list = $this->atomSpace->addLink('ListLink', $args);
        $link = $this->atomSpace->addLink('EvaluationLink', [$pred, $list]);
        
        if ($tv !== null) {
            $link->setTruthValue($tv);
        }
        
        return $link;
    }

    /**
     * Create an InheritanceLink.
     * 
     * Example: inheritance("dog", "animal")
     * Creates: (InheritanceLink (ConceptNode "dog") (ConceptNode "animal"))
     */
    public function inheritance(string $subclass, string $superclass, ?TruthValue $tv = null): Link
    {
        $sub = $this->atomSpace->addNode('ConceptNode', $subclass);
        $sup = $this->atomSpace->addNode('ConceptNode', $superclass);
        $link = $this->atomSpace->addLink('InheritanceLink', [$sub, $sup]);
        
        if ($tv !== null) {
            $link->setTruthValue($tv);
        }
        
        return $link;
    }

    /**
     * Create a SimilarityLink.
     */
    public function similarity(string $a, string $b, ?TruthValue $tv = null): Link
    {
        $nodeA = $this->atomSpace->addNode('ConceptNode', $a);
        $nodeB = $this->atomSpace->addNode('ConceptNode', $b);
        $link = $this->atomSpace->addLink('SimilarityLink', [$nodeA, $nodeB]);
        
        if ($tv !== null) {
            $link->setTruthValue($tv);
        }
        
        return $link;
    }

    /**
     * Create a MemberLink.
     */
    public function member(string $member, string $set, ?TruthValue $tv = null): Link
    {
        $memberNode = $this->atomSpace->addNode('ConceptNode', $member);
        $setNode = $this->atomSpace->addNode('ConceptNode', $set);
        $link = $this->atomSpace->addLink('MemberLink', [$memberNode, $setNode]);
        
        if ($tv !== null) {
            $link->setTruthValue($tv);
        }
        
        return $link;
    }
}
