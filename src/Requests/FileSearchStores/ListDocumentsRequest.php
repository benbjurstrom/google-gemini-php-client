<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * @see https://ai.google.dev/api/file-search/documents#method:-filesearchstores.documents.list
 */
final class ListDocumentsRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::GET;

    /**
     * @param  string  $parent  The FileSearchStore name (e.g., "fileSearchStores/store-123")
     * @param  int|null  $pageSize  Optional maximum number of Documents to return (per page). Max 20.
     * @param  string|null  $pageToken  Optional page token from a previous list call
     */
    public function __construct(
        public readonly string $parent,
        public readonly ?int $pageSize = null,
        public readonly ?string $pageToken = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return "{$this->parent}/documents";
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultQuery(): array
    {
        $query = [];

        if ($this->pageSize !== null) {
            $query['pageSize'] = $this->pageSize;
        }

        if ($this->pageToken !== null) {
            $query['pageToken'] = $this->pageToken;
        }

        return $query;
    }
}
