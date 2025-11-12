<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class GetOperationResponseFixture
{
    public const ATTRIBUTES = [
        'name' => 'fileSearchStores/test-store-123/operations/op-complete-123',
        'metadata' => [
            '@type' => 'type.googleapis.com/google.ai.generativelanguage.v1beta.OperationMetadata',
            'state' => 'COMPLETED',
        ],
        'done' => true,
        'response' => [
            '@type' => 'type.googleapis.com/google.ai.generativelanguage.v1beta.Document',
            'name' => 'fileSearchStores/test-store-123/documents/doc-new-456',
            'displayName' => 'Uploaded Document',
            'state' => 'STATE_ACTIVE',
            'sizeBytes' => '2097152',
            'mimeType' => 'application/pdf',
        ],
    ];
}
