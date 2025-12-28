<?php

/**
 * Knowledge Graph Example for PHP AtomSpace
 * 
 * This example demonstrates building a real-world knowledge graph
 * about movies, actors, and directors.
 */

require_once __DIR__ . '/../src/autoload.php';

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;
use OpenCog\AtomSpace\Atom\AtomFactory;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;
use OpenCog\AtomSpace\Value\FloatValue;
use OpenCog\AtomSpace\Value\StringValue;
use OpenCog\AtomSpace\Query\Query;
use OpenCog\AtomSpace\Storage\JsonStorage;

echo "=== Movie Knowledge Graph Example ===\n\n";

$as = new AtomSpace('movies');
$factory = new AtomFactory($as);

// ============================================================================
// Define Schema (Types)
// ============================================================================

echo "1. Building Movie Knowledge Graph\n";
echo str_repeat("-", 50) . "\n";

// Helper function to create typed entities
function createEntity(AtomSpace $as, string $type, string $name, array $properties = []): Node
{
    $node = $as->addNode('ConceptNode', $name);
    
    // Mark the type
    $typeNode = $as->addNode('TypeNode', $type);
    $as->addLink('InheritanceLink', [$node, $typeNode]);
    
    // Add properties as values
    foreach ($properties as $key => $value) {
        if (is_array($value)) {
            $node->setValue($key, new StringValue($value));
        } elseif (is_numeric($value)) {
            $node->setValue($key, FloatValue::of((float)$value));
        } else {
            $node->setValue($key, new StringValue([$value]));
        }
    }
    
    return $node;
}

// Helper function to create relationships
function createRelation(AtomSpace $as, string $predicate, array $args, ?SimpleTruthValue $tv = null): Link
{
    $pred = $as->addNode('PredicateNode', $predicate);
    $argNodes = array_map(fn($a) => $as->getNode('ConceptNode', $a) ?? $as->addNode('ConceptNode', $a), $args);
    $list = $as->addLink('ListLink', $argNodes);
    $link = $as->addLink('EvaluationLink', [$pred, $list]);
    
    if ($tv !== null) {
        $link->setTruthValue($tv);
    }
    
    return $link;
}

// ============================================================================
// Create Movies
// ============================================================================

$inception = createEntity($as, 'Movie', 'Inception', [
    'year' => 2010,
    'genre' => ['Sci-Fi', 'Thriller'],
    'rating' => 8.8
]);

$darkKnight = createEntity($as, 'Movie', 'The Dark Knight', [
    'year' => 2008,
    'genre' => ['Action', 'Crime', 'Drama'],
    'rating' => 9.0
]);

$interstellar = createEntity($as, 'Movie', 'Interstellar', [
    'year' => 2014,
    'genre' => ['Sci-Fi', 'Drama'],
    'rating' => 8.6
]);

$fightClub = createEntity($as, 'Movie', 'Fight Club', [
    'year' => 1999,
    'genre' => ['Drama'],
    'rating' => 8.8
]);

$sevenMovie = createEntity($as, 'Movie', 'Se7en', [
    'year' => 1995,
    'genre' => ['Crime', 'Mystery', 'Thriller'],
    'rating' => 8.6
]);

echo "Created 5 movies\n";

// ============================================================================
// Create People
// ============================================================================

$nolan = createEntity($as, 'Director', 'Christopher Nolan', [
    'birthYear' => 1970,
    'nationality' => 'British'
]);

$fincher = createEntity($as, 'Director', 'David Fincher', [
    'birthYear' => 1962,
    'nationality' => 'American'
]);

$dicaprio = createEntity($as, 'Actor', 'Leonardo DiCaprio', [
    'birthYear' => 1974,
    'nationality' => 'American'
]);

$bale = createEntity($as, 'Actor', 'Christian Bale', [
    'birthYear' => 1974,
    'nationality' => 'British'
]);

$pitt = createEntity($as, 'Actor', 'Brad Pitt', [
    'birthYear' => 1963,
    'nationality' => 'American'
]);

$mcconaughey = createEntity($as, 'Actor', 'Matthew McConaughey', [
    'birthYear' => 1969,
    'nationality' => 'American'
]);

$caine = createEntity($as, 'Actor', 'Michael Caine', [
    'birthYear' => 1933,
    'nationality' => 'British'
]);

echo "Created 7 people (directors and actors)\n";

// ============================================================================
// Create Relationships
// ============================================================================

// Director relationships
createRelation($as, 'directed', ['Christopher Nolan', 'Inception']);
createRelation($as, 'directed', ['Christopher Nolan', 'The Dark Knight']);
createRelation($as, 'directed', ['Christopher Nolan', 'Interstellar']);
createRelation($as, 'directed', ['David Fincher', 'Fight Club']);
createRelation($as, 'directed', ['David Fincher', 'Se7en']);

// Actor relationships
createRelation($as, 'acted-in', ['Leonardo DiCaprio', 'Inception']);
createRelation($as, 'acted-in', ['Christian Bale', 'The Dark Knight']);
createRelation($as, 'acted-in', ['Matthew McConaughey', 'Interstellar']);
createRelation($as, 'acted-in', ['Michael Caine', 'Inception']);
createRelation($as, 'acted-in', ['Michael Caine', 'The Dark Knight']);
createRelation($as, 'acted-in', ['Michael Caine', 'Interstellar']);
createRelation($as, 'acted-in', ['Brad Pitt', 'Fight Club']);
createRelation($as, 'acted-in', ['Brad Pitt', 'Se7en']);

echo "Created director and actor relationships\n";
echo "Total atoms: {$as->size()}\n\n";

// ============================================================================
// Query the Knowledge Graph
// ============================================================================

echo "2. Querying the Knowledge Graph\n";
echo str_repeat("-", 50) . "\n";

$query = Query::on($as);

// Find all movies directed by Christopher Nolan
echo "Movies directed by Christopher Nolan:\n";
$directed = $query->findEvaluations('directed');
foreach ($directed as $eval) {
    $args = $eval['arguments'];
    if (count($args) >= 2) {
        $director = $args[0] instanceof Node ? $args[0]->getName() : '?';
        $movie = $args[1] instanceof Node ? $args[1]->getName() : '?';
        if ($director === 'Christopher Nolan') {
            $movieNode = $args[1];
            $year = $movieNode->getValue('year');
            $yearStr = $year instanceof FloatValue ? (int)$year->get(0) : '?';
            echo "  - {$movie} ({$yearStr})\n";
        }
    }
}

// Find all movies an actor appeared in
echo "\nMovies with Michael Caine:\n";
$actedIn = $query->findEvaluations('acted-in');
foreach ($actedIn as $eval) {
    $args = $eval['arguments'];
    if (count($args) >= 2) {
        $actor = $args[0] instanceof Node ? $args[0]->getName() : '?';
        $movie = $args[1] instanceof Node ? $args[1]->getName() : '?';
        if ($actor === 'Michael Caine') {
            echo "  - {$movie}\n";
        }
    }
}

// ============================================================================
// Complex Queries
// ============================================================================

echo "\n3. Complex Queries\n";
echo str_repeat("-", 50) . "\n";

// Find actors who worked with Christopher Nolan
echo "Actors who worked with Christopher Nolan:\n";

$nolanMovies = [];
foreach ($directed as $eval) {
    $args = $eval['arguments'];
    if (count($args) >= 2) {
        $director = $args[0] instanceof Node ? $args[0]->getName() : '?';
        if ($director === 'Christopher Nolan') {
            $nolanMovies[] = $args[1] instanceof Node ? $args[1]->getName() : null;
        }
    }
}

$nolanActors = [];
foreach ($actedIn as $eval) {
    $args = $eval['arguments'];
    if (count($args) >= 2) {
        $movie = $args[1] instanceof Node ? $args[1]->getName() : '?';
        if (in_array($movie, $nolanMovies)) {
            $actor = $args[0] instanceof Node ? $args[0]->getName() : '?';
            $nolanActors[$actor] = ($nolanActors[$actor] ?? 0) + 1;
        }
    }
}

foreach ($nolanActors as $actor => $count) {
    echo "  - {$actor} ({$count} film" . ($count > 1 ? 's' : '') . ")\n";
}

// Find actors who worked with both directors
echo "\nActors who worked with both Nolan and Fincher:\n";

$fincherMovies = [];
foreach ($directed as $eval) {
    $args = $eval['arguments'];
    if (count($args) >= 2) {
        $director = $args[0] instanceof Node ? $args[0]->getName() : '?';
        if ($director === 'David Fincher') {
            $fincherMovies[] = $args[1] instanceof Node ? $args[1]->getName() : null;
        }
    }
}

$fincherActors = [];
foreach ($actedIn as $eval) {
    $args = $eval['arguments'];
    if (count($args) >= 2) {
        $movie = $args[1] instanceof Node ? $args[1]->getName() : '?';
        if (in_array($movie, $fincherMovies)) {
            $actor = $args[0] instanceof Node ? $args[0]->getName() : '?';
            $fincherActors[$actor] = true;
        }
    }
}

$bothDirectors = array_intersect(array_keys($nolanActors), array_keys($fincherActors));
if (empty($bothDirectors)) {
    echo "  (none in this dataset)\n";
} else {
    foreach ($bothDirectors as $actor) {
        echo "  - {$actor}\n";
    }
}

// ============================================================================
// Recommendations
// ============================================================================

echo "\n4. Simple Recommendations\n";
echo str_repeat("-", 50) . "\n";

/**
 * Recommend movies based on shared actors.
 */
function recommendMovies(AtomSpace $as, string $likedMovie): array
{
    $query = Query::on($as);
    $actedIn = $query->findEvaluations('acted-in');
    
    // Find actors in the liked movie
    $actors = [];
    foreach ($actedIn as $eval) {
        $args = $eval['arguments'];
        if (count($args) >= 2) {
            $movie = $args[1] instanceof Node ? $args[1]->getName() : '?';
            if ($movie === $likedMovie) {
                $actor = $args[0] instanceof Node ? $args[0]->getName() : '?';
                $actors[] = $actor;
            }
        }
    }
    
    // Find other movies with these actors
    $recommendations = [];
    foreach ($actedIn as $eval) {
        $args = $eval['arguments'];
        if (count($args) >= 2) {
            $actor = $args[0] instanceof Node ? $args[0]->getName() : '?';
            $movie = $args[1] instanceof Node ? $args[1]->getName() : '?';
            if (in_array($actor, $actors) && $movie !== $likedMovie) {
                $recommendations[$movie] = ($recommendations[$movie] ?? 0) + 1;
            }
        }
    }
    
    arsort($recommendations);
    return $recommendations;
}

echo "If you liked 'Inception', you might also like:\n";
$recs = recommendMovies($as, 'Inception');
foreach ($recs as $movie => $score) {
    $movieNode = $as->getNode('ConceptNode', $movie);
    $rating = $movieNode?->getValue('rating');
    $ratingStr = $rating instanceof FloatValue ? sprintf('%.1f', $rating->get(0)) : '?';
    echo "  - {$movie} (rating: {$ratingStr}, shared actors: {$score})\n";
}

// ============================================================================
// Save the Knowledge Graph
// ============================================================================

echo "\n5. Saving Knowledge Graph\n";
echo str_repeat("-", 50) . "\n";

$storage = new JsonStorage('/tmp/movies.json');
$storage->save($as);
echo "Saved to /tmp/movies.json\n";

// Show file size
$size = filesize('/tmp/movies.json');
echo "File size: " . number_format($size) . " bytes\n";

// Cleanup
unlink('/tmp/movies.json');

echo "\n=== Knowledge Graph Example Complete ===\n";
