<?php

declare(strict_types=1);

namespace Gemini\Responses\FileSearchStores;

use Gemini\Contracts\ResponseContract;
use Gemini\Data\RelevantChunk;
use Gemini\Testing\Responses\Concerns\Fakeable;

/**
 * @see https://ai.google.dev/api/file-search/documents#method:-filesearchstores.documents.query
 */
final class QueryDocumentResponse implements ResponseContract
{
    use Fakeable;

    /**
     * @param  array<RelevantChunk>  $relevantChunks  The list of relevant chunks
     */
    private function __construct(
        public readonly array $relevantChunks,
    ) {}

    /**
     * @param  array{
     *     relevantChunks?: list<array{uri?: string, title?: string, text?: string, chunkRelevanceScore?: float}>
     * }  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            relevantChunks: array_map(
                fn (array $chunk): RelevantChunk => RelevantChunk::from($chunk),
                $attributes['relevantChunks'] ?? []
            ),
        );
    }

    public function toArray(): array
    {
        return [
            'relevantChunks' => array_map(fn (RelevantChunk $chunk): array => $chunk->toArray(), $this->relevantChunks),
        ];
    }
}
