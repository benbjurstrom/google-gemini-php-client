<?php

declare(strict_types=1);

namespace Gemini\Testing\Responses\Fixtures\FileSearchStores;

final class QueryDocumentResponseFixture
{
    public const ATTRIBUTES = [
        'relevantChunks' => [
            [
                'uri' => 'fileSearchStores/test-store-123/documents/doc-456/chunks/chunk-001',
                'title' => 'Introduction',
                'text' => 'This is the introduction section of the document. It provides an overview of the main topics covered.',
                'chunkRelevanceScore' => 0.95,
            ],
            [
                'uri' => 'fileSearchStores/test-store-123/documents/doc-456/chunks/chunk-005',
                'title' => 'Methodology',
                'text' => 'The methodology section describes the approach taken in this research study.',
                'chunkRelevanceScore' => 0.87,
            ],
            [
                'uri' => 'fileSearchStores/test-store-123/documents/doc-456/chunks/chunk-012',
                'title' => 'Conclusion',
                'text' => 'In conclusion, the findings demonstrate significant improvements over previous methods.',
                'chunkRelevanceScore' => 0.76,
            ],
        ],
    ];
}
