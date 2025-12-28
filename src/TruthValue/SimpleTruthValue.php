<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\TruthValue;

use OpenCog\AtomSpace\Value\Value;

/**
 * SimpleTruthValue - The most common truth value type.
 * 
 * Holds two floating-point values:
 * - Strength: probability estimate (0 to 1)
 * - Confidence: certainty of the strength (0 to 1)
 * 
 * @package OpenCog\AtomSpace\TruthValue
 */
class SimpleTruthValue extends TruthValue
{
    private float $strength;
    private float $confidence;

    public function __construct(float $strength = 0.0, float $confidence = 0.0)
    {
        parent::__construct([$strength, $confidence]);
        $this->type = 'SimpleTruthValue';
        $this->strength = max(0.0, min(1.0, $strength));
        $this->confidence = max(0.0, min(1.0, $confidence));
    }

    /**
     * Create from strength and confidence.
     */
    public static function create(float $strength, float $confidence): self
    {
        return new self($strength, $confidence);
    }

    /**
     * Create from strength and count (observations).
     */
    public static function fromCount(float $strength, float $count, float $k = self::DEFAULT_K): self
    {
        return new self($strength, self::countToConfidence($count, $k));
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
     * Get the estimated count of observations.
     */
    public function getCount(float $k = self::DEFAULT_K): float
    {
        return self::confidenceToCount($this->confidence, $k);
    }

    /**
     * Create a new SimpleTruthValue with updated strength.
     */
    public function withStrength(float $strength): self
    {
        return new self($strength, $this->confidence);
    }

    /**
     * Create a new SimpleTruthValue with updated confidence.
     */
    public function withConfidence(float $confidence): self
    {
        return new self($this->strength, $confidence);
    }

    /**
     * Negate this truth value.
     */
    public function negate(): self
    {
        return new self(1.0 - $this->strength, $this->confidence);
    }

    /**
     * AND operation with another truth value (fuzzy logic).
     */
    public function and(TruthValue $other): self
    {
        return new self(
            min($this->strength, $other->getStrength()),
            min($this->confidence, $other->getConfidence())
        );
    }

    /**
     * OR operation with another truth value (fuzzy logic).
     */
    public function or(TruthValue $other): self
    {
        return new self(
            max($this->strength, $other->getStrength()),
            min($this->confidence, $other->getConfidence())
        );
    }

    public function equals(Value $other): bool
    {
        if (!$other instanceof SimpleTruthValue) {
            return false;
        }
        return abs($this->strength - $other->strength) < 1e-10
            && abs($this->confidence - $other->confidence) < 1e-10;
    }

    public function __toString(): string
    {
        return sprintf('(stv %.6f %.6f)', $this->strength, $this->confidence);
    }

    public function toArray(): array
    {
        return [
            'type' => 'SimpleTruthValue',
            'strength' => $this->strength,
            'confidence' => $this->confidence,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            $data['strength'] ?? 0.0,
            $data['confidence'] ?? 0.0
        );
    }
}
