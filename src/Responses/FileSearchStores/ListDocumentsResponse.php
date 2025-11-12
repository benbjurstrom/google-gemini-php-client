<?php

declare(strict_types=1);

namespace Gemini\Responses\FileSearchStores;

use Gemini\Contracts\ResponseContract;
use Gemini\Data\Document;
use Gemini\Testing\Responses\Concerns\Fakeable;

/**
 * @see https://ai.google.dev/api/file-search/documents#method:-filesearchstores.documents.list
 */
final class ListDocumentsResponse implements ResponseContract
{
    use Fakeable;

    /**
     * @param  array<Document>  $documents  The list of Documents
     * @param  string|null  $nextPageToken  Token for retrieving the next page
     */
    private function __construct(
        public readonly array $documents,
        public readonly ?string $nextPageToken = null,
    ) {}

    /**
     * @param  array{
     *     documents?: list<array{
     *         name: string,
     *         displayName?: string|null,
     *         customMetadata?: list<array{key: string, stringValue?: string, numericValue?: int|float}>,
     *         updateTime: string,
     *         createTime: string,
     *         state: string,
     *         sizeBytes: string,
     *         mimeType?: string|null
     *     }>,
     *     nextPageToken?: string|null
     * }  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            documents: array_map(
                fn (array $doc): Document => Document::from($doc),
                $attributes['documents'] ?? []
            ),
            nextPageToken: $attributes['nextPageToken'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'documents' => array_map(fn (Document $doc): array => $doc->toArray(), $this->documents),
            'nextPageToken' => $this->nextPageToken,
        ];
    }
}
