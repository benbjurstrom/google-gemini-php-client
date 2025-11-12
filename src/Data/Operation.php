<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * Long-running operation representing an async upload or import.
 *
 * The operation result can be either an error or a valid response.
 * If done == false, neither error nor response is set.
 * If done == true, exactly one of error or response is set.
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores#Operation
 */
final class Operation implements Arrayable
{
    /**
     * @param  string  $name  The short operation ID (e.g., "xyz-789", extracted from full path)
     * @param  array<string, mixed>|null  $metadata  Service-specific metadata (contains @type discriminator)
     * @param  bool  $done  Whether the operation is complete
     * @param  Status|null  $error  Error result (mutually exclusive with response)
     * @param  array<string, mixed>|null  $response  Success response (mutually exclusive with error, contains @type discriminator)
     */
    public function __construct(
        public readonly string $name,
        public readonly ?array $metadata,
        public readonly bool $done,
        public readonly ?Status $error = null,
        public readonly ?array $response = null,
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
        // Extract short ID from full resource name
        // API returns: "fileSearchStores/abc-123/upload/operations/xyz-789"
        // We want: "xyz-789"
        $fullName = $attributes['name'];
        $shortId = basename($fullName);

        return new self(
            name: $shortId,
            metadata: $attributes['metadata'] ?? null,
            done: $attributes['done'],
            error: isset($attributes['error']) ? Status::from($attributes['error']) : null,
            response: $attributes['response'] ?? null,
        );
    }

    /**
     * @return array{
     *     name: string,
     *     metadata?: array<string, mixed>,
     *     done: bool,
     *     error?: array{code: int, message: string, details?: list<mixed>},
     *     response?: array<string, mixed>
     * }
     */
    public function toArray(): array
    {
        $data = [
            'name' => $this->name,
            'done' => $this->done,
        ];

        if ($this->metadata !== null) {
            $data['metadata'] = $this->metadata;
        }

        if ($this->error !== null) {
            $data['error'] = $this->error->toArray();
        }

        if ($this->response !== null) {
            $data['response'] = $this->response;
        }

        return $data;
    }
}
