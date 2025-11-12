<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-filesearchstores.create
 */
final class CreateFileSearchStoreRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  string|null  $displayName  Optional human-readable display name for the FileSearchStore
     */
    public function __construct(
        public readonly ?string $displayName = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return 'fileSearchStores';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return array_filter([
            'displayName' => $this->displayName,
        ], static fn ($v) => $v !== null);
    }
}
