<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * @see https://ai.google.dev/api/file-search/documents#method:-filesearchstores.documents.delete
 */
final class DeleteDocumentRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::DELETE;

    /**
     * @param  string  $name  The Document resource name (e.g., "fileSearchStores/store-123/documents/doc-456")
     * @param  bool  $force  If true, deletes all Chunks and related objects. Default false.
     */
    public function __construct(
        public readonly string $name,
        public readonly bool $force = false,
    ) {}

    public function resolveEndpoint(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultQuery(): array
    {
        return [
            'force' => $this->force,
        ];
    }
}
