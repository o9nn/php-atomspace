<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Value;

/**
 * AttentionValue - Represents attention/importance of an Atom.
 * 
 * Contains two importance values for different time scales:
 * - STI (Short-Term Importance): immediate relevance
 * - LTI (Long-Term Importance): persistent relevance
 * 
 * These values are used by attention allocation mechanisms to determine
 * which atoms should be in the "attentional focus" and which can be
 * forgotten or moved to long-term storage.
 * 
 * @package OpenCog\AtomSpace\Value
 */
class AttentionValue extends FloatValue
{
    /**
     * Default attention value thresholds.
     */
    public const DEFAULT_STI = 0;
    public const DEFAULT_LTI = 0;
    public const ATTENTIONAL_FOCUS_BOUNDARY = 100;

    private int $sti;
    private int $lti;

    public function __construct(int $sti = self::DEFAULT_STI, int $lti = self::DEFAULT_LTI)
    {
        parent::__construct([(float)$sti, (float)$lti]);
        $this->type = 'AttentionValue';
        $this->sti = $sti;
        $this->lti = $lti;
    }

    /**
     * Create an AttentionValue.
     */
    public static function create(int $sti, int $lti): self
    {
        return new self($sti, $lti);
    }

    /**
     * Create a default (zero) attention value.
     */
    public static function default(): self
    {
        return new self();
    }

    /**
     * Get Short-Term Importance.
     */
    public function getSTI(): int
    {
        return $this->sti;
    }

    /**
     * Get Long-Term Importance.
     */
    public function getLTI(): int
    {
        return $this->lti;
    }

    /**
     * Check if this atom is in the attentional focus.
     */
    public function isInAttentionalFocus(int $boundary = self::ATTENTIONAL_FOCUS_BOUNDARY): bool
    {
        return $this->sti >= $boundary;
    }

    /**
     * Create a new AttentionValue with updated STI.
     */
    public function withSTI(int $sti): self
    {
        return new self($sti, $this->lti);
    }

    /**
     * Create a new AttentionValue with updated LTI.
     */
    public function withLTI(int $lti): self
    {
        return new self($this->sti, $lti);
    }

    /**
     * Increment STI by a delta.
     */
    public function incrementSTI(int $delta): self
    {
        return new self($this->sti + $delta, $this->lti);
    }

    /**
     * Increment LTI by a delta.
     */
    public function incrementLTI(int $delta): self
    {
        return new self($this->sti, $this->lti + $delta);
    }

    /**
     * Decay STI (reduce by a factor).
     */
    public function decaySTI(float $factor = 0.9): self
    {
        return new self((int)($this->sti * $factor), $this->lti);
    }

    /**
     * Merge with another attention value (take maximum).
     */
    public function merge(AttentionValue $other): self
    {
        return new self(
            max($this->sti, $other->sti),
            max($this->lti, $other->lti)
        );
    }

    public function equals(Value $other): bool
    {
        if (!$other instanceof AttentionValue) {
            return false;
        }
        return $this->sti === $other->sti && $this->lti === $other->lti;
    }

    public function __toString(): string
    {
        return sprintf('(av %d %d)', $this->sti, $this->lti);
    }

    public function toArray(): array
    {
        return [
            'type' => 'AttentionValue',
            'sti' => $this->sti,
            'lti' => $this->lti,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            $data['sti'] ?? self::DEFAULT_STI,
            $data['lti'] ?? self::DEFAULT_LTI
        );
    }
}
