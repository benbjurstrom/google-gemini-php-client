<?php

declare(strict_types=1);

namespace Gemini\Testing\Resources;

use Gemini\Contracts\Resources\DocumentsContract;
use Gemini\Data\Document;
use Gemini\Resources\FileSearchStores\Documents;
use Gemini\Responses\FileSearchStores\ListDocumentsResponse;
use Gemini\Responses\FileSearchStores\QueryDocumentResponse;
use Gemini\Testing\ClientFake;
use Gemini\Testing\Resources\Concerns\Testable;

final class DocumentsTestResource implements DocumentsContract
{
    use Testable;

    public function __construct(
        protected ClientFake $fake,
        protected string $fileSearchStoreId,
        protected ?string $documentId = null
    ) {}

    protected function resource(): string
    {
        return Documents::class;
    }

    public function list(?int $pageSize = null, ?string $pageToken = null): ListDocumentsResponse
    {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function get(): Document
    {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function delete(bool $force = false): void
    {
        $this->record(method: __FUNCTION__, args: func_get_args());
    }

    public function query(
        string $query,
        ?int $resultsCount = null,
        ?array $metadataFilters = null
    ): QueryDocumentResponse {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }
}
