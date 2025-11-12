<?php

declare(strict_types=1);

namespace Gemini\Responses\FileSearchStores;

use Gemini\Contracts\ResponseContract;
use Gemini\Data\FileSearchStore;
use Gemini\Testing\Responses\Concerns\Fakeable;

/**
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-filesearchstores.create
 */
final class CreateFileSearchStoreResponse implements ResponseContract
{
    use Fakeable;

    /**
     * @param  FileSearchStore  $fileSearchStore  The created FileSearchStore
     */
    private function __construct(
        public readonly FileSearchStore $fileSearchStore,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     displayName?: string|null,
     *     createTime: string,
     *     updateTime: string,
     *     activeDocumentsCount: string,
     *     pendingDocumentsCount: string,
     *     failedDocumentsCount: string,
     *     sizeBytes: string
     * }  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            fileSearchStore: FileSearchStore::from($attributes),
        );
    }

    public function toArray(): array
    {
        return $this->fileSearchStore->toArray();
    }
}
