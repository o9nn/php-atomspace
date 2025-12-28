<?php

/**
 * Pattern Matching Examples for PHP AtomSpace
 * 
 * This file demonstrates the pattern matching capabilities,
 * including variable binding, type constraints, and complex queries.
 */

require_once __DIR__ . '/../src/autoload.php';

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;
use OpenCog\AtomSpace\Atom\AtomFactory;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;
use OpenCog\AtomSpace\Query\Pattern;
use OpenCog\AtomSpace\Query\PatternMatcher;
use OpenCog\AtomSpace\Query\Query;

echo "=== PHP AtomSpace Pattern Matching Examples ===\n\n";

// Create and populate AtomSpace
$as = new AtomSpace('pattern-demo');
$factory = new AtomFactory($as);

// Build a knowledge base about animals
echo "Building knowledge base...\n";

// Taxonomy
$factory->inheritance('dog', 'mammal');
$factory->inheritance('cat', 'mammal');
$factory->inheritance('bird', 'animal');
$factory->inheritance('penguin', 'bird');
$factory->inheritance('sparrow', 'bird');
$factory->inheritance('mammal', 'animal');
$factory->inheritance('fish', 'animal');
$factory->inheritance('salmon', 'fish');
$factory->inheritance('shark', 'fish');

// Properties
$factory->evaluation('can-fly', ['bird'], new SimpleTruthValue(0.9, 0.8));
$factory->evaluation('can-fly', ['penguin'], new SimpleTruthValue(0.01, 0.99));
$factory->evaluation('can-fly', ['sparrow'], new SimpleTruthValue(0.99, 0.95));
$factory->evaluation('can-swim', ['fish'], new SimpleTruthValue(0.99, 0.99));
$factory->evaluation('can-swim', ['penguin'], new SimpleTruthValue(0.95, 0.9));
$factory->evaluation('has-fur', ['mammal'], new SimpleTruthValue(0.85, 0.8));
$factory->evaluation('has-feathers', ['bird'], new SimpleTruthValue(0.99, 0.95));

// Ownership
$factory->evaluation('owns', ['Alice', 'dog']);
$factory->evaluation('owns', ['Alice', 'cat']);
$factory->evaluation('owns', ['Bob', 'bird']);
$factory->evaluation('owns', ['Charlie', 'fish']);

// Likes
$factory->evaluation('likes', ['Alice', 'dog']);
$factory->evaluation('likes', ['Alice', 'cat']);
$factory->evaluation('likes', ['Bob', 'bird']);
$factory->evaluation('likes', ['Bob', 'fish']);
$factory->evaluation('likes', ['Charlie', 'shark']);

echo "Knowledge base created with {$as->size()} atoms\n\n";

// ============================================================================
// 1. Simple Pattern Matching
// ============================================================================

echo "1. Simple Pattern Matching\n";
echo str_repeat("-", 50) . "\n";

// Find all things that are mammals
// Pattern: (InheritanceLink $x (ConceptNode "mammal"))
$mammal = $as->getNode('ConceptNode', 'mammal');
$varX = Node::variable('$x');
$pattern = new Pattern(new Link('InheritanceLink', [$varX, $mammal]));

$matcher = new PatternMatcher($as);
$results = $matcher->match($pattern);

echo "Things that are mammals:\n";
foreach ($results as $binding) {
    $x = $binding->get('$x');
    if ($x instanceof Node) {
        echo "  - {$x->getName()}\n";
    }
}
echo "\n";

// ============================================================================
// 2. Pattern with Type Constraints
// ============================================================================

echo "2. Pattern with Type Constraints\n";
echo str_repeat("-", 50) . "\n";

// Find all inheritance relationships between ConceptNodes
$varY = Node::variable('$y');
$pattern2 = new Pattern(new Link('InheritanceLink', [$varX, $varY]));
$pattern2->addTypeConstraint('$x', 'ConceptNode');
$pattern2->addTypeConstraint('$y', 'ConceptNode');

$results2 = $matcher->match($pattern2);

echo "All inheritance relationships:\n";
foreach ($results2 as $binding) {
    $x = $binding->get('$x');
    $y = $binding->get('$y');
    if ($x instanceof Node && $y instanceof Node) {
        echo "  {$x->getName()} is-a {$y->getName()}\n";
    }
}
echo "\n";

// ============================================================================
// 3. Finding Evaluations
// ============================================================================

echo "3. Finding Evaluations\n";
echo str_repeat("-", 50) . "\n";

$query = Query::on($as);

// Find what Alice owns
$ownsEvals = $query->findEvaluations('owns');
echo "Ownership relations:\n";
foreach ($ownsEvals as $eval) {
    $args = $eval['arguments'];
    if (count($args) >= 2) {
        $owner = $args[0] instanceof Node ? $args[0]->getName() : '?';
        $pet = $args[1] instanceof Node ? $args[1]->getName() : '?';
        echo "  {$owner} owns {$pet}\n";
    }
}
echo "\n";

// ============================================================================
// 4. Transitive Closure (Manual)
// ============================================================================

echo "4. Transitive Inheritance (Finding All Ancestors)\n";
echo str_repeat("-", 50) . "\n";

/**
 * Find all ancestors of a concept by following inheritance links.
 */
function findAncestors(AtomSpace $as, string $conceptName): array
{
    $ancestors = [];
    $toProcess = [$conceptName];
    $processed = [];
    
    while (!empty($toProcess)) {
        $current = array_shift($toProcess);
        if (isset($processed[$current])) {
            continue;
        }
        $processed[$current] = true;
        
        $node = $as->getNode('ConceptNode', $current);
        if ($node === null) {
            continue;
        }
        
        // Find inheritance links where this node is the subclass
        foreach ($node->getIncomingByType('InheritanceLink') as $link) {
            $outgoing = $link->getOutgoing();
            if (count($outgoing) >= 2 && $outgoing[0]->equals($node)) {
                $parent = $outgoing[1];
                if ($parent instanceof Node) {
                    $parentName = $parent->getName();
                    if (!isset($processed[$parentName])) {
                        $ancestors[] = $parentName;
                        $toProcess[] = $parentName;
                    }
                }
            }
        }
    }
    
    return $ancestors;
}

$penguinAncestors = findAncestors($as, 'penguin');
echo "Ancestors of 'penguin': " . implode(' -> ', $penguinAncestors) . "\n";

$dogAncestors = findAncestors($as, 'dog');
echo "Ancestors of 'dog': " . implode(' -> ', $dogAncestors) . "\n\n";

// ============================================================================
// 5. Finding Common Ancestors
// ============================================================================

echo "5. Finding Common Ancestors\n";
echo str_repeat("-", 50) . "\n";

function findCommonAncestors(AtomSpace $as, string $concept1, string $concept2): array
{
    $ancestors1 = array_flip(findAncestors($as, $concept1));
    $ancestors2 = findAncestors($as, $concept2);
    
    $common = [];
    foreach ($ancestors2 as $ancestor) {
        if (isset($ancestors1[$ancestor])) {
            $common[] = $ancestor;
        }
    }
    
    return $common;
}

$common = findCommonAncestors($as, 'dog', 'penguin');
echo "Common ancestors of 'dog' and 'penguin': " . implode(', ', $common) . "\n\n";

// ============================================================================
// 6. Inference Example: Who Might Like What?
// ============================================================================

echo "6. Simple Inference: Property Inheritance\n";
echo str_repeat("-", 50) . "\n";

/**
 * Infer properties for a concept based on its ancestors.
 * If X is-a Y and Y has-property P, then X might have P.
 */
function inferProperties(AtomSpace $as, string $conceptName): array
{
    $properties = [];
    $ancestors = findAncestors($as, $conceptName);
    array_unshift($ancestors, $conceptName); // Include self
    
    foreach ($ancestors as $ancestor) {
        $node = $as->getNode('ConceptNode', $ancestor);
        if ($node === null) continue;
        
        // Find EvaluationLinks where this concept is an argument
        foreach ($node->getIncomingByType('ListLink') as $listLink) {
            foreach ($listLink->getIncomingByType('EvaluationLink') as $evalLink) {
                $outgoing = $evalLink->getOutgoing();
                if (count($outgoing) >= 2) {
                    $predicate = $outgoing[0];
                    if ($predicate instanceof Node) {
                        $predName = $predicate->getName();
                        $tv = $evalLink->getTruthValue();
                        $properties[$predName] = [
                            'strength' => $tv->getStrength(),
                            'confidence' => $tv->getConfidence(),
                            'from' => $ancestor
                        ];
                    }
                }
            }
        }
    }
    
    return $properties;
}

echo "Inferred properties for 'penguin':\n";
$penguinProps = inferProperties($as, 'penguin');
foreach ($penguinProps as $prop => $info) {
    printf("  %s: %.2f (from %s)\n", $prop, $info['strength'], $info['from']);
}

echo "\nInferred properties for 'sparrow':\n";
$sparrowProps = inferProperties($as, 'sparrow');
foreach ($sparrowProps as $prop => $info) {
    printf("  %s: %.2f (from %s)\n", $prop, $info['strength'], $info['from']);
}

echo "\nInferred properties for 'dog':\n";
$dogProps = inferProperties($as, 'dog');
foreach ($dogProps as $prop => $info) {
    printf("  %s: %.2f (from %s)\n", $prop, $info['strength'], $info['from']);
}

// ============================================================================
// 7. Graph Traversal
// ============================================================================

echo "\n7. Graph Traversal: Finding Connected Concepts\n";
echo str_repeat("-", 50) . "\n";

/**
 * Find all concepts connected to a given concept within N hops.
 */
function findConnected(AtomSpace $as, string $conceptName, int $maxHops = 2): array
{
    $connected = [];
    $toProcess = [[$conceptName, 0]];
    $visited = [];
    
    while (!empty($toProcess)) {
        [$current, $hops] = array_shift($toProcess);
        
        if (isset($visited[$current]) || $hops > $maxHops) {
            continue;
        }
        $visited[$current] = true;
        
        $node = $as->getNode('ConceptNode', $current);
        if ($node === null) continue;
        
        // Get all links involving this node
        foreach ($node->getIncomingSet() as $link) {
            foreach ($link->getOutgoing() as $atom) {
                if ($atom instanceof Node && $atom->getTypeName() === 'ConceptNode') {
                    $name = $atom->getName();
                    if (!isset($visited[$name])) {
                        $connected[$name] = $hops + 1;
                        $toProcess[] = [$name, $hops + 1];
                    }
                }
            }
        }
    }
    
    return $connected;
}

$connected = findConnected($as, 'dog', 2);
echo "Concepts connected to 'dog' (within 2 hops):\n";
foreach ($connected as $concept => $hops) {
    echo "  {$concept} ({$hops} hop" . ($hops > 1 ? 's' : '') . ")\n";
}

echo "\n=== Pattern Matching Examples Complete ===\n";
