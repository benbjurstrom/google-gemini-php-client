<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;
use InvalidArgumentException;

/**
 * Custom metadata stored as key-value pairs for filtering and context.
 *
 * Exactly one of stringValue or numericValue must be set.
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores#CustomMetadata
 */
final class CustomMetadata implements Arrayable
{
    /**
     * @param  string  $key  The metadata key
     * @param  string|null  $stringValue  String value (mutually exclusive with numericValue)
     * @param  int|float|null  $numericValue  Numeric value (mutually exclusive with stringValue)
     *
     * @throws InvalidArgumentException If both or neither value is set
     */
    public function __construct(
        public readonly string $key,
        public readonly ?string $stringValue = null,
        public readonly int|float|null $numericValue = null,
    ) {
        // Validate that exactly one value type is set
        if ($this->stringValue === null && $this->numericValue === null) {
            throw new InvalidArgumentException(
                'CustomMetadata must have exactly one value set. Provide either stringValue or numericValue.'
            );
        }

        if ($this->stringValue !== null && $this->numericValue !== null) {
            throw new InvalidArgumentException(
                'CustomMetadata cannot have both stringValue and numericValue set. Choose one.'
            );
        }
    }

    /**
     * @param  array{key: string, stringValue?: string, numericValue?: int|float}  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            key: $attributes['key'],
            stringValue: $attributes['stringValue'] ?? null,
            numericValue: $attributes['numericValue'] ?? null,
        );
    }

    /**
     * @return array{key: string, stringValue?: string, numericValue?: int|float}
     */
    public function toArray(): array
    {
        $data = ['key' => $this->key];

        if ($this->stringValue !== null) {
            $data['stringValue'] = $this->stringValue;
        }

        if ($this->numericValue !== null) {
            $data['numericValue'] = $this->numericValue;
        }

        return $data;
    }
}
