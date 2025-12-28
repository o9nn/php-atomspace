<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\TruthValue;

use OpenCog\AtomSpace\Value\Value;

/**
 * IndefiniteTruthValue - Truth value with uncertainty bounds.
 * 
 * Holds four floating-point values representing a probability interval:
 * - Lower bound (L): minimum probability estimate
 * - Upper bound (U): maximum probability estimate
 * - Confidence level: certainty of the interval
 * - Diff: U - L (the width of the interval)
 * 
 * The strength is computed as the mean: (L + U) / 2
 * 
 * @package OpenCog\AtomSpace\TruthValue
 */
class IndefiniteTruthValue extends TruthValue
{
    private float $lowerBound;
    private float $upperBound;
    private float $confidenceLevel;

    public function __construct(
        float $lowerBound = 0.0,
        float $upperBound = 1.0,
        float $confidenceLevel = 0.0
    ) {
        $this->lowerBound = max(0.0, min(1.0, $lowerBound));
        $this->upperBound = max($this->lowerBound, min(1.0, $upperBound));
        $this->confidenceLevel = max(0.0, min(1.0, $confidenceLevel));
        
        parent::__construct([
            $this->lowerBound,
            $this->upperBound,
            $this->confidenceLevel,
            $this->getDiff()
        ]);
        $this->type = 'IndefiniteTruthValue';
    }

    /**
     * Create from bounds and confidence.
     */
    public static function create(float $lower, float $upper, float $confidence): self
    {
        return new self($lower, $upper, $confidence);
    }

    /**
     * Create from mean and width.
     */
    public static function fromMeanAndWidth(float $mean, float $width, float $confidence): self
    {
        $halfWidth = $width / 2;
        $lower = max(0.0, $mean - $halfWidth);
        $upper = min(1.0, $mean + $halfWidth);
        return new self($lower, $upper, $confidence);
    }

    public function getStrength(): float
    {
        return ($this->lowerBound + $this->upperBound) / 2;
    }

    public function getConfidence(): float
    {
        return $this->confidenceLevel;
    }

    /**
     * Get the lower bound of the probability interval.
     */
    public function getLowerBound(): float
    {
        return $this->lowerBound;
    }

    /**
     * Get the upper bound of the probability interval.
     */
    public function getUpperBound(): float
    {
        return $this->upperBound;
    }

    /**
     * Get the width of the interval (U - L).
     */
    public function getDiff(): float
    {
        return $this->upperBound - $this->lowerBound;
    }

    /**
     * Get the uncertainty (half-width of interval).
     */
    public function getUncertainty(): float
    {
        return $this->getDiff() / 2;
    }

    /**
     * Check if a probability value is within the interval.
     */
    public function contains(float $probability): bool
    {
        return $probability >= $this->lowerBound && $probability <= $this->upperBound;
    }

    /**
     * Check if this interval overlaps with another.
     */
    public function overlaps(IndefiniteTruthValue $other): bool
    {
        return $this->lowerBound <= $other->upperBound 
            && $this->upperBound >= $other->lowerBound;
    }

    /**
     * Compute the intersection with another interval.
     */
    public function intersect(IndefiniteTruthValue $other): ?self
    {
        if (!$this->overlaps($other)) {
            return null;
        }
        
        return new self(
            max($this->lowerBound, $other->lowerBound),
            min($this->upperBound, $other->upperBound),
            min($this->confidenceLevel, $other->confidenceLevel)
        );
    }

    /**
     * Compute the union with another interval.
     */
    public function union(IndefiniteTruthValue $other): self
    {
        return new self(
            min($this->lowerBound, $other->lowerBound),
            max($this->upperBound, $other->upperBound),
            min($this->confidenceLevel, $other->confidenceLevel)
        );
    }

    public function equals(Value $other): bool
    {
        if (!$other instanceof IndefiniteTruthValue) {
            return false;
        }
        return abs($this->lowerBound - $other->lowerBound) < 1e-10
            && abs($this->upperBound - $other->upperBound) < 1e-10
            && abs($this->confidenceLevel - $other->confidenceLevel) < 1e-10;
    }

    public function __toString(): string
    {
        return sprintf(
            '(itv %.6f %.6f %.6f)',
            $this->lowerBound,
            $this->upperBound,
            $this->confidenceLevel
        );
    }

    public function toArray(): array
    {
        return [
            'type' => 'IndefiniteTruthValue',
            'lower' => $this->lowerBound,
            'upper' => $this->upperBound,
            'confidence' => $this->confidenceLevel,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            $data['lower'] ?? 0.0,
            $data['upper'] ?? 1.0,
            $data['confidence'] ?? 0.0
        );
    }
}
