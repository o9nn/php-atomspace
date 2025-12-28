<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Storage;

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Atom;
use OpenCog\AtomSpace\Atom\Node;
use OpenCog\AtomSpace\Atom\Link;
use OpenCog\AtomSpace\Atom\AtomFactory;
use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;

/**
 * JsonStorage - Store AtomSpace to JSON files.
 * 
 * Provides simple file-based persistence for AtomSpaces.
 * The format is human-readable and can be easily inspected or edited.
 * 
 * @package OpenCog\AtomSpace\Storage
 */
class JsonStorage implements StorageInterface
{
    private string $filePath;
    
    /** @var array<string, array<string, mixed>> Cached atom data */
    private array $cache = [];
    
    private bool $cacheLoaded = false;

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }

    /**
     * Get the file path.
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /**
     * Save an AtomSpace to the JSON file.
     */
    public function save(AtomSpace $atomSpace): void
    {
        $data = [
            'name' => $atomSpace->getName(),
            'version' => '1.0',
            'created' => date('c'),
            'atoms' => [],
        ];
        
        // First, save all nodes
        foreach ($atomSpace->getNodes() as $node) {
            $data['atoms'][] = $this->serializeAtom($node);
        }
        
        // Then, save all links (they reference nodes)
        foreach ($atomSpace->getLinks() as $link) {
            $data['atoms'][] = $this->serializeAtom($link);
        }
        
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('Failed to encode AtomSpace to JSON');
        }
        
        $result = file_put_contents($this->filePath, $json);
        if ($result === false) {
            throw new \RuntimeException("Failed to write to file: {$this->filePath}");
        }
        
        // Update cache
        $this->cache = [];
        foreach ($data['atoms'] as $atomData) {
            $this->cache[$atomData['hash']] = $atomData;
        }
        $this->cacheLoaded = true;
    }

    /**
     * Load an AtomSpace from the JSON file.
     */
    public function load(): AtomSpace
    {
        if (!file_exists($this->filePath)) {
            return new AtomSpace();
        }
        
        $json = file_get_contents($this->filePath);
        if ($json === false) {
            throw new \RuntimeException("Failed to read file: {$this->filePath}");
        }
        
        $data = json_decode($json, true);
        if ($data === null) {
            throw new \RuntimeException('Failed to decode JSON');
        }
        
        $atomSpace = new AtomSpace($data['name'] ?? 'default');
        
        // Build a map of hash -> atom data for resolving references
        $atomDataMap = [];
        foreach ($data['atoms'] ?? [] as $atomData) {
            $atomDataMap[$atomData['hash']] = $atomData;
        }
        
        // First pass: create all nodes
        foreach ($data['atoms'] ?? [] as $atomData) {
            if (isset($atomData['name'])) {
                $this->deserializeNode($atomSpace, $atomData);
            }
        }
        
        // Second pass: create all links
        foreach ($data['atoms'] ?? [] as $atomData) {
            if (isset($atomData['outgoing'])) {
                $this->deserializeLink($atomSpace, $atomData, $atomDataMap);
            }
        }
        
        // Update cache
        $this->cache = $atomDataMap;
        $this->cacheLoaded = true;
        
        return $atomSpace;
    }

    /**
     * Serialize an atom to array format.
     * 
     * @return array<string, mixed>
     */
    private function serializeAtom(Atom $atom): array
    {
        $data = [
            'hash' => $atom->getHash(),
            'type' => $atom->getTypeName(),
        ];
        
        if ($atom instanceof Node) {
            $data['name'] = $atom->getName();
        } elseif ($atom instanceof Link) {
            $data['outgoing'] = array_map(
                fn($a) => $a->getHash(),
                $atom->getOutgoing()
            );
        }
        
        $tv = $atom->getTruthValue();
        if ($tv->getStrength() > 0 || $tv->getConfidence() > 0) {
            $data['tv'] = [
                'strength' => $tv->getStrength(),
                'confidence' => $tv->getConfidence(),
            ];
        }
        
        $av = $atom->getAttentionValue();
        if ($av->getSTI() !== 0 || $av->getLTI() !== 0) {
            $data['av'] = [
                'sti' => $av->getSTI(),
                'lti' => $av->getLTI(),
            ];
        }
        
        // Serialize custom values
        $values = $atom->getValues();
        if (!empty($values)) {
            $data['values'] = [];
            foreach ($values as $key => $value) {
                $data['values'][$key] = $value->toArray();
            }
        }
        
        return $data;
    }

    /**
     * Deserialize a node from array format.
     * 
     * @param array<string, mixed> $data
     */
    private function deserializeNode(AtomSpace $atomSpace, array $data): Node
    {
        $node = $atomSpace->addNode($data['type'], $data['name']);
        
        if (isset($data['tv'])) {
            $node->setTruthValue(new SimpleTruthValue(
                $data['tv']['strength'],
                $data['tv']['confidence']
            ));
        }
        
        return $node;
    }

    /**
     * Deserialize a link from array format.
     * 
     * @param array<string, mixed> $data
     * @param array<string, array<string, mixed>> $atomDataMap
     */
    private function deserializeLink(AtomSpace $atomSpace, array $data, array $atomDataMap): Link
    {
        $outgoing = [];
        foreach ($data['outgoing'] as $hash) {
            $atom = $atomSpace->get($hash);
            if ($atom === null) {
                // Try to create the referenced atom
                if (isset($atomDataMap[$hash])) {
                    $refData = $atomDataMap[$hash];
                    if (isset($refData['name'])) {
                        $atom = $this->deserializeNode($atomSpace, $refData);
                    } else {
                        $atom = $this->deserializeLink($atomSpace, $refData, $atomDataMap);
                    }
                } else {
                    throw new \RuntimeException("Referenced atom not found: {$hash}");
                }
            }
            $outgoing[] = $atom;
        }
        
        $link = $atomSpace->addLink($data['type'], $outgoing);
        
        if (isset($data['tv'])) {
            $link->setTruthValue(new SimpleTruthValue(
                $data['tv']['strength'],
                $data['tv']['confidence']
            ));
        }
        
        return $link;
    }

    /**
     * Store a single atom.
     */
    public function storeAtom(Atom $atom): void
    {
        $this->loadCache();
        $this->cache[$atom->getHash()] = $this->serializeAtom($atom);
        $this->saveCache();
    }

    /**
     * Fetch a single atom by hash.
     */
    public function fetchAtom(string $hash): ?Atom
    {
        $this->loadCache();
        
        if (!isset($this->cache[$hash])) {
            return null;
        }
        
        $atomSpace = new AtomSpace();
        $data = $this->cache[$hash];
        
        if (isset($data['name'])) {
            return $this->deserializeNode($atomSpace, $data);
        } else {
            return $this->deserializeLink($atomSpace, $data, $this->cache);
        }
    }

    /**
     * Remove an atom from storage.
     */
    public function removeAtom(string $hash): bool
    {
        $this->loadCache();
        
        if (!isset($this->cache[$hash])) {
            return false;
        }
        
        unset($this->cache[$hash]);
        $this->saveCache();
        return true;
    }

    /**
     * Check if an atom exists in storage.
     */
    public function hasAtom(string $hash): bool
    {
        $this->loadCache();
        return isset($this->cache[$hash]);
    }

    /**
     * Clear all stored atoms.
     */
    public function clear(): void
    {
        $this->cache = [];
        $this->cacheLoaded = true;
        
        if (file_exists($this->filePath)) {
            unlink($this->filePath);
        }
    }

    /**
     * Get the number of stored atoms.
     */
    public function count(): int
    {
        $this->loadCache();
        return count($this->cache);
    }

    /**
     * Load the cache from file if not already loaded.
     */
    private function loadCache(): void
    {
        if ($this->cacheLoaded) {
            return;
        }
        
        if (!file_exists($this->filePath)) {
            $this->cache = [];
            $this->cacheLoaded = true;
            return;
        }
        
        $json = file_get_contents($this->filePath);
        if ($json === false) {
            throw new \RuntimeException("Failed to read file: {$this->filePath}");
        }
        
        $data = json_decode($json, true);
        if ($data === null) {
            throw new \RuntimeException('Failed to decode JSON');
        }
        
        $this->cache = [];
        foreach ($data['atoms'] ?? [] as $atomData) {
            $this->cache[$atomData['hash']] = $atomData;
        }
        
        $this->cacheLoaded = true;
    }

    /**
     * Save the cache to file.
     */
    private function saveCache(): void
    {
        $data = [
            'name' => 'default',
            'version' => '1.0',
            'updated' => date('c'),
            'atoms' => array_values($this->cache),
        ];
        
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('Failed to encode cache to JSON');
        }
        
        file_put_contents($this->filePath, $json);
    }
}
