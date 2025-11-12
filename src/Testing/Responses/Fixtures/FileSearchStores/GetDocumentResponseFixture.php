<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class GetDocumentResponseFixture
{
    public const ATTRIBUTES = [
        'name' => 'fileSearchStores/test-store-123/documents/doc-456',
        'displayName' => 'Sample Document',
        'customMetadata' => [
            [
                'key' => 'author',
                'stringValue' => 'John Doe',
            ],
            [
                'key' => 'year',
                'numericValue' => 2024,
            ],
        ],
        'createTime' => '2024-01-15T10:00:00.123456Z',
        'updateTime' => '2024-01-15T10:05:00.123456Z',
        'state' => 'STATE_ACTIVE',
        'sizeBytes' => '1048576',
        'mimeType' => 'application/pdf',
    ];
}
