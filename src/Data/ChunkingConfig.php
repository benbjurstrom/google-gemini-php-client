<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * Configuration for how to chunk documents before indexing.
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores#ChunkingConfig
 */
final class ChunkingConfig implements Arrayable
{
    /**
     * @param  WhiteSpaceConfig|null  $whiteSpaceConfig  Optional whitespace-based chunking configuration
     */
    public function __construct(
        public readonly ?WhiteSpaceConfig $whiteSpaceConfig = null,
    ) {}

    /**
     * @param  array{whiteSpaceConfig?: array{maxTokensPerChunk?: int, maxOverlapTokens?: int}}  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            whiteSpaceConfig: isset($attributes['whiteSpaceConfig'])
                ? WhiteSpaceConfig::from($attributes['whiteSpaceConfig'])
                : null,
        );
    }

    /**
     * @return array{whiteSpaceConfig?: array{maxTokensPerChunk?: int, maxOverlapTokens?: int}}
     */
    public function toArray(): array
    {
        $data = [];

        if ($this->whiteSpaceConfig !== null) {
            $data['whiteSpaceConfig'] = $this->whiteSpaceConfig->toArray();
        }

        return $data;
    }
}
