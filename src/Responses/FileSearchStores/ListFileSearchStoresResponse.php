<?php

declare(strict_types=1);

namespace Gemini\Responses\FileSearchStores;

use Gemini\Contracts\ResponseContract;
use Gemini\Data\FileSearchStore;
use Gemini\Testing\Responses\Concerns\Fakeable;

/**
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-filesearchstores.list
 */
final class ListFileSearchStoresResponse implements ResponseContract
{
    use Fakeable;

    /**
     * @param  array<FileSearchStore>  $fileSearchStores  The list of FileSearchStores
     * @param  string|null  $nextPageToken  Token for retrieving the next page
     */
    private function __construct(
        public readonly array $fileSearchStores,
        public readonly ?string $nextPageToken = null,
    ) {}

    /**
     * @param  array{
     *     fileSearchStores?: list<array{
     *         name: string,
     *         displayName?: string|null,
     *         createTime: string,
     *         updateTime: string,
     *         activeDocumentsCount: string,
     *         pendingDocumentsCount: string,
     *         failedDocumentsCount: string,
     *         sizeBytes: string
     *     }>,
     *     nextPageToken?: string|null
     * }  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            fileSearchStores: array_map(
                fn (array $store): FileSearchStore => FileSearchStore::from($store),
                $attributes['fileSearchStores'] ?? []
            ),
            nextPageToken: $attributes['nextPageToken'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'fileSearchStores' => array_map(fn (FileSearchStore $store): array => $store->toArray(), $this->fileSearchStores),
            'nextPageToken' => $this->nextPageToken,
        ];
    }
}
