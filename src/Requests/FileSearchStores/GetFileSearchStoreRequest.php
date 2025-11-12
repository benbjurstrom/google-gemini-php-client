<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-filesearchstores.get
 */
final class GetFileSearchStoreRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::GET;

    /**
     * @param  string  $name  The FileSearchStore resource name (e.g., "fileSearchStores/my-store-123")
     */
    public function __construct(
        public readonly string $name,
    ) {}

    public function resolveEndpoint(): string
    {
        return $this->name;
    }
}
