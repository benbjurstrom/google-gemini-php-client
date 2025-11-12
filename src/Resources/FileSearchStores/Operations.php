<?php

declare(strict_types=1);

namespace Gemini\Resources\FileSearchStores;

use Gemini\Contracts\Resources\OperationsContract;
use Gemini\Contracts\TransporterContract;
use Gemini\Data\Operation;
use Gemini\Requests\FileSearchStores\GetOperationRequest;
use Gemini\Responses\FileSearchStores\GetOperationResponse;
use Gemini\Transporters\DTOs\ResponseDTO;
use InvalidArgumentException;

/**
 * Operations resource for polling general operation status.
 *
 * Scoped resource - always nested under a FileSearchStore.
 * Handles operations at: fileSearchStores/{store}/operations/{operation}
 *
 * @see https://ai.google.dev/api/file-search/file-search-stores#resource:-filesearchstores.operations
 */
final class Operations implements OperationsContract
{
    public function __construct(
        private readonly TransporterContract $transporter,
        private readonly string $fileSearchStoreId,
        private readonly ?string $operationId = null,
    ) {}

    /**
     * Method: fileSearchStores.operations.get
     * Get a specific operation.
     *
     * @throws InvalidArgumentException if not scoped to an operation
     */
    public function get(): Operation
    {
        if ($this->operationId === null) {
            throw new InvalidArgumentException(
                'This operation requires an operation ID. '.
                'Use $client->fileSearchStores(\'store-id\')->operations(\'op-id\')->get()'
            );
        }

        $name = $this->normalizeOperationName($this->fileSearchStoreId, $this->operationId);

        /** @var ResponseDTO<array{ name: string, metadata?: array<string, mixed>, done: bool, error?: array{code: int, message: string, details?: list<mixed>}, response?: array<string, mixed> }> $response */
        $response = $this->transporter->request(new GetOperationRequest(name: $name));

        return GetOperationResponse::from($response->data())->operation;
    }

    /**
     * Normalize operation ID to full resource name.
     */
    private function normalizeOperationName(string $storeId, string $opId): string
    {
        $store = str_starts_with($storeId, 'fileSearchStores/') ? $storeId : "fileSearchStores/{$storeId}";

        if (str_starts_with($opId, "{$store}/operations/")) {
            return $opId;
        }

        return "{$store}/operations/{$opId}";
    }
}
