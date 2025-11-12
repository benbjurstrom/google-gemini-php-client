<?php

use Gemini\Data\Condition;
use Gemini\Data\Document;
use Gemini\Data\MetadataFilter;
use Gemini\Enums\DocumentState;
use Gemini\Enums\Method;
use Gemini\Responses\FileSearchStores\GetDocumentResponse;
use Gemini\Responses\FileSearchStores\ListDocumentsResponse;
use Gemini\Responses\FileSearchStores\QueryDocumentResponse;

test('get document', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/documents/doc-456',
        response: GetDocumentResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')->documents('doc-456')->get();

    expect($result)
        ->toBeInstanceOf(Document::class)
        ->name->toBe('fileSearchStores/test-store-123/documents/doc-456')
        ->displayName->toBe('Sample Document')
        ->state->toBe(DocumentState::STATE_ACTIVE)
        ->sizeBytes->toBe(1048576)
        ->mimeType->toBe('application/pdf')
        ->customMetadata->toHaveCount(2);
});

test('get document with normalized names', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/documents/doc-456',
        response: GetDocumentResponse::fake()
    );

    $result = $client->fileSearchStores('fileSearchStores/test-store-123')
        ->documents('fileSearchStores/test-store-123/documents/doc-456')
        ->get();

    expect($result)
        ->toBeInstanceOf(Document::class);
});

test('list documents', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/documents',
        response: ListDocumentsResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')->documents()->list();

    expect($result)
        ->toBeInstanceOf(ListDocumentsResponse::class)
        ->documents->toHaveCount(2)
        ->nextPageToken->toBe('next-doc-token-456');
});

test('list documents with pagination', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/documents',
        response: ListDocumentsResponse::fake(),
        params: ['pageSize' => 10, 'pageToken' => 'token-456'],
        validateParams: true
    );

    $result = $client->fileSearchStores('test-store-123')->documents()->list(
        pageSize: 10,
        pageToken: 'token-456'
    );

    expect($result)
        ->toBeInstanceOf(ListDocumentsResponse::class);
});

test('delete document', function () {
    $client = mockClient(
        method: Method::DELETE,
        endpoint: 'fileSearchStores/test-store-123/documents/doc-456',
        response: new \Gemini\Transporters\DTOs\ResponseDTO(data: [])
    );

    $client->fileSearchStores('test-store-123')->documents('doc-456')->delete();

    expect(true)->toBeTrue();
});

test('delete document with force', function () {
    $client = mockClient(
        method: Method::DELETE,
        endpoint: 'fileSearchStores/test-store-123/documents/doc-456',
        response: new \Gemini\Transporters\DTOs\ResponseDTO(data: []),
        params: ['force' => true],
        validateParams: true
    );

    $client->fileSearchStores('test-store-123')->documents('doc-456')->delete(force: true);

    expect(true)->toBeTrue();
});

test('query document', function () {
    $client = mockClient(
        method: Method::POST,
        endpoint: 'fileSearchStores/test-store-123/documents/doc-456:query',
        response: QueryDocumentResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')->documents('doc-456')->query(
        query: 'What are the main topics?'
    );

    expect($result)
        ->toBeInstanceOf(QueryDocumentResponse::class)
        ->relevantChunks->toHaveCount(3);

    $firstChunk = $result->relevantChunks[0];
    expect($firstChunk)
        ->uri->toBe('fileSearchStores/test-store-123/documents/doc-456/chunks/chunk-001')
        ->title->toBe('Introduction')
        ->chunkRelevanceScore->toBe(0.95);
});

test('query document with results count', function () {
    $client = mockClient(
        method: Method::POST,
        endpoint: 'fileSearchStores/test-store-123/documents/doc-456:query',
        response: QueryDocumentResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')->documents('doc-456')->query(
        query: 'What are the main topics?',
        resultsCount: 5
    );

    expect($result)
        ->toBeInstanceOf(QueryDocumentResponse::class);
});

test('query document with metadata filters', function () {
    $client = mockClient(
        method: Method::POST,
        endpoint: 'fileSearchStores/test-store-123/documents/doc-456:query',
        response: QueryDocumentResponse::fake()
    );

    $filters = [
        new MetadataFilter(
            key: 'chunk.custom_metadata.category',
            conditions: [
                new Condition(operation: 'EQUAL', stringValue: 'introduction'),
            ]
        ),
    ];

    $result = $client->fileSearchStores('test-store-123')->documents('doc-456')->query(
        query: 'What are the main topics?',
        resultsCount: 10,
        metadataFilters: $filters
    );

    expect($result)
        ->toBeInstanceOf(QueryDocumentResponse::class);
});
