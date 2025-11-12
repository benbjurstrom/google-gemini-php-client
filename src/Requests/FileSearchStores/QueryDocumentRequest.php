<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Data\MetadataFilter;
use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * @see https://ai.google.dev/api/file-search/documents#method:-filesearchstores.documents.query
 */
final class QueryDocumentRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  string  $name  The Document resource name (e.g., "fileSearchStores/store-123/documents/doc-456")
     * @param  string  $query  Query string for semantic search
     * @param  int|null  $resultsCount  Optional maximum number of Chunks to return. Max 100.
     * @param  array<MetadataFilter>|null  $metadataFilters  Optional structured metadata filters for chunks
     */
    public function __construct(
        public readonly string $name,
        public readonly string $query,
        public readonly ?int $resultsCount = null,
        public readonly ?array $metadataFilters = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return "{$this->name}:query";
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return array_filter([
            'query' => $this->query,
            'resultsCount' => $this->resultsCount,
            'metadataFilters' => $this->metadataFilters !== null
                ? array_map(fn (MetadataFilter $f) => $f->toArray(), $this->metadataFilters)
                : null,
        ], static fn ($v) => $v !== null);
    }
}
