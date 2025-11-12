<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class CreateFileSearchStoreResponseFixture
{
    public const ATTRIBUTES = [
        'name' => 'fileSearchStores/test-store-123',
        'displayName' => 'Test File Search Store',
        'createTime' => '2024-01-15T10:30:00.123456Z',
        'updateTime' => '2024-01-15T10:30:00.123456Z',
        'activeDocumentsCount' => '0',
        'pendingDocumentsCount' => '0',
        'failedDocumentsCount' => '0',
        'sizeBytes' => '0',
    ];
}
