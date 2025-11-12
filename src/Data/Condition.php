<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * A filter condition for metadata queries.
 *
 * Used in structured document.query requests for filtering chunks by metadata.
 *
 * @see https://ai.google.dev/api/file-search/documents#Condition
 */
final class Condition implements Arrayable
{
    /**
     * @param  string  $operation  The comparison operation (EQUAL, GREATER, GREATER_EQUAL, LESS, LESS_EQUAL)
     * @param  string|null  $stringValue  String value for the condition (mutually exclusive with intValue)
     * @param  int|null  $intValue  Integer value for the condition (mutually exclusive with stringValue)
     */
    public function __construct(
        public readonly string $operation,
        public readonly ?string $stringValue = null,
        public readonly ?int $intValue = null,
    ) {}

    /**
     * @param  array{operation: string, stringValue?: string, intValue?: int}  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            operation: $attributes['operation'],
            stringValue: $attributes['stringValue'] ?? null,
            intValue: $attributes['intValue'] ?? null,
        );
    }

    /**
     * @return array{operation: string, stringValue?: string, intValue?: int}
     */
    public function toArray(): array
    {
        $data = ['operation' => $this->operation];

        if ($this->stringValue !== null) {
            $data['stringValue'] = $this->stringValue;
        }

        if ($this->intValue !== null) {
            $data['intValue'] = $this->intValue;
        }

        return $data;
    }
}
