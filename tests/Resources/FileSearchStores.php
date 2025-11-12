<?php

use Gemini\Data\ChunkingConfig;
use Gemini\Data\CustomMetadata;
use Gemini\Data\FileSearchStore;
use Gemini\Data\Operation;
use Gemini\Data\WhiteSpaceConfig;
use Gemini\Enums\Method;
use Gemini\Enums\MimeType;
use Gemini\Responses\FileSearchStores\CreateFileSearchStoreResponse;
use Gemini\Responses\FileSearchStores\GetFileSearchStoreResponse;
use Gemini\Responses\FileSearchStores\ImportFileResponse;
use Gemini\Responses\FileSearchStores\ListFileSearchStoresResponse;
use Gemini\Responses\FileSearchStores\UploadToFileSearchStoreResponse;

test('create file search store', function () {
    $client = mockClient(
        method: Method::POST,
        endpoint: 'fileSearchStores',
        response: CreateFileSearchStoreResponse::fake()
    );

    $result = $client->fileSearchStores()->create(displayName: 'Test Store');

    expect($result)
        ->toBeInstanceOf(FileSearchStore::class)
        ->name->toBe('fileSearchStores/test-store-123')
        ->displayName->toBe('Test File Search Store');
});

test('create file search store without display name', function () {
    $client = mockClient(
        method: Method::POST,
        endpoint: 'fileSearchStores',
        response: CreateFileSearchStoreResponse::fake()
    );

    $result = $client->fileSearchStores()->create();

    expect($result)
        ->toBeInstanceOf(FileSearchStore::class);
});

test('get file search store', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-456',
        response: GetFileSearchStoreResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-456')->get();

    expect($result)
        ->toBeInstanceOf(FileSearchStore::class)
        ->name->toBe('fileSearchStores/test-store-456')
        ->displayName->toBe('My Documents Store')
        ->activeDocumentsCount->toBe(5)
        ->pendingDocumentsCount->toBe(1)
        ->failedDocumentsCount->toBe(0)
        ->sizeBytes->toBe(5242880);
});

test('get file search store with normalized name', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-456',
        response: GetFileSearchStoreResponse::fake()
    );

    $result = $client->fileSearchStores('fileSearchStores/test-store-456')->get();

    expect($result)
        ->toBeInstanceOf(FileSearchStore::class);
});

test('list file search stores', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores',
        response: ListFileSearchStoresResponse::fake()
    );

    $result = $client->fileSearchStores()->list();

    expect($result)
        ->toBeInstanceOf(ListFileSearchStoresResponse::class)
        ->fileSearchStores->toHaveCount(2)
        ->nextPageToken->toBe('next-page-token-123');
});

test('list file search stores with pagination', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores',
        response: ListFileSearchStoresResponse::fake(),
        params: ['pageSize' => 10, 'pageToken' => 'token-123'],
        validateParams: true
    );

    $result = $client->fileSearchStores()->list(pageSize: 10, pageToken: 'token-123');

    expect($result)
        ->toBeInstanceOf(ListFileSearchStoresResponse::class);
});

test('delete file search store', function () {
    $client = mockClient(
        method: Method::DELETE,
        endpoint: 'fileSearchStores/test-store-123',
        response: new \Gemini\Transporters\DTOs\ResponseDTO(data: [])
    );

    $client->fileSearchStores('test-store-123')->delete();

    expect(true)->toBeTrue();
});

test('delete file search store with force', function () {
    $client = mockClient(
        method: Method::DELETE,
        endpoint: 'fileSearchStores/test-store-123',
        response: new \Gemini\Transporters\DTOs\ResponseDTO(data: []),
        params: ['force' => true],
        validateParams: true
    );

    $client->fileSearchStores('test-store-123')->delete(force: true);

    expect(true)->toBeTrue();
});

describe('upload to file search store', function () {
    beforeEach(function () {
        $this->tmpFile = tmpfile();
        $this->tmpFilepath = stream_get_meta_data($this->tmpFile)['uri'];
    });
    afterEach(function () {
        fclose($this->tmpFile);
    });

    test('request', function () {
        $client = mockClient(
            method: Method::POST,
            endpoint: 'fileSearchStores/test-store-123:uploadToFileSearchStore',
            response: UploadToFileSearchStoreResponse::fake(),
            rootPath: '/upload/v1beta/'
        );

        $result = $client->fileSearchStores('test-store-123')->uploadToFileSearchStore(
            filePath: $this->tmpFilepath,
            displayName: 'Test Document'
        );

        expect($result)
            ->toBeInstanceOf(Operation::class)
            ->name->toBe('upload-op-789') // Operation stores short ID extracted from full name
            ->done->toBeFalse();
    });

    test('with chunking config', function () {
        $client = mockClient(
            method: Method::POST,
            endpoint: 'fileSearchStores/test-store-123:uploadToFileSearchStore',
            response: UploadToFileSearchStoreResponse::fake(),
            rootPath: '/upload/v1beta/'
        );

        $chunkingConfig = new ChunkingConfig(
            whiteSpaceConfig: new WhiteSpaceConfig(
                maxTokensPerChunk: 200,
                maxOverlapTokens: 20
            )
        );

        $result = $client->fileSearchStores('test-store-123')->uploadToFileSearchStore(
            filePath: $this->tmpFilepath,
            displayName: 'Test Document',
            chunkingConfig: $chunkingConfig
        );

        expect($result)
            ->toBeInstanceOf(Operation::class);
    });

    test('with custom metadata', function () {
        $client = mockClient(
            method: Method::POST,
            endpoint: 'fileSearchStores/test-store-123:uploadToFileSearchStore',
            response: UploadToFileSearchStoreResponse::fake(),
            rootPath: '/upload/v1beta/'
        );

        $metadata = [
            new CustomMetadata(key: 'author', stringValue: 'John Doe'),
            new CustomMetadata(key: 'year', numericValue: 2024),
        ];

        $result = $client->fileSearchStores('test-store-123')->uploadToFileSearchStore(
            filePath: $this->tmpFilepath,
            customMetadata: $metadata
        );

        expect($result)
            ->toBeInstanceOf(Operation::class);
    });
});

test('import file', function () {
    $client = mockClient(
        method: Method::POST,
        endpoint: 'fileSearchStores/test-store-123:importFile',
        response: ImportFileResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')->importFile(
        fileName: 'files/abc-123',
    );

    expect($result)
        ->toBeInstanceOf(Operation::class)
        ->name->toBe('import-op-456') // Operation stores short ID extracted from full name
        ->done->toBeFalse();
});

test('import file with metadata', function () {
    $client = mockClient(
        method: Method::POST,
        endpoint: 'fileSearchStores/test-store-123:importFile',
        response: ImportFileResponse::fake()
    );

    $metadata = [
        new CustomMetadata(key: 'category', stringValue: 'technical'),
    ];

    $chunkingConfig = new ChunkingConfig(
        whiteSpaceConfig: new WhiteSpaceConfig(
            maxTokensPerChunk: 500,
            maxOverlapTokens: 50
        )
    );

    $result = $client->fileSearchStores('test-store-123')->importFile(
        fileName: 'files/abc-123',
        customMetadata: $metadata,
        chunkingConfig: $chunkingConfig
    );

    expect($result)
        ->toBeInstanceOf(Operation::class);
});
