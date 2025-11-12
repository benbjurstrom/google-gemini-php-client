<?php

declare(strict_types=1);

namespace Gemini\Data;

use Gemini\Contracts\Arrayable;

/**
 * Error status for failed operations.
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores#Status
 */
final class Status implements Arrayable
{
    /**
     * @param  int  $code  The status code
     * @param  string  $message  A developer-facing error message
     * @param  array<int, mixed>|null  $details  Optional list of messages that carry the error details
     */
    public function __construct(
        public readonly int $code,
        public readonly string $message,
        public readonly ?array $details = null,
    ) {}

    /**
     * @param  array{code: int, message: string, details?: list<mixed>}  $attributes
     */
    public static function from(array $attributes): self
    {
        return new self(
            code: $attributes['code'],
            message: $attributes['message'],
            details: $attributes['details'] ?? null,
        );
    }

    /**
     * @return array{code: int, message: string, details?: list<mixed>}
     */
    public function toArray(): array
    {
        $data = [
            'code' => $this->code,
            'message' => $this->message,
        ];

        if ($this->details !== null) {
            $data['details'] = $this->details;
        }

        return $data;
    }
}
