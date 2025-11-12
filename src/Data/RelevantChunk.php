<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * A relevant chunk from a document query result.
 *
 * Based on RetrievedContext structure from grounding metadata.
 * Structure may need adjustment after testing with real API responses.
 *
 * @see https://ai.google.dev/api/file-search/documents#RelevantChunk
 * @see https://ai.google.dev/api/generate-content#RetrievedContext
 */
final class RelevantChunk implements Arrayable
{
    /**
     * @param  string|null  $uri  Optional URI reference of the document
     * @param  string|null  $title  Optional title of the document
     * @param  string|null  $text  Optional text content of the chunk
     * @param  float|null  $chunkRelevanceScore  Optional relevance score for the chunk
     */
    public function __construct(
        public readonly ?string $uri = null,
        public readonly ?string $title = null,
        public readonly ?string $text = null,
        public readonly ?float $chunkRelevanceScore = null,
    ) {}

    /**
     * @param  array{uri?: string, title?: string, text?: string, chunkRelevanceScore?: float}  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            uri: $attributes['uri'] ?? null,
            title: $attributes['title'] ?? null,
            text: $attributes['text'] ?? null,
            chunkRelevanceScore: $attributes['chunkRelevanceScore'] ?? null,
        );
    }

    /**
     * @return array{uri?: string, title?: string, text?: string, chunkRelevanceScore?: float}
     */
    public function toArray(): array
    {
        $data = [];

        if ($this->uri !== null) {
            $data['uri'] = $this->uri;
        }

        if ($this->title !== null) {
            $data['title'] = $this->title;
        }

        if ($this->text !== null) {
            $data['text'] = $this->text;
        }

        if ($this->chunkRelevanceScore !== null) {
            $data['chunkRelevanceScore'] = $this->chunkRelevanceScore;
        }

        return $data;
    }
}
