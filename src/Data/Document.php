<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;
use Gemini\Enums\DocumentState;

/**
 * A Document is a collection of Chunks within a FileSearchStore.
 *
 * @see https://ai.google.dev/api/file-search/documents#Document
 */
final class Document implements Arrayable
{
    /**
     * @param  string  $name  The Document resource name (e.g., "fileSearchStores/store-123/documents/doc-456")
     * @param  string|null  $displayName  Optional human-readable display name
     * @param  CustomMetadata[]  $customMetadata  User-provided custom metadata stored as key-value pairs
     * @param  string  $updateTime  Timestamp when the Document was last updated (RFC 3339)
     * @param  string  $createTime  Timestamp when the Document was created (RFC 3339)
     * @param  DocumentState  $state  Current state of the Document
     * @param  int  $sizeBytes  Size of raw bytes ingested into the Document
     * @param  string|null  $mimeType  MIME type of the Document
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $displayName,
        public readonly array $customMetadata,
        public readonly string $updateTime,
        public readonly string $createTime,
        public readonly DocumentState $state,
        public readonly int $sizeBytes,
        public readonly ?string $mimeType,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     displayName?: string|null,
     *     customMetadata?: list<array{key: string, stringValue?: string, numericValue?: int|float}>,
     *     updateTime: string,
     *     createTime: string,
     *     state: string,
     *     sizeBytes: string,
     *     mimeType?: string|null
     * }  $attributes
     */
    public static function from(array $attributes): self
    {
        $customMetadata = [];
        if (isset($attributes['customMetadata'])) {
            foreach ($attributes['customMetadata'] as $metadata) {
                $customMetadata[] = CustomMetadata::from($metadata);
            }
        }

        return new self(
            name: $attributes['name'],
            displayName: $attributes['displayName'] ?? null,
            customMetadata: $customMetadata,
            updateTime: $attributes['updateTime'],
            createTime: $attributes['createTime'],
            state: DocumentState::from($attributes['state']),
            // API returns sizeBytes as string (int64 format) - cast to int
            sizeBytes: (int) $attributes['sizeBytes'],
            mimeType: $attributes['mimeType'] ?? null,
        );
    }

    /**
     * @return array{
     *     name: string,
     *     displayName: string|null,
     *     customMetadata: list<array{key: string, stringValue?: string, numericValue?: int|float}>,
     *     updateTime: string,
     *     createTime: string,
     *     state: string,
     *     sizeBytes: int,
     *     mimeType: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'displayName' => $this->displayName,
            'customMetadata' => array_map(fn (CustomMetadata $metadata) => $metadata->toArray(), $this->customMetadata),
            'updateTime' => $this->updateTime,
            'createTime' => $this->createTime,
            'state' => $this->state->value,
            'sizeBytes' => $this->sizeBytes,
            'mimeType' => $this->mimeType,
        ];
    }
}
