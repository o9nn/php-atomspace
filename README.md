# PHP AtomSpace

A pure PHP adaptation of [OpenCog AtomSpace](https://github.com/opencog/atomspace) - a hypergraph knowledge representation framework for building AI systems.

## Overview

AtomSpace is an in-memory hypergraph database designed for knowledge representation and reasoning. This PHP implementation provides the core functionality of the original C++ AtomSpace, making it accessible for PHP applications.

### Key Features

- **Hypergraph Database**: Store and query knowledge as a typed hypergraph
- **Atoms**: Nodes and Links as fundamental knowledge units
- **Truth Values**: Probabilistic truth values with strength and confidence
- **Attention Values**: Importance tracking for attention allocation
- **Pattern Matching**: Query the knowledge base using patterns with variables
- **Persistence**: Save/load AtomSpaces to JSON or Atomese format
- **Frames**: Layered AtomSpaces for hypothetical reasoning

## Installation

### Using Composer

```bash
composer require opencog/atomspace-php
```

### Manual Installation

Clone or download the repository and include the autoloader:

```php
require_once 'path/to/php-atomspace/src/autoload.php';
```

## Quick Start

```php
<?php
require_once 'src/autoload.php';

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;

// Create an AtomSpace
$as = new AtomSpace('my-knowledge-base');

// Add nodes
$dog = $as->addNode('ConceptNode', 'dog');
$animal = $as->addNode('ConceptNode', 'animal');

// Create relationships
$inheritance = $as->addLink('InheritanceLink', [$dog, $animal]);
$inheritance->setTruthValue(new SimpleTruthValue(0.95, 0.99));

// Query
$animals = $as->getAtomsByType('ConceptNode');
echo "Found " . count($animals) . " concepts\n";
```

## Core Concepts

### Atoms

Atoms are the fundamental units of knowledge. There are two types:

**Nodes** - Identified by type and name:
```php
$concept = Node::concept('dog');           // ConceptNode
$predicate = Node::predicate('is-a');      // PredicateNode
$number = Node::number(42);                // NumberNode
$variable = Node::variable('$x');          // VariableNode
```

**Links** - Connect atoms together:
```php
$inheritance = Link::inheritance($dog, $animal);
$evaluation = Link::evaluation($predicate, $arguments);
$list = Link::list([$a, $b, $c]);
```

### Truth Values

Truth values represent probabilistic truth:

```php
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;
use OpenCog\AtomSpace\TruthValue\CountTruthValue;

// Simple truth value (strength, confidence)
$stv = new SimpleTruthValue(0.8, 0.9);

// Count truth value (with observation count)
$ctv = CountTruthValue::fromStrengthAndCount(0.7, 100);
$ctv = $ctv->increment(true);  // Add positive observation
```

### Attention Values

Track importance for attention allocation:

```php
use OpenCog\AtomSpace\Value\AttentionValue;

$av = new AttentionValue(100, 50);  // STI, LTI
$atom->setAttentionValue($av);

if ($av->isInAttentionalFocus()) {
    // High importance atom
}
```

### Custom Values

Attach arbitrary data to atoms:

```php
use OpenCog\AtomSpace\Value\FloatValue;
use OpenCog\AtomSpace\Value\StringValue;

// Vector embedding
$embedding = FloatValue::of(0.1, 0.5, 0.3, 0.8);
$atom->setValue('embedding', $embedding);

// Tags
$tags = StringValue::of('important', 'reviewed');
$atom->setValue('tags', $tags);
```

## AtomFactory

The AtomFactory provides convenient methods for creating common patterns:

```php
use OpenCog\AtomSpace\Atom\AtomFactory;

$factory = new AtomFactory($atomSpace);

// Create inheritance
$factory->inheritance('dog', 'animal', new SimpleTruthValue(0.9, 0.8));

// Create evaluation: likes(Jack, dog)
$factory->evaluation('likes', ['Jack', 'dog']);

// Create membership
$factory->member('dog', 'pets');

// Parse Atomese string
$atom = $factory->parse('(InheritanceLink (ConceptNode "dog") (ConceptNode "animal"))');
```

## Pattern Matching

Query the AtomSpace using patterns with variables:

```php
use OpenCog\AtomSpace\Query\Pattern;
use OpenCog\AtomSpace\Query\PatternMatcher;

// Find all things that are animals
// Pattern: (InheritanceLink $x (ConceptNode "animal"))
$animal = $as->getNode('ConceptNode', 'animal');
$varX = Node::variable('$x');
$pattern = new Pattern(new Link('InheritanceLink', [$varX, $animal]));

$matcher = new PatternMatcher($as);
$results = $matcher->match($pattern);

foreach ($results as $binding) {
    $x = $binding->get('$x');
    echo $x->getName() . " is an animal\n";
}
```

### Query Builder

Use the fluent Query interface:

```php
use OpenCog\AtomSpace\Query\Query;

$query = Query::on($atomSpace);

// Find inheritance relationships
$inheritance = $query->findInheritance();

// Find evaluations of a predicate
$likes = $query->findEvaluations('likes');

// Find members of a set
$pets = $query->findMembers('pets');
```

## Persistence

### JSON Storage

```php
use OpenCog\AtomSpace\Storage\JsonStorage;

$storage = new JsonStorage('/path/to/knowledge.json');

// Save
$storage->save($atomSpace);

// Load
$loadedAS = $storage->load();
```

### Atomese Format

```php
use OpenCog\AtomSpace\Storage\AtomeseSerializer;

$serializer = new AtomeseSerializer();

// Serialize to string
$atomese = $serializer->serialize($atom);

// Save to file
$serializer->saveToFile($atomSpace, '/path/to/knowledge.scm');

// Load from file
$as = $serializer->loadFromFile('/path/to/knowledge.scm');
```

## Frames (Layered AtomSpaces)

Create child AtomSpaces for hypothetical reasoning:

```php
// Base knowledge
$base = new AtomSpace('base');
$base->addNode('ConceptNode', 'dog');

// Create hypothesis frame
$hypothesis = $base->createFrame('hypothesis');

// Add hypothetical knowledge
$hypothesis->addNode('ConceptNode', 'unicorn');

// Frame can see parent atoms
$dog = $hypothesis->getNode('ConceptNode', 'dog');  // Found!

// Parent cannot see frame atoms
$unicorn = $base->getNode('ConceptNode', 'unicorn');  // null
```

## Atom Types

### Node Types

| Type | Description | Example |
|------|-------------|---------|
| `ConceptNode` | General concepts | `(ConceptNode "dog")` |
| `PredicateNode` | Predicates/relations | `(PredicateNode "likes")` |
| `NumberNode` | Numeric values | `(NumberNode "42")` |
| `VariableNode` | Pattern variables | `(VariableNode "$x")` |
| `TypeNode` | Type references | `(TypeNode "ConceptNode")` |
| `SchemaNode` | Executable schemas | `(SchemaNode "add")` |
| `AnchorNode` | Named anchors | `(AnchorNode "my-list")` |
| `GlobNode` | Multi-match variables | `(GlobNode "$args")` |

### Link Types

| Type | Description | Example |
|------|-------------|---------|
| `ListLink` | Ordered list | `(ListLink A B C)` |
| `SetLink` | Unordered set | `(SetLink A B C)` |
| `InheritanceLink` | Is-a relationship | `(InheritanceLink dog animal)` |
| `EvaluationLink` | Predicate evaluation | `(EvaluationLink pred args)` |
| `MemberLink` | Set membership | `(MemberLink item set)` |
| `SimilarityLink` | Similarity | `(SimilarityLink A B)` |
| `ImplicationLink` | Implication | `(ImplicationLink A B)` |
| `AndLink` | Logical AND | `(AndLink A B)` |
| `OrLink` | Logical OR | `(OrLink A B)` |
| `NotLink` | Logical NOT | `(NotLink A)` |

## Examples

See the `examples/` directory for complete examples:

- `basic_usage.php` - Core functionality demonstration
- `pattern_matching.php` - Pattern matching and queries
- `knowledge_graph.php` - Building a movie knowledge graph

## API Reference

### AtomSpace

```php
$as = new AtomSpace('name');
$as->addNode($type, $name, $tv);
$as->addLink($type, $outgoing, $tv);
$as->getNode($type, $name);
$as->getLink($type, $outgoing);
$as->getAtomsByType($type, $includeSubtypes);
$as->remove($atom);
$as->size();
$as->clear();
$as->createFrame($name);
```

### Atom

```php
$atom->getType();
$atom->getTypeName();
$atom->isNode();
$atom->isLink();
$atom->getTruthValue();
$atom->setTruthValue($tv);
$atom->getAttentionValue();
$atom->setAttentionValue($av);
$atom->getValue($key);
$atom->setValue($key, $value);
$atom->getIncomingSet();
$atom->getHash();
```

### Node

```php
$node->getName();
$node->isVariable();
Node::concept($name);
Node::predicate($name);
Node::variable($name);
Node::number($value);
```

### Link

```php
$link->getOutgoing();
$link->getOutgoingAtom($index);
$link->getArity();
$link->contains($atom);
$link->containsVariable();
Link::inheritance($sub, $super);
Link::evaluation($pred, $args);
Link::list($atoms);
```

## Requirements

- PHP 8.1 or higher
- JSON extension (usually included)

## License

AGPL-3.0-or-later (same as OpenCog AtomSpace)

## Credits

This is a PHP adaptation of the [OpenCog AtomSpace](https://github.com/opencog/atomspace) project. The original AtomSpace is developed by the OpenCog Foundation.

## Contributing

Contributions are welcome! Please feel free to submit issues and pull requests.
