<?php

declare(strict_types=1);

namespace Gemini\Testing\Resources;

use Gemini\Contracts\Resources\OperationsContract;
use Gemini\Data\Operation;
use Gemini\Resources\FileSearchStores\UploadOperations;
use Gemini\Testing\ClientFake;
use Gemini\Testing\Resources\Concerns\Testable;

final class UploadOperationsTestResource implements OperationsContract
{
    use Testable;

    public function __construct(
        protected ClientFake $fake,
        protected string $fileSearchStoreId,
        protected ?string $operationId = null
    ) {}

    protected function resource(): string
    {
        return UploadOperations::class;
    }

    public function get(): Operation
    {
        return $this->record(method: __FUNCTION__, args: func_get_args());
    }
}
