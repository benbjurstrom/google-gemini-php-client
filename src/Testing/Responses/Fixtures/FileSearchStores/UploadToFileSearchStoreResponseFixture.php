<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class UploadToFileSearchStoreResponseFixture
{
    public const ATTRIBUTES = [
        'name' => 'fileSearchStores/test-store-123/upload/operations/upload-op-789',
        'metadata' => [
            '@type' => 'type.googleapis.com/google.ai.generativelanguage.v1beta.UploadFileMetadata',
            'state' => 'PROCESSING',
        ],
        'done' => false,
    ];
}
