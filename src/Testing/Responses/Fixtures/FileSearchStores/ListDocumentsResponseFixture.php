<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class ListDocumentsResponseFixture
{
    public const ATTRIBUTES = [
        'documents' => [
            [
                'name' => 'fileSearchStores/test-store-123/documents/doc-001',
                'displayName' => 'First Document',
                'customMetadata' => [],
                'createTime' => '2024-01-10T08:00:00.123456Z',
                'updateTime' => '2024-01-10T08:00:00.123456Z',
                'state' => 'STATE_ACTIVE',
                'sizeBytes' => '524288',
                'mimeType' => 'text/plain',
            ],
            [
                'name' => 'fileSearchStores/test-store-123/documents/doc-002',
                'displayName' => 'Second Document',
                'customMetadata' => [
                    [
                        'key' => 'category',
                        'stringValue' => 'technical',
                    ],
                ],
                'createTime' => '2024-01-12T10:00:00.123456Z',
                'updateTime' => '2024-01-12T10:05:00.123456Z',
                'state' => 'STATE_ACTIVE',
                'sizeBytes' => '1048576',
                'mimeType' => 'application/pdf',
            ],
        ],
        'nextPageToken' => 'next-doc-token-456',
    ];
}
