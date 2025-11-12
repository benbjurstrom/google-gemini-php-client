<?php

declare(strict_types=1);

namespace Gemini\Resources\FileSearchStores;

use Gemini\Contracts\Resources\DocumentsContract;
use Gemini\Contracts\TransporterContract;
use Gemini\Data\Document;
use Gemini\Data\MetadataFilter;
use Gemini\Requests\FileSearchStores\DeleteDocumentRequest;
use Gemini\Requests\FileSearchStores\GetDocumentRequest;
use Gemini\Requests\FileSearchStores\ListDocumentsRequest;
use Gemini\Requests\FileSearchStores\QueryDocumentRequest;
use Gemini\Responses\FileSearchStores\GetDocumentResponse;
use Gemini\Responses\FileSearchStores\ListDocumentsResponse;
use Gemini\Responses\FileSearchStores\QueryDocumentResponse;
use Gemini\Transporters\DTOs\ResponseDTO;
use InvalidArgumentException;

/**
 * Documents resource for managing documents within a FileSearchStore.
 *
 * Always scoped to a store, optionally scoped to a specific document.
 *
 * @see https://ai.google.dev/api/file-search/documents
 */
final class Documents implements DocumentsContract
{
    public function __construct(
        private readonly TransporterContract $transporter,
        private readonly string $fileSearchStoreId,
        private readonly ?string $documentId = null,
    ) {}

    // GLOBAL OPERATIONS (work with store scope only)

    /**
     * Method: fileSearchStores.documents.list
     * List documents in the store.
     */
    public function list(?int $pageSize = null, ?string $pageToken = null): ListDocumentsResponse
    {
        $parent = $this->normalizeStoreName($this->fileSearchStoreId);

        /** @var ResponseDTO<array{ documents?: list<array{ name: string, displayName?: string|null, customMetadata?: list<array{key: string, stringValue?: string, numericValue?: int|float}>, updateTime: string, createTime: string, state: string, sizeBytes: string, mimeType?: string|null }>, nextPageToken?: string|null }> $response */
        $response = $this->transporter->request(new ListDocumentsRequest(
            parent: $parent,
            pageSize: $pageSize,
            pageToken: $pageToken,
        ));

        return ListDocumentsResponse::from($response->data());
    }

    // SCOPED OPERATIONS (require $documentId to be set)

    /**
     * Method: fileSearchStores.documents.get
     * Get a specific document.
     *
     * @throws InvalidArgumentException if not scoped to a document
     */
    public function get(): Document
    {
        $name = $this->getDocumentName();

        /** @var ResponseDTO<array{ name: string, displayName?: string|null, customMetadata?: list<array{key: string, stringValue?: string, numericValue?: int|float}>, updateTime: string, createTime: string, state: string, sizeBytes: string, mimeType?: string|null }> $response */
        $response = $this->transporter->request(new GetDocumentRequest(name: $name));

        return GetDocumentResponse::from($response->data())->document;
    }

    /**
     * Method: fileSearchStores.documents.delete
     * Delete a document.
     *
     * @throws InvalidArgumentException if not scoped to a document
     */
    public function delete(bool $force = false): void
    {
        $name = $this->getDocumentName();

        $this->transporter->request(new DeleteDocumentRequest(
            name: $name,
            force: $force,
        ));
    }

    /**
     * Method: fileSearchStores.documents.query
     * Query a document with semantic search.
     *
     * @param  array<MetadataFilter>|null  $metadataFilters
     *
     * @throws InvalidArgumentException if not scoped to a document
     */
    public function query(
        string $query,
        ?int $resultsCount = null,
        ?array $metadataFilters = null
    ): QueryDocumentResponse {
        $name = $this->getDocumentName();

        /** @var ResponseDTO<array{ relevantChunks?: list<array{uri?: string, title?: string, text?: string, chunkRelevanceScore?: float}> }> $response */
        $response = $this->transporter->request(new QueryDocumentRequest(
            name: $name,
            query: $query,
            resultsCount: $resultsCount,
            metadataFilters: $metadataFilters,
        ));

        return QueryDocumentResponse::from($response->data());
    }

    // INTERNAL HELPERS

    /**
     * Normalize document ID to full resource name.
     */
    private function normalizeDocumentName(string $docId): string
    {
        $storePrefix = $this->normalizeStoreName($this->fileSearchStoreId);

        if (str_starts_with($docId, "{$storePrefix}/documents/")) {
            return $docId;
        }

        return "{$storePrefix}/documents/{$docId}";
    }

    /**
     * Normalize store ID to full resource name.
     */
    private function normalizeStoreName(string $id): string
    {
        if (str_starts_with($id, 'fileSearchStores/')) {
            return $id;
        }

        return "fileSearchStores/{$id}";
    }

    /**
     * Get the normalized document name for this resource.
     *
     * @throws InvalidArgumentException if not scoped to a document
     */
    private function getDocumentName(): string
    {
        if ($this->documentId === null) {
            throw new InvalidArgumentException(
                'This operation requires a document ID. '.
                'Use $store->documents(\'doc-id\')->methodName()'
            );
        }

        return $this->normalizeDocumentName($this->documentId);
    }
}
