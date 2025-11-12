<?php

declare(strict_types=1);

namespace Gemini\Requests\FileSearchStores;

use Gemini\Enums\Method;
use Gemini\Foundation\Request;
use Gemini\Requests\Concerns\HasJsonBody;

/**
 * Get operation status.
 *
 * IMPORTANT: The operation name IS the full endpoint path.
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-filesearchstores.operations.get
 * @see https://ai.google.dev/api/file-search/file-search-stores#method:-filesearchstores.upload.operations.get
 */
final class GetOperationRequest extends Request
{
    use HasJsonBody;

    protected Method $method = Method::GET;

    /**
     * @param  string  $name  The full operation resource name (e.g., "fileSearchStores/abc-123/operations/xyz-789")
     */
    public function __construct(
        public readonly string $name,
    ) {}

    public function resolveEndpoint(): string
    {
        // The operation name IS the endpoint - use it directly
        return $this->name;
    }
}
