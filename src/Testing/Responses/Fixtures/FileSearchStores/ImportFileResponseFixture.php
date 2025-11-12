<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class ImportFileResponseFixture
{
    public const ATTRIBUTES = [
        'name' => 'fileSearchStores/test-store-123/operations/import-op-456',
        'metadata' => [
            '@type' => 'type.googleapis.com/google.ai.generativelanguage.v1beta.ImportFileMetadata',
            'state' => 'PROCESSING',
        ],
        'done' => false,
    ];
}
