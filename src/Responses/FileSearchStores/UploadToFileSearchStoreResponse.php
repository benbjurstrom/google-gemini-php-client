<?php

declare(strict_types=1);

namespace Gemini\Responses\FileSearchStores;

use Gemini\Contracts\ResponseContract;
use Gemini\Data\Operation;
use Gemini\Testing\Responses\Concerns\Fakeable;

/**
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-media.uploadtofilesearchstore
 */
final class UploadToFileSearchStoreResponse implements ResponseContract
{
    use Fakeable;

    /**
     * @param  Operation  $operation  The long-running operation
     */
    private function __construct(
        public readonly Operation $operation,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     metadata?: array<string, mixed>,
     *     done: bool,
     *     error?: array{code: int, message: string, details?: list<mixed>},
     *     response?: array<string, mixed>
     * }  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            operation: Operation::from($attributes),
        );
    }

    public function toArray(): array
    {
        return $this->operation->toArray();
    }
}
