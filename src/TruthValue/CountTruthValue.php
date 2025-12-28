<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\TruthValue;

use OpenCog\AtomSpace\Value\Value;

/**
 * CountTruthValue - Truth value with explicit count.
 * 
 * Holds three floating-point values:
 * - Strength: probability estimate (0 to 1)
 * - Confidence: certainty of the strength (0 to 1)
 * - Count: raw count of observations
 * 
 * The count is useful for incremental learning and evidence accumulation.
 * 
 * @package OpenCog\AtomSpace\TruthValue
 */
class CountTruthValue extends TruthValue
{
    private float $strength;
    private float $confidence;
    private float $count;

    public function __construct(float $strength = 0.0, float $confidence = 0.0, float $count = 0.0)
    {
        parent::__construct([$strength, $confidence, $count]);
        $this->type = 'CountTruthValue';
        $this->strength = max(0.0, min(1.0, $strength));
        $this->confidence = max(0.0, min(1.0, $confidence));
        $this->count = max(0.0, $count);
    }

    /**
     * Create from strength and count, computing confidence automatically.
     */
    public static function fromStrengthAndCount(float $strength, float $count, float $k = self::DEFAULT_K): self
    {
        $confidence = self::countToConfidence($count, $k);
        return new self($strength, $confidence, $count);
    }

    /**
     * Create from positive and total counts (for binary events).
     */
    public static function fromCounts(float $positiveCount, float $totalCount, float $k = self::DEFAULT_K): self
    {
        if ($totalCount <= 0) {
            return new self(0.0, 0.0, 0.0);
        }
        $strength = $positiveCount / $totalCount;
        $confidence = self::countToConfidence($totalCount, $k);
        return new self($strength, $confidence, $totalCount);
    }

    public function getStrength(): float
    {
        return $this->strength;
    }

    public function getConfidence(): float
    {
        return $this->confidence;
    }

    /**
     * Get the raw count of observations.
     */
    public function getCount(): float
    {
        return $this->count;
    }

    /**
     * Get the positive count (strength * count).
     */
    public function getPositiveCount(): float
    {
        return $this->strength * $this->count;
    }

    /**
     * Increment the count with a new observation.
     * 
     * @param bool $positive Whether this observation is positive (true) or negative (false)
     */
    public function increment(bool $positive = true, float $k = self::DEFAULT_K): self
    {
        $newCount = $this->count + 1;
        $positiveCount = $this->getPositiveCount() + ($positive ? 1 : 0);
        $newStrength = $positiveCount / $newCount;
        $newConfidence = self::countToConfidence($newCount, $k);
        
        return new self($newStrength, $newConfidence, $newCount);
    }

    /**
     * Merge with another CountTruthValue by combining counts.
     */
    public function mergeCount(CountTruthValue $other, float $k = self::DEFAULT_K): self
    {
        $newCount = $this->count + $other->count;
        if ($newCount <= 0) {
            return new self(0.0, 0.0, 0.0);
        }
        
        $positiveCount = $this->getPositiveCount() + $other->getPositiveCount();
        $newStrength = $positiveCount / $newCount;
        $newConfidence = self::countToConfidence($newCount, $k);
        
        return new self($newStrength, $newConfidence, $newCount);
    }

    public function equals(Value $other): bool
    {
        if (!$other instanceof CountTruthValue) {
            return false;
        }
        return abs($this->strength - $other->strength) < 1e-10
            && abs($this->confidence - $other->confidence) < 1e-10
            && abs($this->count - $other->count) < 1e-10;
    }

    public function __toString(): string
    {
        return sprintf('(ctv %.6f %.6f %.0f)', $this->strength, $this->confidence, $this->count);
    }

    public function toArray(): array
    {
        return [
            'type' => 'CountTruthValue',
            'strength' => $this->strength,
            'confidence' => $this->confidence,
            'count' => $this->count,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            $data['strength'] ?? 0.0,
            $data['confidence'] ?? 0.0,
            $data['count'] ?? 0.0
        );
    }
}
