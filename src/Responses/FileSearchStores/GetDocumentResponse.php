<?php

declare(strict_types=1);

namespace Gemini\Responses\FileSearchStores;

use Gemini\Contracts\ResponseContract;
use Gemini\Data\Document;
use Gemini\Testing\Responses\Concerns\Fakeable;

/**
 * @see https://ai.google.dev/api/file-search/documents#method:-filesearchstores.documents.get
 */
final class GetDocumentResponse implements ResponseContract
{
    use Fakeable;

    /**
     * @param  Document  $document  The Document
     */
    private function __construct(
        public readonly Document $document,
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
        return new self(
            document: Document::from($attributes),
        );
    }

    public function toArray(): array
    {
        return $this->document->toArray();
    }
}
