<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * A FileSearchStore is a collection of Documents for Retrieval Augmented Generation (RAG).
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores#FileSearchStore
 */
final class FileSearchStore implements Arrayable
{
    /**
     * @param  string  $name  The FileSearchStore resource name (e.g., "fileSearchStores/my-store-123")
     * @param  string|null  $displayName  Optional human-readable display name
     * @param  string  $createTime  Timestamp when the FileSearchStore was created (RFC 3339)
     * @param  string  $updateTime  Timestamp when the FileSearchStore was last updated (RFC 3339)
     * @param  int  $activeDocumentsCount  Number of documents that are active and ready for retrieval
     * @param  int  $pendingDocumentsCount  Number of documents being processed
     * @param  int  $failedDocumentsCount  Number of documents that failed processing
     * @param  int  $sizeBytes  Total size of raw bytes ingested into the store
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $displayName,
        public readonly string $createTime,
        public readonly string $updateTime,
        public readonly int $activeDocumentsCount,
        public readonly int $pendingDocumentsCount,
        public readonly int $failedDocumentsCount,
        public readonly int $sizeBytes,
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
            name: $attributes['name'],
            displayName: $attributes['displayName'] ?? null,
            createTime: $attributes['createTime'],
            updateTime: $attributes['updateTime'],
            // API returns counts/sizes as strings (int64 format) - cast to int
            activeDocumentsCount: (int) $attributes['activeDocumentsCount'],
            pendingDocumentsCount: (int) $attributes['pendingDocumentsCount'],
            failedDocumentsCount: (int) $attributes['failedDocumentsCount'],
            sizeBytes: (int) $attributes['sizeBytes'],
        );
    }

    /**
     * @return array{
     *     name: string,
     *     displayName: string|null,
     *     createTime: string,
     *     updateTime: string,
     *     activeDocumentsCount: int,
     *     pendingDocumentsCount: int,
     *     failedDocumentsCount: int,
     *     sizeBytes: int
     * }
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'displayName' => $this->displayName,
            'createTime' => $this->createTime,
            'updateTime' => $this->updateTime,
            'activeDocumentsCount' => $this->activeDocumentsCount,
            'pendingDocumentsCount' => $this->pendingDocumentsCount,
            'failedDocumentsCount' => $this->failedDocumentsCount,
            'sizeBytes' => $this->sizeBytes,
        ];
    }
}
