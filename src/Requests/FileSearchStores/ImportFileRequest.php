<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Data\ChunkingConfig;
use Gemini\Data\CustomMetadata;
use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-filesearchstores.importfile
 */
final class ImportFileRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  string  $fileSearchStoreName  The FileSearchStore resource name (e.g., "fileSearchStores/my-store-123")
     * @param  string  $fileName  The File resource name from Files API (e.g., "files/abc-123")
     * @param  array<CustomMetadata>|null  $customMetadata  Optional custom metadata for the file
     * @param  ChunkingConfig|null  $chunkingConfig  Optional chunking configuration
     */
    public function __construct(
        public readonly string $fileSearchStoreName,
        public readonly string $fileName,
        public readonly ?array $customMetadata = null,
        public readonly ?ChunkingConfig $chunkingConfig = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return "{$this->fileSearchStoreName}:importFile";
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return array_filter([
            'fileName' => $this->fileName,
            'customMetadata' => $this->customMetadata !== null
                ? array_map(fn (CustomMetadata $m) => $m->toArray(), $this->customMetadata)
                : null,
            'chunkingConfig' => $this->chunkingConfig?->toArray(),
        ], static fn ($v) => $v !== null);
    }
}
