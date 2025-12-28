<?php

/**
 * Basic Usage Examples for PHP AtomSpace
 * 
 * This file demonstrates the fundamental operations of the AtomSpace,
 * including creating atoms, building knowledge graphs, and querying.
 */

require_once __DIR__ . '/../src/autoload.php';

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;
use OpenCog\AtomSpace\Atom\AtomFactory;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;
use OpenCog\AtomSpace\TruthValue\CountTruthValue;
use OpenCog\AtomSpace\Value\FloatValue;
use OpenCog\AtomSpace\Query\Query;
use OpenCog\AtomSpace\Storage\JsonStorage;
use OpenCog\AtomSpace\Storage\AtomeseSerializer;

echo "=== PHP AtomSpace Basic Usage Examples ===\n\n";

// ============================================================================
// 1. Creating an AtomSpace and Adding Atoms
// ============================================================================

echo "1. Creating AtomSpace and Adding Atoms\n";
echo str_repeat("-", 50) . "\n";

$atomSpace = new AtomSpace('my-knowledge-base');

// Create nodes using the AtomSpace
$dog = $atomSpace->addNode('ConceptNode', 'dog');
$cat = $atomSpace->addNode('ConceptNode', 'cat');
$animal = $atomSpace->addNode('ConceptNode', 'animal');
$mammal = $atomSpace->addNode('ConceptNode', 'mammal');

echo "Created nodes: dog, cat, animal, mammal\n";

// Create links (relationships)
$dogIsAnimal = $atomSpace->addLink('InheritanceLink', [$dog, $animal]);
$catIsAnimal = $atomSpace->addLink('InheritanceLink', [$cat, $animal]);
$dogIsMammal = $atomSpace->addLink('InheritanceLink', [$dog, $mammal]);
$catIsMammal = $atomSpace->addLink('InheritanceLink', [$cat, $mammal]);

echo "Created inheritance links\n";
echo "AtomSpace size: {$atomSpace->size()} atoms\n\n";

// ============================================================================
// 2. Using Truth Values
// ============================================================================

echo "2. Using Truth Values\n";
echo str_repeat("-", 50) . "\n";

// Set truth values on atoms
$dogIsAnimal->setTruthValue(new SimpleTruthValue(0.95, 0.99));
echo "Set truth value on 'dog is animal': (stv 0.95 0.99)\n";

// Create with truth value
$bird = $atomSpace->addNode('ConceptNode', 'bird');
$birdIsAnimal = $atomSpace->addLink('InheritanceLink', [$bird, $animal]);
$birdIsAnimal->setTruthValue(new SimpleTruthValue(0.90, 0.85));

// Using CountTruthValue for evidence accumulation
$ctv = CountTruthValue::fromStrengthAndCount(0.8, 100);
echo "CountTruthValue: strength={$ctv->getStrength()}, count={$ctv->getCount()}\n";

// Increment with new evidence
$ctv = $ctv->increment(true);  // positive observation
$ctv = $ctv->increment(true);
$ctv = $ctv->increment(false); // negative observation
echo "After 3 observations: strength={$ctv->getStrength()}, count={$ctv->getCount()}\n\n";

// ============================================================================
// 3. Using the AtomFactory for Convenient Creation
// ============================================================================

echo "3. Using AtomFactory\n";
echo str_repeat("-", 50) . "\n";

$factory = new AtomFactory($atomSpace);

// Create semantic relationships easily
$factory->inheritance('penguin', 'bird', new SimpleTruthValue(0.99, 0.95));
$factory->inheritance('sparrow', 'bird', new SimpleTruthValue(0.99, 0.95));

// Create predicate evaluations: "Jack likes dogs"
$likesLink = $factory->evaluation('likes', ['Jack', 'dog'], new SimpleTruthValue(0.8, 0.7));
echo "Created: Jack likes dog\n";

// Create membership: "dog is a member of pets"
$factory->member('dog', 'pets');
$factory->member('cat', 'pets');
$factory->member('bird', 'pets');
echo "Created membership relations\n\n";

// ============================================================================
// 4. Parsing Atomese Strings
// ============================================================================

echo "4. Parsing Atomese Strings\n";
echo str_repeat("-", 50) . "\n";

$atomese = '(EvaluationLink
  (PredicateNode "owns")
  (ListLink
    (ConceptNode "Mary")
    (ConceptNode "cat")))';

$ownsLink = $factory->parse($atomese);
echo "Parsed: Mary owns cat\n";
echo "Link type: {$ownsLink->getTypeName()}\n";
echo "Arity: {$ownsLink->getArity()}\n\n";

// ============================================================================
// 5. Querying the AtomSpace
// ============================================================================

echo "5. Querying the AtomSpace\n";
echo str_repeat("-", 50) . "\n";

$query = Query::on($atomSpace);

// Find all inheritance relationships
$inheritance = $query->findInheritance();
echo "Found " . count($inheritance) . " inheritance relationships:\n";
foreach ($inheritance as $rel) {
    $sub = $rel['subclass'];
    $sup = $rel['superclass'];
    if ($sub instanceof Node && $sup instanceof Node) {
        echo "  {$sub->getName()} is-a {$sup->getName()}\n";
    }
}

// Find all evaluations of 'likes'
$likes = $query->findEvaluations('likes');
echo "\nFound " . count($likes) . " 'likes' evaluations:\n";
foreach ($likes as $eval) {
    $args = array_map(fn($a) => $a instanceof Node ? $a->getName() : '?', $eval['arguments']);
    echo "  likes(" . implode(', ', $args) . ")\n";
}

// Find members of 'pets'
$pets = $query->findMembers('pets');
echo "\nMembers of 'pets': ";
echo implode(', ', array_map(fn($a) => $a instanceof Node ? $a->getName() : '?', $pets));
echo "\n\n";

// ============================================================================
// 6. Attaching Custom Values to Atoms
// ============================================================================

echo "6. Attaching Custom Values\n";
echo str_repeat("-", 50) . "\n";

// Attach a vector embedding to a concept
$dogNode = $atomSpace->getNode('ConceptNode', 'dog');
$embedding = FloatValue::of(0.1, 0.5, 0.3, 0.8, 0.2);
$dogNode->setValue('embedding', $embedding);

echo "Attached embedding to 'dog': {$embedding}\n";

// Retrieve and use the embedding
$retrieved = $dogNode->getValue('embedding');
if ($retrieved instanceof FloatValue) {
    echo "Retrieved embedding mean: {$retrieved->mean()}\n";
}

// ============================================================================
// 7. Saving and Loading AtomSpace
// ============================================================================

echo "\n7. Persistence (JSON Storage)\n";
echo str_repeat("-", 50) . "\n";

$storage = new JsonStorage('/tmp/my_knowledge.json');
$storage->save($atomSpace);
echo "Saved AtomSpace to /tmp/my_knowledge.json\n";

// Load into a new AtomSpace
$loadedAS = $storage->load();
echo "Loaded AtomSpace: {$loadedAS->size()} atoms\n";

// Verify data integrity
$loadedDog = $loadedAS->getNode('ConceptNode', 'dog');
if ($loadedDog) {
    $tv = $loadedAS->getLink('InheritanceLink', [
        $loadedDog,
        $loadedAS->getNode('ConceptNode', 'animal')
    ])?->getTruthValue();
    if ($tv) {
        echo "Loaded 'dog is animal' truth value: (stv {$tv->getStrength()} {$tv->getConfidence()})\n";
    }
}

// ============================================================================
// 8. Atomese Serialization
// ============================================================================

echo "\n8. Atomese Serialization\n";
echo str_repeat("-", 50) . "\n";

$serializer = new AtomeseSerializer();

// Serialize a single atom
$serialized = $serializer->serialize($dogIsAnimal);
echo "Serialized InheritanceLink:\n{$serialized}\n";

// Serialize entire AtomSpace to file
$serializer->saveToFile($atomSpace, '/tmp/knowledge.scm');
echo "\nSaved AtomSpace to /tmp/knowledge.scm\n";

// ============================================================================
// 9. Using Frames (Layered AtomSpaces)
// ============================================================================

echo "\n9. Using Frames (Layered AtomSpaces)\n";
echo str_repeat("-", 50) . "\n";

// Create a frame (child AtomSpace) for hypothetical reasoning
$hypothesis = $atomSpace->createFrame('hypothesis');

// Add hypothetical knowledge
$hypothesis->addNode('ConceptNode', 'unicorn');
$unicorn = $hypothesis->getNode('ConceptNode', 'unicorn');
$hypothesis->addLink('InheritanceLink', [$unicorn, $animal]);

echo "Base AtomSpace: {$atomSpace->localSize()} atoms\n";
echo "Hypothesis frame: {$hypothesis->localSize()} local atoms, {$hypothesis->size()} total\n";

// Frame can see parent atoms
$dogInFrame = $hypothesis->getNode('ConceptNode', 'dog');
echo "Can see 'dog' from frame: " . ($dogInFrame ? 'yes' : 'no') . "\n";

// Parent cannot see frame atoms
$unicornInBase = $atomSpace->getNode('ConceptNode', 'unicorn');
echo "Can see 'unicorn' from base: " . ($unicornInBase ? 'yes' : 'no') . "\n";

// ============================================================================
// 10. Statistics
// ============================================================================

echo "\n10. AtomSpace Statistics\n";
echo str_repeat("-", 50) . "\n";

$stats = $atomSpace->getStats();
echo "Total atoms: {$stats['total_atoms']}\n";
echo "Types:\n";
foreach ($stats['types'] as $type => $count) {
    echo "  {$type}: {$count}\n";
}

// Cleanup
unlink('/tmp/my_knowledge.json');
unlink('/tmp/knowledge.scm');

echo "\n=== Examples Complete ===\n";
