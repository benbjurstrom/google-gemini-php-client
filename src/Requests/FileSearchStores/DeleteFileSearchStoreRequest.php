<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-filesearchstores.delete
 */
final class DeleteFileSearchStoreRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::DELETE;

    /**
     * @param  string  $name  The FileSearchStore resource name (e.g., "fileSearchStores/my-store-123")
     * @param  bool  $force  If true, deletes all Documents and related objects. Default false.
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
