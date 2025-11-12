<?php

declare(strict_types=1);

namespace Gemini\Resources\FileSearchStores;

use Gemini\Contracts\Resources\FileSearchStoresContract;
use Gemini\Contracts\TransporterContract;
use Gemini\Data\ChunkingConfig;
use Gemini\Data\CustomMetadata;
use Gemini\Data\FileSearchStore;
use Gemini\Data\Operation;
use Gemini\Enums\MimeType;
use Gemini\Requests\FileSearchStores\CreateFileSearchStoreRequest;
use Gemini\Requests\FileSearchStores\DeleteFileSearchStoreRequest;
use Gemini\Requests\FileSearchStores\GetFileSearchStoreRequest;
use Gemini\Requests\FileSearchStores\ImportFileRequest;
use Gemini\Requests\FileSearchStores\ListFileSearchStoresRequest;
use Gemini\Requests\FileSearchStores\UploadToFileSearchStoreRequest;
use Gemini\Responses\FileSearchStores\CreateFileSearchStoreResponse;
use Gemini\Responses\FileSearchStores\GetFileSearchStoreResponse;
use Gemini\Responses\FileSearchStores\ImportFileResponse;
use Gemini\Responses\FileSearchStores\ListFileSearchStoresResponse;
use Gemini\Responses\FileSearchStores\UploadToFileSearchStoreResponse;
use Gemini\Transporters\DTOs\ResponseDTO;
use InvalidArgumentException;

/**
 * File Search Stores resource for Retrieval Augmented Generation (RAG).
 *
 * Stateful resource that can be optionally scoped to a specific store ID.
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores
 */
final class FileSearchStores implements FileSearchStoresContract
{
    public function __construct(
        private readonly TransporterContract $transporter,
        private readonly ?string $fileSearchStoreId = null,
    ) {}

    // GLOBAL OPERATIONS (don't require scoped ID)

    /**
     * Method: fileSearchStores.list
     * List all file search stores with pagination.
     */
    public function list(?int $pageSize = null, ?string $pageToken = null): ListFileSearchStoresResponse
    {
        /** @var ResponseDTO<array{ fileSearchStores?: list<array{ name: string, displayName?: string|null, createTime: string, updateTime: string, activeDocumentsCount: string, pendingDocumentsCount: string, failedDocumentsCount: string, sizeBytes: string }>, nextPageToken?: string|null }> $response */
        $response = $this->transporter->request(new ListFileSearchStoresRequest(
            pageSize: $pageSize,
            pageToken: $pageToken,
        ));

        return ListFileSearchStoresResponse::from($response->data());
    }

    /**
     * Method: fileSearchStores.create
     * Create a new file search store.
     */
    public function create(?string $displayName = null): FileSearchStore
    {
        /** @var ResponseDTO<array{ name: string, displayName?: string|null, createTime: string, updateTime: string, activeDocumentsCount: string, pendingDocumentsCount: string, failedDocumentsCount: string, sizeBytes: string }> $response */
        $response = $this->transporter->request(new CreateFileSearchStoreRequest(
            displayName: $displayName,
        ));

        return CreateFileSearchStoreResponse::from($response->data())->fileSearchStore;
    }

    // SCOPED OPERATIONS (require $fileSearchStoreId to be set)

    /**
     * Method: fileSearchStores.get
     * Get a specific file search store.
     *
     * @throws InvalidArgumentException if not scoped to a store
     */
    public function get(): FileSearchStore
    {
        $name = $this->getStoreName();

        /** @var ResponseDTO<array{ name: string, displayName?: string|null, createTime: string, updateTime: string, activeDocumentsCount: string, pendingDocumentsCount: string, failedDocumentsCount: string, sizeBytes: string }> $response */
        $response = $this->transporter->request(new GetFileSearchStoreRequest(name: $name));

        return GetFileSearchStoreResponse::from($response->data())->fileSearchStore;
    }

    /**
     * Method: fileSearchStores.delete
     * Delete a file search store.
     *
     * @throws InvalidArgumentException if not scoped to a store
     */
    public function delete(bool $force = false): void
    {
        $name = $this->getStoreName();

        $this->transporter->request(new DeleteFileSearchStoreRequest(
            name: $name,
            force: $force,
        ));
    }

    /**
     * Method: media.uploadToFileSearchStore
     * Upload file directly to store (multipart upload).
     *
     * @param  array<CustomMetadata>|null  $customMetadata
     *
     * @throws InvalidArgumentException if not scoped to a store
     */
    public function uploadToFileSearchStore(
        string $filePath,
        ?string $displayName = null,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null,
        ?MimeType $mimeType = null
    ): Operation {
        $name = $this->getStoreName();

        /** @var ResponseDTO<array{ name: string, metadata?: array<string, mixed>, done: bool, error?: array{code: int, message: string, details?: list<mixed>}, response?: array<string, mixed> }> $response */
        $response = $this->transporter->request(new UploadToFileSearchStoreRequest(
            fileSearchStoreName: $name,
            filePath: $filePath,
            displayName: $displayName,
            customMetadata: $customMetadata,
            chunkingConfig: $chunkingConfig,
            mimeType: $mimeType,
        ));

        return UploadToFileSearchStoreResponse::from($response->data())->operation;
    }

    /**
     * Method: fileSearchStores.importFile
     * Import existing file from Files API.
     *
     * @param  array<CustomMetadata>|null  $customMetadata
     *
     * @throws InvalidArgumentException if not scoped to a store
     */
    public function importFile(
        string $fileName,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null
    ): Operation {
        $name = $this->getStoreName();

        /** @var ResponseDTO<array{ name: string, metadata?: array<string, mixed>, done: bool, error?: array{code: int, message: string, details?: list<mixed>}, response?: array<string, mixed> }> $response */
        $response = $this->transporter->request(new ImportFileRequest(
            fileSearchStoreName: $name,
            fileName: $fileName,
            customMetadata: $customMetadata,
            chunkingConfig: $chunkingConfig,
        ));

        return ImportFileResponse::from($response->data())->operation;
    }

    /**
     * Get access to documents resource (can be further scoped to a document).
     *
     * @throws InvalidArgumentException if not scoped to a store
     */
    public function documents(?string $documentId = null): Documents
    {
        $storeId = $this->fileSearchStoreId;

        if ($storeId === null) {
            throw new InvalidArgumentException(
                'This operation requires a file search store ID. '.
                'Use $client->fileSearchStores(\'store-id\')->documents()'
            );
        }

        return new Documents(
            transporter: $this->transporter,
            fileSearchStoreId: $storeId,
            documentId: $documentId,
        );
    }

    /**
     * Method: fileSearchStores.operations.get
     * Get access to general operations resource (can be further scoped to an operation).
     *
     * @throws InvalidArgumentException if not scoped to a store
     */
    public function operations(?string $operationId = null): Operations
    {
        $storeId = $this->fileSearchStoreId;

        if ($storeId === null) {
            throw new InvalidArgumentException(
                'This operation requires a file search store ID. '.
                'Use $client->fileSearchStores(\'store-id\')->operations()'
            );
        }

        return new Operations(
            transporter: $this->transporter,
            fileSearchStoreId: $storeId,
            operationId: $operationId,
        );
    }

    /**
     * Method: fileSearchStores.upload.operations.get
     * Get access to upload operations resource (can be further scoped to an operation).
     *
     * @throws InvalidArgumentException if not scoped to a store
     */
    public function uploadOperations(?string $operationId = null): UploadOperations
    {
        $storeId = $this->fileSearchStoreId;

        if ($storeId === null) {
            throw new InvalidArgumentException(
                'This operation requires a file search store ID. '.
                'Use $client->fileSearchStores(\'store-id\')->uploadOperations()'
            );
        }

        return new UploadOperations(
            transporter: $this->transporter,
            fileSearchStoreId: $storeId,
            operationId: $operationId,
        );
    }

    // INTERNAL HELPERS

    /**
     * Normalize short ID to full resource name.
     */
    private function normalizeStoreName(string $id): string
    {
        if (str_starts_with($id, 'fileSearchStores/')) {
            return $id;
        }

        return "fileSearchStores/{$id}";
    }

    /**
     * Get the normalized store name for this resource.
     *
     * @throws InvalidArgumentException if not scoped
     */
    private function getStoreName(): string
    {
        if ($this->fileSearchStoreId === null) {
            throw new InvalidArgumentException(
                'This operation requires a file search store ID. '.
                'Use $client->fileSearchStores(\'store-id\')->methodName()'
            );
        }

        return $this->normalizeStoreName($this->fileSearchStoreId);
    }
}
