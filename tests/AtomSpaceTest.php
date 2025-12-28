<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Tests;

require_once __DIR__ . '/../src/autoload.php';

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Type;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;
use OpenCog\AtomSpace\Atom\AtomFactory;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;
use OpenCog\AtomSpace\TruthValue\CountTruthValue;
use OpenCog\AtomSpace\TruthValue\IndefiniteTruthValue;
use OpenCog\AtomSpace\Value\FloatValue;
use OpenCog\AtomSpace\Value\StringValue;
use OpenCog\AtomSpace\Value\AttentionValue;
use OpenCog\AtomSpace\Query\Pattern;
use OpenCog\AtomSpace\Query\PatternMatcher;
use OpenCog\AtomSpace\Query\Query;
use OpenCog\AtomSpace\Storage\JsonStorage;
use OpenCog\AtomSpace\Storage\AtomeseSerializer;

/**
 * Test suite for PHP AtomSpace implementation.
 */
class AtomSpaceTest
{
    private int $passed = 0;
    private int $failed = 0;
    private array $errors = [];

    public function run(): void
    {
        echo "=== PHP AtomSpace Test Suite ===\n\n";

        $this->testTypeSystem();
        $this->testNodes();
        $this->testLinks();
        $this->testAtomSpace();
        $this->testTruthValues();
        $this->testAttentionValues();
        $this->testValues();
        $this->testPatternMatching();
        $this->testQueries();
        $this->testSerialization();
        $this->testAtomeseParser();
        $this->testFrames();

        echo "\n=== Test Results ===\n";
        echo "Passed: {$this->passed}\n";
        echo "Failed: {$this->failed}\n";

        if (!empty($this->errors)) {
            echo "\nErrors:\n";
            foreach ($this->errors as $error) {
                echo "  - {$error}\n";
            }
        }
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo "  ✓ {$message}\n";
        } else {
            $this->failed++;
            $this->errors[] = $message;
            echo "  ✗ {$message}\n";
        }
    }

    private function testTypeSystem(): void
    {
        echo "Testing Type System...\n";

        Type::initialize();

        $nodeType = Type::get('Node');
        $this->assert($nodeType !== null, 'Node type exists');

        $conceptType = Type::get('ConceptNode');
        $this->assert($conceptType !== null, 'ConceptNode type exists');
        $this->assert($conceptType->isNode(), 'ConceptNode is a Node');
        $this->assert(!$conceptType->isLink(), 'ConceptNode is not a Link');

        $linkType = Type::get('InheritanceLink');
        $this->assert($linkType !== null, 'InheritanceLink type exists');
        $this->assert($linkType->isLink(), 'InheritanceLink is a Link');
        $this->assert(!$linkType->isNode(), 'InheritanceLink is not a Node');

        $this->assert($conceptType->isA($nodeType), 'ConceptNode is-a Node');

        echo "\n";
    }

    private function testNodes(): void
    {
        echo "Testing Nodes...\n";

        $node = new Node('ConceptNode', 'dog');
        $this->assert($node->getName() === 'dog', 'Node name is correct');
        $this->assert($node->getTypeName() === 'ConceptNode', 'Node type is correct');
        $this->assert($node->isNode(), 'Node isNode() returns true');
        $this->assert(!$node->isLink(), 'Node isLink() returns false');

        // Test factory methods
        $concept = Node::concept('cat');
        $this->assert($concept->getTypeName() === 'ConceptNode', 'Node::concept creates ConceptNode');

        $predicate = Node::predicate('is-a');
        $this->assert($predicate->getTypeName() === 'PredicateNode', 'Node::predicate creates PredicateNode');

        $number = Node::number(42);
        $this->assert($number->getName() === '42', 'NumberNode stores numeric value');

        $variable = Node::variable('$x');
        $this->assert($variable->isVariable(), 'VariableNode isVariable() returns true');

        echo "\n";
    }

    private function testLinks(): void
    {
        echo "Testing Links...\n";

        $dog = Node::concept('dog');
        $animal = Node::concept('animal');

        $link = Link::inheritance($dog, $animal);
        $this->assert($link->getTypeName() === 'InheritanceLink', 'InheritanceLink type is correct');
        $this->assert($link->getArity() === 2, 'Link arity is 2');
        $this->assert($link->isLink(), 'Link isLink() returns true');
        $this->assert(!$link->isNode(), 'Link isNode() returns false');

        $outgoing = $link->getOutgoing();
        $this->assert($outgoing[0]->equals($dog), 'First outgoing atom is dog');
        $this->assert($outgoing[1]->equals($animal), 'Second outgoing atom is animal');

        // Test incoming set
        $this->assert(count($dog->getIncomingSet()) === 1, 'Dog has 1 incoming link');
        $this->assert($dog->getIncomingSet()[0]->equals($link), 'Dog incoming is the inheritance link');

        // Test ListLink
        $list = Link::list([$dog, $animal]);
        $this->assert($list->getTypeName() === 'ListLink', 'ListLink type is correct');

        // Test nested links
        $pred = Node::predicate('likes');
        $jack = Node::concept('Jack');
        $argList = Link::list([$jack, $dog]);
        $eval = Link::evaluation($pred, $argList);
        $this->assert($eval->getTypeName() === 'EvaluationLink', 'EvaluationLink type is correct');

        echo "\n";
    }

    private function testAtomSpace(): void
    {
        echo "Testing AtomSpace...\n";

        $as = new AtomSpace('test');
        $this->assert($as->getName() === 'test', 'AtomSpace name is correct');
        $this->assert($as->size() === 0, 'Empty AtomSpace has size 0');

        // Add nodes
        $dog = $as->addNode('ConceptNode', 'dog');
        $this->assert($as->size() === 1, 'AtomSpace size is 1 after adding node');

        // Adding same node returns existing
        $dog2 = $as->addNode('ConceptNode', 'dog');
        $this->assert($dog->equals($dog2), 'Adding same node returns existing');
        $this->assert($as->size() === 1, 'Size unchanged after adding duplicate');

        // Add link
        $animal = $as->addNode('ConceptNode', 'animal');
        $link = $as->addLink('InheritanceLink', [$dog, $animal]);
        $this->assert($as->size() === 3, 'AtomSpace has 3 atoms');

        // Get by type
        $nodes = $as->getAtomsByType('ConceptNode');
        $this->assert(count($nodes) === 2, 'Found 2 ConceptNodes');

        $links = $as->getAtomsByType('InheritanceLink');
        $this->assert(count($links) === 1, 'Found 1 InheritanceLink');

        // Get node by name
        $found = $as->getNode('ConceptNode', 'dog');
        $this->assert($found !== null && $found->equals($dog), 'Found node by name');

        // Has node
        $this->assert($as->hasNode('ConceptNode', 'dog'), 'hasNode returns true');
        $this->assert(!$as->hasNode('ConceptNode', 'cat'), 'hasNode returns false for missing');

        // Remove
        $as->remove($link);
        $this->assert($as->size() === 2, 'Size is 2 after removing link');

        echo "\n";
    }

    private function testTruthValues(): void
    {
        echo "Testing TruthValues...\n";

        // SimpleTruthValue
        $stv = new SimpleTruthValue(0.8, 0.9);
        $this->assert(abs($stv->getStrength() - 0.8) < 0.001, 'STV strength is 0.8');
        $this->assert(abs($stv->getConfidence() - 0.9) < 0.001, 'STV confidence is 0.9');
        $this->assert($stv->isTrue(), 'STV with strength 0.8 isTrue');

        // Negation
        $neg = $stv->negate();
        $this->assert(abs($neg->getStrength() - 0.2) < 0.001, 'Negated strength is 0.2');

        // AND/OR
        $stv2 = new SimpleTruthValue(0.6, 0.7);
        $andTv = $stv->and($stv2);
        $this->assert(abs($andTv->getStrength() - 0.6) < 0.001, 'AND takes minimum strength');

        $orTv = $stv->or($stv2);
        $this->assert(abs($orTv->getStrength() - 0.8) < 0.001, 'OR takes maximum strength');

        // CountTruthValue
        $ctv = CountTruthValue::fromStrengthAndCount(0.7, 100);
        $this->assert(abs($ctv->getStrength() - 0.7) < 0.001, 'CTV strength is 0.7');
        $this->assert($ctv->getCount() === 100.0, 'CTV count is 100');

        $ctv2 = $ctv->increment(true);
        $this->assert($ctv2->getCount() === 101.0, 'Incremented count is 101');

        // IndefiniteTruthValue
        $itv = new IndefiniteTruthValue(0.3, 0.7, 0.8);
        $this->assert(abs($itv->getLowerBound() - 0.3) < 0.001, 'ITV lower bound is 0.3');
        $this->assert(abs($itv->getUpperBound() - 0.7) < 0.001, 'ITV upper bound is 0.7');
        $this->assert(abs($itv->getStrength() - 0.5) < 0.001, 'ITV strength (mean) is 0.5');

        echo "\n";
    }

    private function testAttentionValues(): void
    {
        echo "Testing AttentionValues...\n";

        $av = new AttentionValue(100, 50);
        $this->assert($av->getSTI() === 100, 'AV STI is 100');
        $this->assert($av->getLTI() === 50, 'AV LTI is 50');
        $this->assert($av->isInAttentionalFocus(), 'AV with STI 100 is in focus');

        $av2 = $av->incrementSTI(50);
        $this->assert($av2->getSTI() === 150, 'Incremented STI is 150');

        $av3 = $av->decaySTI(0.5);
        $this->assert($av3->getSTI() === 50, 'Decayed STI is 50');

        echo "\n";
    }

    private function testValues(): void
    {
        echo "Testing Values...\n";

        // FloatValue
        $fv = FloatValue::of(1.0, 2.0, 3.0);
        $this->assert($fv->size() === 3, 'FloatValue size is 3');
        $this->assert(abs($fv->sum() - 6.0) < 0.001, 'FloatValue sum is 6.0');
        $this->assert(abs($fv->mean() - 2.0) < 0.001, 'FloatValue mean is 2.0');

        $fv2 = FloatValue::of(1.0, 1.0, 1.0);
        $dot = $fv->dot($fv2);
        $this->assert(abs($dot - 6.0) < 0.001, 'Dot product is 6.0');

        // StringValue
        $sv = StringValue::of('hello', 'world');
        $this->assert($sv->size() === 2, 'StringValue size is 2');
        $this->assert($sv->concat(' ') === 'hello world', 'StringValue concat works');

        // Attach value to atom
        $as = new AtomSpace();
        $node = $as->addNode('ConceptNode', 'test');
        $node->setValue('embedding', $fv);
        $this->assert($node->hasValue('embedding'), 'Node has value');
        $retrieved = $node->getValue('embedding');
        $this->assert($retrieved instanceof FloatValue, 'Retrieved value is FloatValue');

        echo "\n";
    }

    private function testPatternMatching(): void
    {
        echo "Testing Pattern Matching...\n";

        $as = new AtomSpace();

        // Create knowledge base
        $dog = $as->addNode('ConceptNode', 'dog');
        $cat = $as->addNode('ConceptNode', 'cat');
        $animal = $as->addNode('ConceptNode', 'animal');
        $mammal = $as->addNode('ConceptNode', 'mammal');

        $as->addLink('InheritanceLink', [$dog, $animal]);
        $as->addLink('InheritanceLink', [$cat, $animal]);
        $as->addLink('InheritanceLink', [$dog, $mammal]);
        $as->addLink('InheritanceLink', [$cat, $mammal]);

        // Pattern: (InheritanceLink $x (ConceptNode "animal"))
        $varX = Node::variable('$x');
        $pattern = new Pattern(new Link('InheritanceLink', [$varX, $animal]));

        $matcher = new PatternMatcher($as);
        $results = $matcher->match($pattern);

        $this->assert(count($results) === 2, 'Found 2 matches for inheritance to animal');

        // Check that dog and cat were matched
        $matchedNames = [];
        foreach ($results as $binding) {
            $atom = $binding->get('$x');
            if ($atom instanceof Node) {
                $matchedNames[] = $atom->getName();
            }
        }
        sort($matchedNames);
        $this->assert($matchedNames === ['cat', 'dog'], 'Matched dog and cat');

        echo "\n";
    }

    private function testQueries(): void
    {
        echo "Testing Queries...\n";

        $as = new AtomSpace();
        $factory = new AtomFactory($as);

        // Create knowledge
        $factory->inheritance('dog', 'animal', new SimpleTruthValue(0.9, 0.8));
        $factory->inheritance('cat', 'animal', new SimpleTruthValue(0.9, 0.8));
        $factory->evaluation('likes', ['Jack', 'dog'], new SimpleTruthValue(0.8, 0.7));
        $factory->evaluation('likes', ['Mary', 'cat'], new SimpleTruthValue(0.9, 0.9));
        $factory->member('dog', 'pets');
        $factory->member('cat', 'pets');

        // Query inheritance
        $query = Query::on($as);
        $inheritance = $query->findInheritance();
        $this->assert(count($inheritance) === 2, 'Found 2 inheritance relationships');

        // Query evaluations
        $evals = $query->findEvaluations('likes');
        $this->assert(count($evals) === 2, 'Found 2 likes evaluations');

        // Query members
        $members = $query->findMembers('pets');
        $this->assert(count($members) === 2, 'Found 2 members of pets');

        echo "\n";
    }

    private function testSerialization(): void
    {
        echo "Testing Serialization...\n";

        $as = new AtomSpace('test');
        $dog = $as->addNode('ConceptNode', 'dog');
        $dog->setTruthValue(new SimpleTruthValue(0.9, 0.8));
        $animal = $as->addNode('ConceptNode', 'animal');
        $as->addLink('InheritanceLink', [$dog, $animal]);

        // JSON Storage
        $storage = new JsonStorage('/tmp/atomspace_test.json');
        $storage->save($as);

        $loaded = $storage->load();
        $this->assert($loaded->size() === 3, 'Loaded AtomSpace has 3 atoms');

        $loadedDog = $loaded->getNode('ConceptNode', 'dog');
        $this->assert($loadedDog !== null, 'Loaded dog node exists');
        $this->assert(abs($loadedDog->getTruthValue()->getStrength() - 0.9) < 0.001, 'Loaded TV strength preserved');

        // Cleanup
        unlink('/tmp/atomspace_test.json');

        echo "\n";
    }

    private function testAtomeseParser(): void
    {
        echo "Testing Atomese Parser...\n";

        $as = new AtomSpace();
        $factory = new AtomFactory($as);

        // Parse simple node
        $node = $factory->parse('(ConceptNode "dog")');
        $this->assert($node instanceof Node, 'Parsed node is Node');
        $this->assert($node->getName() === 'dog', 'Parsed node name is dog');

        // Parse link
        $as2 = new AtomSpace();
        $factory2 = new AtomFactory($as2);
        $link = $factory2->parse('(InheritanceLink (ConceptNode "dog") (ConceptNode "animal"))');
        $this->assert($link instanceof Link, 'Parsed link is Link');
        $this->assert($link->getArity() === 2, 'Parsed link has arity 2');

        // Serialize and parse back
        $serializer = new AtomeseSerializer();
        $atomese = $serializer->serialize($link);
        $this->assert(str_contains($atomese, 'InheritanceLink'), 'Serialized contains InheritanceLink');

        echo "\n";
    }

    private function testFrames(): void
    {
        echo "Testing Frames (Layered AtomSpaces)...\n";

        $base = new AtomSpace('base');
        $dog = $base->addNode('ConceptNode', 'dog');
        $animal = $base->addNode('ConceptNode', 'animal');
        $base->addLink('InheritanceLink', [$dog, $animal]);

        // Create frame (child AtomSpace)
        $frame = $base->createFrame('frame1');
        $this->assert($frame->getParent() === $base, 'Frame has correct parent');

        // Frame can see parent atoms
        $foundDog = $frame->getNode('ConceptNode', 'dog');
        $this->assert($foundDog !== null, 'Frame can see parent node');

        // Add to frame
        $cat = $frame->addNode('ConceptNode', 'cat');
        $frame->addLink('InheritanceLink', [$cat, $animal]);

        $this->assert($frame->localSize() === 2, 'Frame has 2 local atoms');
        $this->assert($frame->size() === 5, 'Frame total size is 5');

        // Parent doesn't see frame atoms
        $this->assert($base->getNode('ConceptNode', 'cat') === null, 'Parent cannot see frame atoms');

        echo "\n";
    }
}

// Run tests
$test = new AtomSpaceTest();
$test->run();
