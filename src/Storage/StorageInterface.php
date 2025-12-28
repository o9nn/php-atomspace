<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Storage;

use OpenCog\AtomSpace\AtomSpace;
use OpenCog\AtomSpace\Atom\Atom;

/**
 * StorageInterface - Interface for AtomSpace persistence.
 * 
 * Implementations can store AtomSpace contents to various backends
 * such as files, databases, or remote services.
 * 
 * @package OpenCog\AtomSpace\Storage
 */
interface StorageInterface
{
    /**
     * Save an AtomSpace to storage.
     */
    public function save(AtomSpace $atomSpace): void;

    /**
     * Load an AtomSpace from storage.
     */
    public function load(): AtomSpace;

    /**
     * Store a single atom.
     */
    public function storeAtom(Atom $atom): void;

    /**
     * Retrieve a single atom by hash.
     */
    public function fetchAtom(string $hash): ?Atom;

    /**
     * Remove an atom from storage.
     */
    public function removeAtom(string $hash): bool;

    /**
     * Check if an atom exists in storage.
     */
    public function hasAtom(string $hash): bool;

    /**
     * Clear all stored atoms.
     */
    public function clear(): void;

    /**
     * Get the number of stored atoms.
     */
    public function count(): int;
}
