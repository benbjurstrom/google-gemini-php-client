<?php

declare(strict_types=1);

namespace Gemini\Contracts\Resources;

use Gemini\Data\Document;
use Gemini\Data\MetadataFilter;
use Gemini\Responses\FileSearchStores\ListDocumentsResponse;
use Gemini\Responses\FileSearchStores\QueryDocumentResponse;

interface DocumentsContract
{
    /**
     * List documents in the store.
     */
    public function list(?int $pageSize = null, ?string $pageToken = null): ListDocumentsResponse;

    /**
     * Get a specific document.
     * Requires the resource to be scoped to a document.
     */
    public function get(): Document;

    /**
     * Delete a document.
     * Requires the resource to be scoped to a document.
     */
    public function delete(bool $force = false): void;

    /**
     * Query a document with semantic search.
     * Requires the resource to be scoped to a document.
     *
     * @param  array<MetadataFilter>|null  $metadataFilters
     */
    public function query(
        string $query,
        ?int $resultsCount = null,
        ?array $metadataFilters = null
    ): QueryDocumentResponse;
}
