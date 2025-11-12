<?php

use Gemini\Data\Operation;
use Gemini\Enums\Method;
use Gemini\Responses\FileSearchStores\GetOperationResponse;

test('get general operation', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/operations/op-complete-123',
        response: GetOperationResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')->operations('op-complete-123')->get();

    expect($result)
        ->toBeInstanceOf(Operation::class)
        ->name->toBe('op-complete-123') // Operation stores short ID extracted from full name
        ->done->toBeTrue();
});

test('get upload operation', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/upload/operations/upload-op-789',
        response: GetOperationResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')->uploadOperations('upload-op-789')->get();

    expect($result)
        ->toBeInstanceOf(Operation::class);
});

test('get operation with normalized store name', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/operations/op-complete-123',
        response: GetOperationResponse::fake()
    );

    $result = $client->fileSearchStores('fileSearchStores/test-store-123')
        ->operations('op-complete-123')
        ->get();

    expect($result)
        ->toBeInstanceOf(Operation::class);
});

test('get operation with normalized operation name', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/operations/op-complete-123',
        response: GetOperationResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')
        ->operations('fileSearchStores/test-store-123/operations/op-complete-123')
        ->get();

    expect($result)
        ->toBeInstanceOf(Operation::class);
});

test('get pending operation', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/operations/op-pending-789',
        response: GetOperationResponse::from([
            'name' => 'fileSearchStores/test-store-123/operations/op-pending-789',
            'metadata' => [
                '@type' => 'type.googleapis.com/google.ai.generativelanguage.v1beta.OperationMetadata',
                'state' => 'PROCESSING',
                'progress' => 45,
            ],
            'done' => false,
            // No 'response' or 'error' keys for pending operations
        ])
    );

    $result = $client->fileSearchStores('test-store-123')->operations('op-pending-789')->get();

    expect($result)
        ->toBeInstanceOf(Operation::class)
        ->done->toBeFalse()
        ->error->toBeNull()
        ->response->toBeNull();
});

test('get complete operation with response', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/operations/op-complete-123',
        response: GetOperationResponse::fake()
    );

    $result = $client->fileSearchStores('test-store-123')->operations('op-complete-123')->get();

    expect($result)
        ->toBeInstanceOf(Operation::class)
        ->done->toBeTrue()
        ->error->toBeNull()
        ->response->toBeArray()
        ->response->toHaveKey('@type');
});

test('get failed operation with error', function () {
    $client = mockClient(
        method: Method::GET,
        endpoint: 'fileSearchStores/test-store-123/operations/op-error-999',
        response: GetOperationResponse::from([
            'name' => 'fileSearchStores/test-store-123/operations/op-error-999',
            'metadata' => [
                '@type' => 'type.googleapis.com/google.ai.generativelanguage.v1beta.OperationMetadata',
                'state' => 'FAILED',
            ],
            'done' => true,
            'error' => [
                'code' => 3,
                'message' => 'File processing failed: unsupported file format',
                'details' => [],
            ],
            // No 'response' key when there's an error
        ])
    );

    $result = $client->fileSearchStores('test-store-123')->operations('op-error-999')->get();

    expect($result)
        ->toBeInstanceOf(Operation::class)
        ->done->toBeTrue()
        ->error->not->toBeNull()
        ->error->code->toBe(3)
        ->error->message->toContain('unsupported file format')
        ->response->toBeNull();
});
