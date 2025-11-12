<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class GetOperationPendingFixture
{
    public const ATTRIBUTES = [
        'name' => 'fileSearchStores/test-store-123/operations/op-pending-789',
        'metadata' => [
            '@type' => 'type.googleapis.com/google.ai.generativelanguage.v1beta.OperationMetadata',
            'state' => 'PROCESSING',
            'progress' => 45,
        ],
        'done' => false,
    ];
}
