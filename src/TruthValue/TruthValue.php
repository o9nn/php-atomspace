<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\TruthValue;

use OpenCog\AtomSpace\Value\FloatValue;

/**
 * TruthValue - Base class for truth values in AtomSpace.
 * 
 * Truth values represent the degree of truth or probability associated with
 * an Atom. The basic components are:
 * - Strength: probability estimate (0 to 1), where 0 = false, 1 = true
 * - Confidence: certainty of the strength (0 to 1), where 0 = uncertain, 1 = certain
 * 
 * The confidence is related to the count of observations by:
 *   confidence = count / (count + K)
 * where K is a constant (default 800 in OpenCog).
 * 
 * @package OpenCog\AtomSpace\TruthValue
 */
abstract class TruthValue extends FloatValue
{
    /**
     * Default K constant for confidence calculation.
     * Higher K means more observations needed for high confidence.
     */
    public const DEFAULT_K = 800.0;

    /**
     * Get the strength (probability estimate).
     */
    abstract public function getStrength(): float;

    /**
     * Get the confidence (certainty of strength).
     */
    abstract public function getConfidence(): float;

    /**
     * Get the mean (alias for strength in most cases).
     */
    public function getMean(): float
    {
        return $this->getStrength();
    }

    /**
     * Check if this is a "true" truth value (strength > 0.5).
     */
    public function isTrue(): bool
    {
        return $this->getStrength() > 0.5;
    }

    /**
     * Check if this is a "false" truth value (strength <= 0.5).
     */
    public function isFalse(): bool
    {
        return $this->getStrength() <= 0.5;
    }

    /**
     * Check if this truth value is confident (confidence > 0.5).
     */
    public function isConfident(): bool
    {
        return $this->getConfidence() > 0.5;
    }

    /**
     * Convert count to confidence using the standard formula.
     */
    public static function countToConfidence(float $count, float $k = self::DEFAULT_K): float
    {
        if ($count < 0) {
            return 0.0;
        }
        return $count / ($count + $k);
    }

    /**
     * Convert confidence to count using the inverse formula.
     */
    public static function confidenceToCount(float $confidence, float $k = self::DEFAULT_K): float
    {
        if ($confidence <= 0) {
            return 0.0;
        }
        if ($confidence >= 1) {
            return PHP_FLOAT_MAX;
        }
        return $k * $confidence / (1 - $confidence);
    }

    /**
     * Merge two truth values using revision formula.
     * This is a simple weighted average based on confidence.
     */
    public function merge(TruthValue $other): SimpleTruthValue
    {
        $c1 = $this->getConfidence();
        $c2 = $other->getConfidence();
        
        if ($c1 + $c2 == 0) {
            return new SimpleTruthValue(
                ($this->getStrength() + $other->getStrength()) / 2,
                0.0
            );
        }
        
        $newStrength = ($this->getStrength() * $c1 + $other->getStrength() * $c2) / ($c1 + $c2);
        $newConfidence = max($c1, $c2); // Simple approximation
        
        return new SimpleTruthValue($newStrength, $newConfidence);
    }

    /**
     * Create a default truth value (unknown).
     */
    public static function default(): SimpleTruthValue
    {
        return new SimpleTruthValue(0.0, 0.0);
    }

    /**
     * Create a true truth value.
     */
    public static function true(float $confidence = 1.0): SimpleTruthValue
    {
        return new SimpleTruthValue(1.0, $confidence);
    }

    /**
     * Create a false truth value.
     */
    public static function false(float $confidence = 1.0): SimpleTruthValue
    {
        return new SimpleTruthValue(0.0, $confidence);
    }
}
