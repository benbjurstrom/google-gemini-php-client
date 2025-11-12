<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * Metadata filter for document queries.
 *
 * Used in structured document.query requests (different from string filter in Tool).
 * Filters target chunk-level metadata using `chunk.custom_metadata.*` prefix.
 *
 * Example: key = "chunk.custom_metadata.year" to filter on year metadata
 *
 * @see https://ai.google.dev/api/file-search/documents#MetadataFilter
 */
final class MetadataFilter implements Arrayable
{
    /**
     * @param  string  $key  The metadata key to filter on (e.g., "chunk.custom_metadata.year")
     * @param  Condition[]  $conditions  Array of conditions to apply
     */
    public function __construct(
        public readonly string $key,
        public readonly array $conditions,
    ) {}

    /**
     * @param  array{key: string, conditions: list<array{operation: string, stringValue?: string, intValue?: int}>}  $attributes
     */
    public static function from(array $attributes): self
    {
        $conditions = [];
        foreach ($attributes['conditions'] as $condition) {
            $conditions[] = Condition::from($condition);
        }

        return new self(
            key: $attributes['key'],
            conditions: $conditions,
        );
    }

    /**
     * @return array{key: string, conditions: list<array{operation: string, stringValue?: string, intValue?: int}>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'conditions' => array_map(fn (Condition $condition) => $condition->toArray(), $this->conditions),
        ];
    }
}
