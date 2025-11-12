<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * Configuration for whitespace-based chunking strategy.
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores#WhiteSpaceConfig
 */
final class WhiteSpaceConfig implements Arrayable
{
    /**
     * @param  int|null  $maxTokensPerChunk  Optional maximum number of tokens per chunk
     * @param  int|null  $maxOverlapTokens  Optional maximum number of overlapping tokens between chunks
     */
    public function __construct(
        public readonly ?int $maxTokensPerChunk = null,
        public readonly ?int $maxOverlapTokens = null,
    ) {}

    /**
     * @param  array{maxTokensPerChunk?: int, maxOverlapTokens?: int}  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            maxTokensPerChunk: $attributes['maxTokensPerChunk'] ?? null,
            maxOverlapTokens: $attributes['maxOverlapTokens'] ?? null,
        );
    }

    /**
     * @return array{maxTokensPerChunk?: int, maxOverlapTokens?: int}
     */
    public function toArray(): array
    {
        $data = [];

        if ($this->maxTokensPerChunk !== null) {
            $data['maxTokensPerChunk'] = $this->maxTokensPerChunk;
        }

        if ($this->maxOverlapTokens !== null) {
            $data['maxOverlapTokens'] = $this->maxOverlapTokens;
        }

        return $data;
    }
}
