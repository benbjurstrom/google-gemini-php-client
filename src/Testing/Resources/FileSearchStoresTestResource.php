<?php

declare(strict_types=1);

namespace Gemini\Testing\Resources;

use Gemini\Contracts\Resources\FileSearchStoresContract;
use Gemini\Data\ChunkingConfig;
use Gemini\Data\FileSearchStore;
use Gemini\Data\Operation;
use Gemini\Enums\MimeType;
use Gemini\Resources\FileSearchStores\Documents;
use Gemini\Resources\FileSearchStores\FileSearchStores;
use Gemini\Resources\FileSearchStores\Operations;
use Gemini\Resources\FileSearchStores\UploadOperations;
use Gemini\Responses\FileSearchStores\CreateFileSearchStoreResponse;
use Gemini\Responses\FileSearchStores\ListFileSearchStoresResponse;
use Gemini\Testing\ClientFake;
use Gemini\Testing\Resources\Concerns\Testable;

final class FileSearchStoresTestResource implements FileSearchStoresContract
{
    use Testable;

    public function __construct(
        protected ClientFake $fake,
        protected ?string $fileSearchStoreId = null
    ) {}

    protected function resource(): string
    {
        return FileSearchStores::class;
    }

    public function list(?int $pageSize = null, ?string $pageToken = null): ListFileSearchStoresResponse
    {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function create(?string $displayName = null): CreateFileSearchStoreResponse
    {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function get(): FileSearchStore
    {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function delete(bool $force = false): void
    {
        $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function uploadToFileSearchStore(
        string $filePath,
        ?string $displayName = null,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null,
        ?MimeType $mimeType = null
    ): Operation {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function importFile(
        string $fileName,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null
    ): Operation {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function documents(?string $documentId = null): Documents
    {
        return new DocumentsTestResource(
            fake: $this->fake,
            fileSearchStoreId: $this->fileSearchStoreId ?? '',
            documentId: $documentId
        );
    }

    public function operations(?string $operationId = null): Operations
    {
        return new OperationsTestResource(
            fake: $this->fake,
            fileSearchStoreId: $this->fileSearchStoreId ?? '',
            operationId: $operationId
        );
    }

    public function uploadOperations(?string $operationId = null): UploadOperations
    {
        return new UploadOperationsTestResource(
            fake: $this->fake,
            fileSearchStoreId: $this->fileSearchStoreId ?? '',
            operationId: $operationId
        );
    }
}
