<?php

declare(strict_types=1);

namespace OpenCog\AtomSpace\Value;

use OpenCog\AtomSpace\TruthValue\SimpleTruthValue;
use OpenCog\AtomSpace\TruthValue\CountTruthValue;
use OpenCog\AtomSpace\TruthValue\IndefiniteTruthValue;

/**
 * ValueFactory - Factory for creating Value instances from serialized data.
 * 
 * @package OpenCog\AtomSpace\Value
 */
class ValueFactory
{
    /**
     * Create a Value from array representation.
     * 
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): Value
    {
        $type = $data['type'] ?? 'Value';
        
        return match ($type) {
            'FloatValue' => FloatValue::fromArray($data),
            'StringValue' => StringValue::fromArray($data),
            'LinkValue' => LinkValue::fromArray($data),
            'SimpleTruthValue' => SimpleTruthValue::fromArray($data),
            'CountTruthValue' => CountTruthValue::fromArray($data),
            'IndefiniteTruthValue' => IndefiniteTruthValue::fromArray($data),
            default => throw new \InvalidArgumentException("Unknown value type: {$type}"),
        };
    }
}
