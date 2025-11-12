<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * File Search tool for Retrieval Augmented Generation (RAG).
 *
 * Enables semantic search over FileSearchStores to ground model responses.
 *
 * @see https://ai.google.dev/api/caching#FileSearch
 */
final class FileSearch implements Arrayable
{
    /**
     * @param  array<string>  $fileSearchStoreNames  Array of FileSearchStore resource names to search (e.g., ["fileSearchStores/my-store-123"])
     * @param  string|null  $metadataFilter  Optional string expression to filter documents by metadata (follows google.aip.dev/160 syntax)
     */
    public function __construct(
        public readonly array $fileSearchStoreNames,
        public readonly ?string $metadataFilter = null,
    ) {}

    /**
     * @param  array{fileSearchStoreNames: list<string>, metadataFilter?: string}  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            fileSearchStoreNames: $attributes['fileSearchStoreNames'],
            metadataFilter: $attributes['metadataFilter'] ?? null,
        );
    }

    /**
     * @return array{fileSearchStoreNames: list<string>, metadataFilter?: string}
     */
    public function toArray(): array
    {
        $data = [
            'fileSearchStoreNames' => $this->fileSearchStoreNames,
        ];

        if ($this->metadataFilter !== null) {
            $data['metadataFilter'] = $this->metadataFilter;
        }

        return $data;
    }
}
