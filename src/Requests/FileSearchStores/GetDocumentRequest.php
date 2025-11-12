<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * @see https://ai.google.dev/api/file-search/documents#method:-filesearchstores.documents.get
 */
final class GetDocumentRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::GET;

    /**
     * @param  string  $name  The Document resource name (e.g., "fileSearchStores/store-123/documents/doc-456")
     */
    public function __construct(
        public readonly string $name,
    ) {}

    public function resolveEndpoint(): string
    {
        return $this->name;
    }
}
