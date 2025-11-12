<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class GetFileSearchStoreResponseFixture
{
    public const ATTRIBUTES = [
        'name' => 'fileSearchStores/test-store-456',
        'displayName' => 'My Documents Store',
        'createTime' => '2024-01-10T08:00:00.123456Z',
        'updateTime' => '2024-01-15T14:30:00.123456Z',
        'activeDocumentsCount' => '5',
        'pendingDocumentsCount' => '1',
        'failedDocumentsCount' => '0',
        'sizeBytes' => '5242880',
    ];
}
