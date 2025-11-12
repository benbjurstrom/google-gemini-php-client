<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class GetOperationErrorFixture
{
    public const ATTRIBUTES = [
        'name' => 'fileSearchStores/test-store-123/operations/op-error-999',
        'metadata' => [
            '@type' => 'type.googleapis.com/google.ai.generativelanguage.v1beta.OperationMetadata',
            'state' => 'FAILED',
        ],
        'done' => true,
        'error' => [
            'code' => 3,
            'message' => 'File processing failed: unsupported file format',
            'details' => [
                [
                    '@type' => 'type.googleapis.com/google.rpc.ErrorInfo',
                    'reason' => 'UNSUPPORTED_FORMAT',
                    'domain' => 'generativelanguage.googleapis.com',
                ],
            ],
        ],
    ];
}
