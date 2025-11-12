<?php

declare(strict_types=1);

namespace Gemini\Contracts\Resources;

use Gemini\Data\ChunkingConfig;
use Gemini\Data\CustomMetadata;
use Gemini\Data\FileSearchStore;
use Gemini\Data\Operation;
use Gemini\Enums\MimeType;
use Gemini\Resources\FileSearchStores\Documents;
use Gemini\Resources\FileSearchStores\Operations;
use Gemini\Resources\FileSearchStores\UploadOperations;
use Gemini\Responses\FileSearchStores\ListFileSearchStoresResponse;

interface FileSearchStoresContract
{
    /**
     * List all file search stores with pagination.
     */
    public function list(?int $pageSize = null, ?string $pageToken = null): ListFileSearchStoresResponse;

    /**
     * Create a new file search store.
     */
    public function create(?string $displayName = null): FileSearchStore;

    /**
     * Get a specific file search store.
     * Requires the resource to be scoped to a store ID.
     */
    public function get(): FileSearchStore;

    /**
     * Delete a file search store.
     * Requires the resource to be scoped to a store ID.
     */
    public function delete(bool $force = false): void;

    /**
     * Upload file directly to store (multipart upload).
     * Requires the resource to be scoped to a store ID.
     *
     * @param  array<CustomMetadata>|null  $customMetadata
     */
    public function uploadToFileSearchStore(
        string $filePath,
        ?string $displayName = null,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null,
        ?MimeType $mimeType = null
    ): Operation;

    /**
     * Import existing file from Files API.
     * Requires the resource to be scoped to a store ID.
     *
     * @param  array<CustomMetadata>|null  $customMetadata
     */
    public function importFile(
        string $fileName,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null
    ): Operation;

    /**
     * Get access to documents resource (can be further scoped to a document).
     * Requires the resource to be scoped to a store ID.
     */
    public function documents(?string $documentId = null): Documents;

    /**
     * Get access to general operations resource (can be further scoped to an operation).
     * Requires the resource to be scoped to a store ID.
     */
    public function operations(?string $operationId = null): Operations;

    /**
     * Get access to upload operations resource (can be further scoped to an operation).
     * Requires the resource to be scoped to a store ID.
     */
    public function uploadOperations(?string $operationId = null): UploadOperations;
}
