<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Storage;

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Atom;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;
use OpenCog\AtomSpace\Atom\AtomFactory;

/**
 * AtomeseSerializer - Serialize/deserialize atoms to Atomese format.
 * 
 * Atomese is the native text format for representing atoms, similar to
 * S-expressions in Lisp. Example:
 * 
 *   (InheritanceLink
 *     (ConceptNode "dog")
 *     (ConceptNode "animal"))
 * 
 * @package OpenCog\AtomSpace\Storage
 */
class AtomeseSerializer
{
    /**
     * Serialize an atom to Atomese string.
     */
    public function serialize(Atom $atom, int $indent = 0): string
    {
        $prefix = str_repeat('  ', $indent);
        
        if ($atom instanceof Node) {
            return $this->serializeNode($atom, $prefix);
        } elseif ($atom instanceof Link) {
            return $this->serializeLink($atom, $indent);
        }
        
        throw new \InvalidArgumentException('Unknown atom type');
    }

    /**
     * Serialize a node to Atomese.
     */
    private function serializeNode(Node $node, string $prefix = ''): string
    {
        $name = addslashes($node->getName());
        $tv = $this->serializeTruthValue($node);
        return "{$prefix}({$node->getTypeName()} \"{$name}\"{$tv})";
    }

    /**
     * Serialize a link to Atomese.
     */
    private function serializeLink(Link $link, int $indent = 0): string
    {
        $prefix = str_repeat('  ', $indent);
        $tv = $this->serializeTruthValue($link);
        
        $outgoing = $link->getOutgoing();
        if (empty($outgoing)) {
            return "{$prefix}({$link->getTypeName()}{$tv})";
        }
        
        // Check if all outgoing atoms are simple nodes
        $allSimpleNodes = true;
        foreach ($outgoing as $atom) {
            if (!$atom instanceof Node || strlen($atom->getName()) > 20) {
                $allSimpleNodes = false;
                break;
            }
        }
        
        if ($allSimpleNodes && count($outgoing) <= 3) {
            // Single line format
            $parts = array_map(fn($a) => $this->serialize($a, 0), $outgoing);
            return "{$prefix}({$link->getTypeName()}{$tv} " . implode(' ', $parts) . ")";
        }
        
        // Multi-line format
        $lines = ["{$prefix}({$link->getTypeName()}{$tv}"];
        foreach ($outgoing as $atom) {
            $lines[] = $this->serialize($atom, $indent + 1);
        }
        $lines[] = "{$prefix})";
        
        return implode("\n", $lines);
    }

    /**
     * Serialize truth value if present.
     */
    private function serializeTruthValue(Atom $atom): string
    {
        $tv = $atom->getTruthValue();
        if ($tv->getStrength() == 0 && $tv->getConfidence() == 0) {
            return '';
        }
        return sprintf(' (stv %.4f %.4f)', $tv->getStrength(), $tv->getConfidence());
    }

    /**
     * Serialize an entire AtomSpace to Atomese.
     */
    public function serializeAtomSpace(AtomSpace $atomSpace): string
    {
        $lines = ["; AtomSpace: {$atomSpace->getName()}", ""];
        
        // First, output all nodes
        $nodes = $atomSpace->getNodes();
        if (!empty($nodes)) {
            $lines[] = "; Nodes";
            foreach ($nodes as $node) {
                $lines[] = $this->serialize($node);
            }
            $lines[] = "";
        }
        
        // Then, output all links
        $links = $atomSpace->getLinks();
        if (!empty($links)) {
            $lines[] = "; Links";
            foreach ($links as $link) {
                $lines[] = $this->serialize($link);
                $lines[] = "";
            }
        }
        
        return implode("\n", $lines);
    }

    /**
     * Parse Atomese string into atoms.
     */
    public function parse(AtomSpace $atomSpace, string $atomese): array
    {
        $factory = new AtomFactory($atomSpace);
        $atoms = [];
        
        // Remove comments
        $lines = explode("\n", $atomese);
        $cleanLines = [];
        foreach ($lines as $line) {
            $commentPos = strpos($line, ';');
            if ($commentPos !== false) {
                $line = substr($line, 0, $commentPos);
            }
            $cleanLines[] = $line;
        }
        $atomese = implode("\n", $cleanLines);
        
        // Find all top-level expressions
        $pos = 0;
        $len = strlen($atomese);
        
        while ($pos < $len) {
            // Skip whitespace
            while ($pos < $len && ctype_space($atomese[$pos])) {
                $pos++;
            }
            
            if ($pos >= $len) {
                break;
            }
            
            if ($atomese[$pos] !== '(') {
                throw new \InvalidArgumentException("Expected '(' at position {$pos}");
            }
            
            // Find matching closing paren
            $depth = 0;
            $start = $pos;
            while ($pos < $len) {
                if ($atomese[$pos] === '(') {
                    $depth++;
                } elseif ($atomese[$pos] === ')') {
                    $depth--;
                    if ($depth === 0) {
                        $pos++;
                        break;
                    }
                }
                $pos++;
            }
            
            $expr = substr($atomese, $start, $pos - $start);
            $atoms[] = $factory->parse($expr);
        }
        
        return $atoms;
    }

    /**
     * Save AtomSpace to Atomese file.
     */
    public function saveToFile(AtomSpace $atomSpace, string $filePath): void
    {
        $content = $this->serializeAtomSpace($atomSpace);
        file_put_contents($filePath, $content);
    }

    /**
     * Load AtomSpace from Atomese file.
     */
    public function loadFromFile(string $filePath): AtomSpace
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }
        
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException("Failed to read file: {$filePath}");
        }
        
        $atomSpace = new AtomSpace();
        $this->parse($atomSpace, $content);
        
        return $atomSpace;
    }
}
