<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Data\ChunkingConfig;
use Gemini\Data\CustomMetadata;
use Gemini\Enums\Method;
use Gemini\Enums\MimeType;
use Gemini\Foundation\Request;
use Http\Discovery\Psr17Factory;
use Psr\Http\Message\RequestInterface;

/**
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-media.uploadtofilesearchstore
 */
final class UploadToFileSearchStoreRequest extends Request
{
    protected Method $method = Method::POST;

    /**
     * @param  string  $fileSearchStoreName  The FileSearchStore resource name (e.g., "fileSearchStores/my-store-123")
     * @param  string  $filePath  Path to the file to upload
     * @param  string|null  $displayName  Optional display name for the created document
     * @param  array<CustomMetadata>|null  $customMetadata  Optional custom metadata
     * @param  ChunkingConfig|null  $chunkingConfig  Optional chunking configuration
     * @param  MimeType|null  $mimeType  Optional MIME type (inferred if not provided)
     */
    public function __construct(
        public readonly string $fileSearchStoreName,
        public readonly string $filePath,
        public readonly ?string $displayName = null,
        public readonly ?array $customMetadata = null,
        public readonly ?ChunkingConfig $chunkingConfig = null,
        public readonly ?MimeType $mimeType = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return "{$this->fileSearchStoreName}:uploadToFileSearchStore";
    }

    public function toRequest(string $baseUrl, array $headers = [], array $queryParams = []): RequestInterface
    {
        $factory = new Psr17Factory;
        $boundary = rand(111111, 999999);

        // Build metadata JSON
        $metadata = array_filter([
            'displayName' => $this->displayName,
            'customMetadata' => $this->customMetadata !== null
                ? array_map(fn (CustomMetadata $m) => $m->toArray(), $this->customMetadata)
                : null,
            'chunkingConfig' => $this->chunkingConfig?->toArray(),
            'mimeType' => $this->mimeType?->value,
        ], static fn ($v) => $v !== null);

        $requestJson = json_encode($metadata);
        $contents = file_get_contents($this->filePath);

        // Detect MIME type if not provided
        $mimeTypeValue = $this->mimeType?->value ?? mime_content_type($this->filePath) ?: 'application/octet-stream';

        // Replace /v1beta/ with /upload/v1beta/ for file uploads
        $uploadBaseUrl = str_replace('/v1beta/', '/upload/v1beta/', $baseUrl);

        $request = $factory
            ->createRequest($this->method->value, $uploadBaseUrl.$this->resolveEndpoint())
            ->withHeader('X-Goog-Upload-Protocol', 'multipart');

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        $request = $request->withHeader('Content-Type', "multipart/related; boundary={$boundary}")
            ->withBody($factory->createStream(<<<BOD
--{$boundary}
Content-Type: application/json; charset=utf-8

{$requestJson}
--{$boundary}
Content-Type: {$mimeTypeValue}

{$contents}
--{$boundary}--
BOD));

        return $request;
    }
}
