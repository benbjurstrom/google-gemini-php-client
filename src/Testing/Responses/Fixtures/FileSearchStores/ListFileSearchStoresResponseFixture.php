<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class ListFileSearchStoresResponseFixture
{
    public const ATTRIBUTES = [
        'fileSearchStores' => [
            [
                'name' => 'fileSearchStores/store-001',
                'displayName' => 'First Store',
                'createTime' => '2024-01-10T08:00:00.123456Z',
                'updateTime' => '2024-01-10T08:00:00.123456Z',
                'activeDocumentsCount' => '3',
                'pendingDocumentsCount' => '0',
                'failedDocumentsCount' => '0',
                'sizeBytes' => '1048576',
            ],
            [
                'name' => 'fileSearchStores/store-002',
                'displayName' => 'Second Store',
                'createTime' => '2024-01-12T10:00:00.123456Z',
                'updateTime' => '2024-01-15T12:00:00.123456Z',
                'activeDocumentsCount' => '10',
                'pendingDocumentsCount' => '2',
                'failedDocumentsCount' => '1',
                'sizeBytes' => '10485760',
            ],
        ],
        'nextPageToken' => 'next-page-token-123',
    ];
}
