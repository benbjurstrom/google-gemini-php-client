# File Search API Implementation Plan

## Overview

This document outlines the implementation plan for adding Google Gemini's File Search API functionality to the PHP SDK. File Search enables Retrieval Augmented Generation (RAG) by allowing clients to upload files, chunk and index them, and perform semantic searches to ground model responses.

## API Capabilities Summary

### File Search Stores
- Create, list, get, and delete file search stores
- Upload files directly to stores with chunking configuration
- Import existing files from the Files API
- Long-running operations for upload/import with polling

### Documents
- List, get, and delete documents within stores
- Query documents with semantic search
- Custom metadata and filtering
- Document lifecycle states (PENDING, ACTIVE, FAILED)

### Integration with GenerateContent
- Pass file search stores as tools in generation requests
- Metadata filtering for targeted searches
- Citations and grounding metadata in responses

## API Design Overview

The implementation uses a **stateful resource pattern** that matches Google's API method naming while providing an ergonomic PHP interface:

```php
// Method: fileSearchStores.list
$stores = $client->fileSearchStores()->list(pageSize: 20);

// Method: fileSearchStores.create
$store = $client->fileSearchStores()->create(displayName: 'My Store');

// Method: fileSearchStores.get
// Scoped to a specific store by passing the ID
$store = $client->fileSearchStores('abc-123')->get();

// Method: fileSearchStores.delete
$client->fileSearchStores('abc-123')->delete(force: true);

// Method: media.uploadToFileSearchStore
$operation = $client->fileSearchStores('abc-123')->uploadToFileSearchStore(
    filePath: 'document.pdf'
);

// Method: fileSearchStores.documents.list
$documents = $client->fileSearchStores('abc-123')->documents()->list();

// Method: fileSearchStores.documents.get
// Further scoped to a specific document
$document = $client->fileSearchStores('abc-123')->documents('doc-456')->get();

// Method: fileSearchStores.documents.query
$results = $client->fileSearchStores('abc-123')->documents('doc-456')->query(
    query: 'What are the main topics?'
);

// Method: fileSearchStores.documents.delete
$client->fileSearchStores('abc-123')->documents('doc-456')->delete();

// Method: fileSearchStores.operations.get
// Poll general operations (nested under store)
$operation = $client->fileSearchStores('abc-123')->operations('xyz')->get();

// Method: fileSearchStores.upload.operations.get
// Poll upload operations (nested under store)
$operation = $client->fileSearchStores('abc-123')->uploadOperations('up-789')->get();
```

**Key Features:**
- **ID Normalization**: Accepts both `'abc-123'` and `'fileSearchStores/abc-123'`
- **Fluent Chaining**: Resources can be chained for nested operations
- **Scope Validation**: Throws `InvalidArgumentException` if required IDs are missing
- **Method Naming**: Matches Google API documentation for easy reference

## Architecture Alignment

This implementation follows the existing SDK patterns with an enhanced stateful resource design:
1. **Request/Response pattern** - All operations use typed Request/Response objects
2. **Stateful resource classes** - Resources can be optionally scoped to specific IDs for fluent chaining
3. **Name normalization** - Short IDs (`'abc-123'`) are normalized to full resource names (`'fileSearchStores/abc-123'`)
4. **Data objects** - Immutable DTOs implementing `Arrayable`
5. **Enums** - Type-safe constants
6. **Testing support** - `Fakeable` responses and `ClientFake` integration
7. **API method alignment** - Method names match Google's official API documentation exactly

## API Limits and Constraints

Based on docs/file-search.md:

**File Size Limits**:
- Maximum file size per document: **100 MB**
- This is a hard limit - files exceeding this cannot be uploaded

**Storage Limits** (based on user tier):
- **Free tier**: 1 GB total across all File Search stores
- **Tier 1**: 10 GB
- **Tier 2**: 100 GB
- **Tier 3**: 1 TB
- **Note**: Backend calculates size as input + embeddings (~3x input data size)
- **Recommendation**: Keep each File Search store under 20 GB for optimal retrieval latency

**Supported Models**:
- `gemini-2.5-pro` - Full support
- `gemini-2.5-flash` - Full support
- Other models do NOT support File Search

**Supported File Types**:
- See docs/file-search.md lines 463-654 for complete MIME type list
- Includes: PDF, Word docs, Excel, PowerPoint, text files, code files, HTML, Markdown, JSON, XML, and many more
- 200+ MIME types supported

**Pricing**:
- Indexing: $0.15 per 1M tokens (embeddings pricing)
- Storage: Free
- Query-time embeddings: Free
- Retrieved document tokens: Charged as regular context tokens

## Implementation Components

### 1. Enums (`src/Enums/`)

#### `DocumentState.php`
Document lifecycle states:
```php
enum DocumentState: string
{
    case STATE_UNSPECIFIED = 'STATE_UNSPECIFIED';
    case STATE_PENDING = 'STATE_PENDING';
    case STATE_ACTIVE = 'STATE_ACTIVE';
    case STATE_FAILED = 'STATE_FAILED';
}
```

### 2. Data Objects (`src/Data/`)

#### Core FileSearch Data Objects

**`FileSearchStore.php`**
- Properties: `name`, `displayName`, `createTime`, `updateTime`, `activeDocumentsCount`, `pendingDocumentsCount`, `failedDocumentsCount`, `sizeBytes`
- All timestamps as strings (RFC 3339)
- **IMPORTANT**: API returns counts/sizes as strings (int64 format). Accept string in `from()` method and cast to int in constructor:
  - `activeDocumentsCount`, `pendingDocumentsCount`, `failedDocumentsCount`, `sizeBytes` - all int properties but received as strings from API
- Implements `Arrayable`

**`Document.php`**
- Properties: `name`, `displayName`, `customMetadata`, `updateTime`, `createTime`, `state`, `sizeBytes`, `mimeType`
- `customMetadata` as array of `CustomMetadata`
- `state` as `DocumentState` enum
- **IMPORTANT**: `sizeBytes` is int but API returns as string (int64 format) - cast in constructor
- Implements `Arrayable`

**`CustomMetadata.php`**
- Properties: `key` (string), `stringValue` (string|null), `numericValue` (int|float|null)
- Union type for value - exactly one must be set (not both, not neither)
- Constructor should validate that exactly one value type is provided
- Implements `Arrayable`
- Note: API uses camelCase JSON keys (`stringValue`, `numericValue`)

**`ChunkingConfig.php`**
- Properties: `whiteSpaceConfig` (`WhiteSpaceConfig|null`)
- For future: could support other chunking strategies
- Implements `Arrayable`

**`WhiteSpaceConfig.php`**
- Properties: `maxTokensPerChunk` (int|null), `maxOverlapTokens` (int|null)
- Implements `Arrayable`

**`Operation.php`** (Long-running operation)
- Properties: `name` (string), `metadata` (array|null), `done` (bool), `error` (Status|null), `response` (array|null)
- `metadata` and `response` contain `@type` discriminator fields (generic objects)
- Only one of `error` or `response` can be set (union type in result)
- If `done` is false, neither `error` nor `response` is set
- If `done` is true, exactly one of `error` or `response` must be set
- Implements `Arrayable`
- Note: The `name` field contains the full operation path (e.g., `fileSearchStores/abc/operations/xyz`)

**`Status.php`** (Error status for operations)
- Properties: `code` (int), `message` (string), `details` (array|null)
- Implements `Arrayable`

**`RelevantChunk.php`** (Query result)
- Based on `RetrievedContext` structure from grounding metadata
- Properties:
  - `uri` (string|null) - URI reference of the document
  - `title` (string|null) - Title of the document
  - `text` (string|null) - Text of the chunk
  - `chunkRelevanceScore` (float|null) - Relevance score for the chunk
- All properties optional as they may not always be present
- Implements `Arrayable`
- Note: Structure based on docs/grounding-chunk.md RetrievedContext. May need adjustment after API testing.

**`MetadataFilter.php`** (For document queries)
- Properties: `key` (string), `conditions` (array of `Condition`)
- Used in structured document.query requests (different from string filter in Tool)
- **IMPORTANT**: Filters target chunk-level metadata using `chunk.custom_metadata.*` prefix
  - Example: `key = "chunk.custom_metadata.year"` to filter on year metadata
  - Document-level filtering not supported in document.query (only chunk-level)
- Implements `Arrayable`

**`Condition.php`** (Filter condition)
- Properties: `operation` (string), `stringValue` (string|null), `intValue` (int|null)
- Operations: EQUAL, GREATER, GREATER_EQUAL, LESS, LESS_EQUAL (consider enum)
- Implements `Arrayable`

**IMPORTANT NOTE:** Document.query uses structured `MetadataFilter[]` objects, while Tool.fileSearch uses a string `metadataFilter` expression. These are different formats.

#### Tool Integration

**`FileSearch.php`** (Tool for generateContent)
- Properties: `fileSearchStoreNames` (array of strings), `metadataFilter` (string|null)
- Used in `Tool` constructor
- Implements `Arrayable`

**Update `Tool.php`**
- Add property: `?FileSearch $fileSearch`
- Update `toArray()` to include `'file_search' => $this->fileSearch?->toArray()`

### 3. Request Objects

**All FileSearchStore-related requests are consolidated in `src/Requests/FileSearchStores/`** including Documents and Operations requests.

#### FileSearchStores Requests (`src/Requests/FileSearchStores/`)

**`CreateFileSearchStoreRequest.php`**
- Endpoint: `fileSearchStores`
- Method: POST
- Body: `{ displayName?: string }`

**`GetFileSearchStoreRequest.php`**
- Endpoint: `fileSearchStores/{name}`
- Method: GET
- Path parameter: `name`

**`ListFileSearchStoresRequest.php`**
- Endpoint: `fileSearchStores`
- Method: GET
- Query params: `pageSize` (int|null), `pageToken` (string|null)

**`DeleteFileSearchStoreRequest.php`**
- Endpoint: `fileSearchStores/{name}`
- Method: DELETE
- Query params: `force` (bool)

**`UploadToFileSearchStoreRequest.php`**
- Endpoint: `{fileSearchStoreName}:uploadToFileSearchStore`
- Method: POST (multipart/related upload like Files\UploadRequest)
- Base URL: `/upload/v1beta/` for actual file uploads (replace `/v1beta/`)
- Metadata-only base URL: `/v1beta/` (not used for this operation)
- Body: multipart with metadata JSON + file data
- Request body fields:
  - `displayName` (string, optional)
  - `customMetadata` (array, optional)
  - `chunkingConfig` (object, optional)
  - `mimeType` (string, optional - will be inferred if not provided)
- Header: `X-Goog-Upload-Protocol: multipart`
- Similar pattern to `Files\UploadRequest` but different endpoint and body structure
- Must handle `fileSearchStoreName` parameter in path (not just simple endpoint)

**`ImportFileRequest.php`**
- Endpoint: `{fileSearchStoreName}:importFile`
- Method: POST
- Body: `{ fileName: string, customMetadata?: array, chunkingConfig?: object }`

#### Documents Requests (`src/Requests/FileSearchStores/`)

**`GetDocumentRequest.php`**
- Endpoint: `fileSearchStores/{storeId}/documents/{documentId}`
- Method: GET
- Uses normalized resource names

**`ListDocumentsRequest.php`**
- Endpoint: `fileSearchStores/{storeId}/documents`
- Method: GET
- Query params: `pageSize` (int|null), `pageToken` (string|null)
- Uses normalized store ID

**`DeleteDocumentRequest.php`**
- Endpoint: `fileSearchStores/{storeId}/documents/{documentId}`
- Method: DELETE
- Query params: `force` (bool)
- Uses normalized resource names

**`QueryDocumentRequest.php`**
- Endpoint: `fileSearchStores/{storeId}/documents/{documentId}:query`
- Method: POST
- Body: `{ query: string, resultsCount?: int, metadataFilters?: array }`
- Uses normalized resource names

#### Operations Requests (`src/Requests/FileSearchStores/`)

**`GetOperationRequest.php`**
- Endpoint: **Dynamic** - The operation `name` IS the full endpoint path
  - Example: `fileSearchStores/abc-123/operations/xyz-789`
  - Example: `fileSearchStores/abc-123/upload/operations/xyz-789`
- Method: GET
- Special handling: Unlike other requests, the operation name is not a parameter but the actual endpoint
- The request should use the operation name directly as the endpoint (no additional path construction)
- Pattern matches: `{name=fileSearchStores/*/operations/*}` or `{name=fileSearchStores/*/upload/operations/*}`

### 4. Response Objects

**All FileSearchStore-related responses are consolidated in `src/Responses/FileSearchStores/`** including Documents and Operations responses.

#### FileSearchStores Responses (`src/Responses/FileSearchStores/`)

**`CreateFileSearchStoreResponse.php`**
- Contains: `FileSearchStore` object
- Implements `ResponseContract`, uses `Fakeable`

**`GetFileSearchStoreResponse.php`**
- Contains: `FileSearchStore` object
- Implements `ResponseContract`, uses `Fakeable`

**`ListFileSearchStoresResponse.php`**
- Contains: `array<FileSearchStore> $fileSearchStores`, `?string $nextPageToken`
- Implements `ResponseContract`, uses `Fakeable`

**`UploadToFileSearchStoreResponse.php`**
- Contains: `Operation` object
- Implements `ResponseContract`, uses `Fakeable`

**`ImportFileResponse.php`**
- Contains: `Operation` object
- Implements `ResponseContract`, uses `Fakeable`

#### Documents Responses (`src/Responses/FileSearchStores/`)

**`GetDocumentResponse.php`**
- Contains: `Document` object
- Implements `ResponseContract`, uses `Fakeable`

**`ListDocumentsResponse.php`**
- Contains: `array<Document> $documents`, `?string $nextPageToken`
- Implements `ResponseContract`, uses `Fakeable`

**`QueryDocumentResponse.php`**
- Contains: `array<RelevantChunk> $relevantChunks`
- Implements `ResponseContract`, uses `Fakeable`

#### Operations Responses (`src/Responses/FileSearchStores/`)

**`GetOperationResponse.php`**
- Contains: `Operation` object
- Implements `ResponseContract`, uses `Fakeable`

### 5. Resource Classes (`src/Resources/FileSearchStores/`)

**All FileSearchStores-related resource classes are consolidated in `src/Resources/FileSearchStores/`** for better organization and discoverability.

#### `FileSearchStores/FileSearchStores.php`

**Stateful resource** - Can be scoped to a specific store ID or used for global operations.

**Namespace:** `Gemini\Resources\FileSearchStores`

```php
class FileSearchStores implements FileSearchStoresContract
{
    public function __construct(
        private readonly TransporterContract $transporter,
        private readonly ?string $fileSearchStoreId = null
    ) {}

    // GLOBAL OPERATIONS (don't require scoped ID)

    // Method: fileSearchStores.list
    // List all file search stores with pagination
    public function list(?int $pageSize = null, ?string $pageToken = null): ListFileSearchStoresResponse

    // Method: fileSearchStores.create
    // Create a new file search store
    public function create(?string $displayName = null): FileSearchStore

    // SCOPED OPERATIONS (require $fileSearchStoreId to be set)

    // Method: fileSearchStores.get
    // Get a specific file search store
    // Throws InvalidArgumentException if not scoped to a store
    public function get(): FileSearchStore

    // Method: fileSearchStores.delete
    // Delete a file search store
    // Throws InvalidArgumentException if not scoped to a store
    public function delete(bool $force = false): void

    // Method: media.uploadToFileSearchStore
    // Upload file directly to store (multipart upload)
    // Throws InvalidArgumentException if not scoped to a store
    public function uploadToFileSearchStore(
        string $filePath,
        ?string $displayName = null,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null,
        ?MimeType $mimeType = null
    ): Operation

    // Method: fileSearchStores.importFile
    // Import existing file from Files API
    // Throws InvalidArgumentException if not scoped to a store
    public function importFile(
        string $fileName,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null
    ): Operation

    // Get access to documents resource (can be further scoped to a document)
    // Throws InvalidArgumentException if not scoped to a store
    public function documents(?string $documentId = null): Documents

    // Method: fileSearchStores.operations.get
    // Get access to general operations resource (can be further scoped to an operation)
    // Throws InvalidArgumentException if not scoped to a store
    public function operations(?string $operationId = null): Operations

    // Method: fileSearchStores.upload.operations.get
    // Get access to upload operations resource (can be further scoped to an operation)
    // Throws InvalidArgumentException if not scoped to a store
    public function uploadOperations(?string $operationId = null): UploadOperations

    // INTERNAL HELPERS

    // Normalize short ID to full resource name
    private function normalizeStoreName(string $id): string
    {
        if (str_starts_with($id, 'fileSearchStores/')) {
            return $id;
        }
        return "fileSearchStores/{$id}";
    }

    // Get the normalized store name for this resource
    // Throws InvalidArgumentException if not scoped
    private function getStoreName(): string
    {
        if ($this->fileSearchStoreId === null) {
            throw new InvalidArgumentException(
                'This operation requires a file search store ID. ' .
                'Use $client->fileSearchStores(\'store-id\')->methodName()'
            );
        }
        return $this->normalizeStoreName($this->fileSearchStoreId);
    }
}
```

#### `FileSearchStores/Documents.php`

**Stateful resource** - Always scoped to a store, optionally scoped to a specific document.

**Namespace:** `Gemini\Resources\FileSearchStores`

```php
class Documents implements DocumentsContract
{
    public function __construct(
        private readonly TransporterContract $transporter,
        private readonly string $fileSearchStoreId,
        private readonly ?string $documentId = null
    ) {}

    // GLOBAL OPERATIONS (work with store scope only)

    // Method: fileSearchStores.documents.list
    // List documents in the store
    public function list(?int $pageSize = null, ?string $pageToken = null): ListDocumentsResponse

    // SCOPED OPERATIONS (require $documentId to be set)

    // Method: fileSearchStores.documents.get
    // Get a specific document
    // Throws InvalidArgumentException if not scoped to a document
    public function get(): Document

    // Method: fileSearchStores.documents.delete
    // Delete a document
    // Throws InvalidArgumentException if not scoped to a document
    public function delete(bool $force = false): void

    // Method: fileSearchStores.documents.query
    // Query a document with semantic search
    // Throws InvalidArgumentException if not scoped to a document
    public function query(
        string $query,
        ?int $resultsCount = null,
        ?array $metadataFilters = null
    ): QueryDocumentResponse

    // INTERNAL HELPERS

    // Normalize document ID to full resource name
    private function normalizeDocumentName(string $docId): string
    {
        $storePrefix = $this->normalizeStoreName($this->fileSearchStoreId);

        if (str_starts_with($docId, "{$storePrefix}/documents/")) {
            return $docId;
        }
        return "{$storePrefix}/documents/{$docId}";
    }

    // Normalize store ID to full resource name
    private function normalizeStoreName(string $id): string
    {
        if (str_starts_with($id, 'fileSearchStores/')) {
            return $id;
        }
        return "fileSearchStores/{$id}";
    }

    // Get the normalized document name for this resource
    // Throws InvalidArgumentException if not scoped to a document
    private function getDocumentName(): string
    {
        if ($this->documentId === null) {
            throw new InvalidArgumentException(
                'This operation requires a document ID. ' .
                'Use $store->documents(\'doc-id\')->methodName()'
            );
        }
        return $this->normalizeDocumentName($this->documentId);
    }
}
```

#### `FileSearchStores/Operations.php` (Scoped - Nested under FileSearchStores)

**Stateful resource** - Always scoped to a store, optionally scoped to a specific operation.

**Namespace:** `Gemini\Resources\FileSearchStores`

```php
final class Operations implements OperationsContract
{
    public function __construct(
        private readonly TransporterContract $transporter,
        private readonly string $fileSearchStoreId,
        private readonly ?string $operationId = null
    ) {}

    // SCOPED OPERATIONS (require $operationId to be set)

    // Method: fileSearchStores.operations.get
    // Get a specific operation
    // Throws InvalidArgumentException if not scoped to an operation
    public function get(): Operation
    {
        if ($this->operationId === null) {
            throw new InvalidArgumentException(
                'This operation requires an operation ID. ' .
                'Use $client->fileSearchStores(\'store-id\')->operations(\'op-id\')->get()'
            );
        }
        $name = $this->normalizeOperationName($this->fileSearchStoreId, $this->operationId);
        // Operation name IS the endpoint path:
        // GET /v1beta/{name=fileSearchStores/*/operations/*}
        // e.g. fileSearchStores/abc-123/operations/xyz
        // (Spec: fileSearchStores.operations.get)
        return $this->transporter->request(new GetOperationRequest(name: $name))
            ->toOperation();
    }

    // INTERNAL HELPERS

    // Normalize operation ID to full resource name
    private function normalizeOperationName(string $storeId, string $opId): string
    {
        $store = str_starts_with($storeId, 'fileSearchStores/') ? $storeId : "fileSearchStores/{$storeId}";
        if (str_starts_with($opId, "{$store}/operations/")) {
            return $opId;
        }
        return "{$store}/operations/{$opId}";
    }
}
```

#### `FileSearchStores/UploadOperations.php` (Scoped - Nested under FileSearchStores)

**Stateful resource** - Always scoped to a store, optionally scoped to a specific upload operation.

**Namespace:** `Gemini\Resources\FileSearchStores`

```php
final class UploadOperations implements OperationsContract
{
    public function __construct(
        private readonly TransporterContract $transporter,
        private readonly string $fileSearchStoreId,
        private readonly ?string $operationId = null
    ) {}

    // SCOPED OPERATIONS (require $operationId to be set)

    // Method: fileSearchStores.upload.operations.get
    // Get a specific upload operation
    // Throws InvalidArgumentException if not scoped to an operation
    public function get(): Operation
    {
        if ($this->operationId === null) {
            throw new InvalidArgumentException(
                'This operation requires an operation ID. ' .
                'Use $client->fileSearchStores(\'store-id\')->uploadOperations(\'op-id\')->get()'
            );
        }
        $name = $this->normalizeUploadOperationName($this->fileSearchStoreId, $this->operationId);
        // GET /v1beta/{name=fileSearchStores/*/upload/operations/*}
        // (Spec: fileSearchStores.upload.operations.get)
        return $this->transporter->request(new GetOperationRequest(name: $name))
            ->toOperation();
    }

    // INTERNAL HELPERS

    // Normalize upload operation ID to full resource name
    private function normalizeUploadOperationName(string $storeId, string $opId): string
    {
        $store = str_starts_with($storeId, 'fileSearchStores/') ? $storeId : "fileSearchStores/{$storeId}";
        if (str_starts_with($opId, "{$store}/upload/operations/")) {
            return $opId;
        }
        return "{$store}/upload/operations/{$opId}";
    }
}
```

**Critical implementation detail:** The operation name IS the endpoint. Don't construct additional paths.

### 6. Client Integration (`src/Client.php`)

Add methods to main Client class:

**Import statement:**
```php
use Gemini\Resources\FileSearchStores\FileSearchStores;
```

**Method implementation:**
```php
/**
 * File Search stores for RAG (Retrieval Augmented Generation)
 *
 * @param string|null $fileSearchStoreId Optional store ID to scope operations
 *                                        Accepts short form ('abc-123') or full form ('fileSearchStores/abc-123')
 * @return FileSearchStores Resource for file search store operations
 *
 * Examples:
 *   $client->fileSearchStores()->list()                                    // List all stores
 *   $client->fileSearchStores()->create(displayName: 'My Store')           // Create a store
 *   $client->fileSearchStores('abc-123')->get()         // Get specific store
 *   $client->fileSearchStores('abc-123')->delete()      // Delete store
 *   $client->fileSearchStores('abc-123')->documents()   // Access documents
 */
public function fileSearchStores(?string $fileSearchStoreId = null): FileSearchStores
{
    return new FileSearchStores(
        transporter: $this->transporter,
        $fileSearchStoreId
    );
}

```

### 7. Contracts (`src/Contracts/Resources/`)

**`FileSearchStoresContract.php`** - Interface for FileSearchStores resource

**Import statements:**
```php
use Gemini\Resources\FileSearchStores\Documents;
use Gemini\Resources\FileSearchStores\Operations;
use Gemini\Resources\FileSearchStores\UploadOperations;
```

**Interface definition:**
```php
interface FileSearchStoresContract
{
    // Global operations
    public function list(?int $pageSize = null, ?string $pageToken = null): ListFileSearchStoresResponse;
    public function create(?string $displayName = null): FileSearchStore;

    // Scoped operations (require fileSearchStoreId)
    public function get(): FileSearchStore;
    public function delete(bool $force = false): void;
    public function uploadToFileSearchStore(
        string $filePath,
        ?string $displayName = null,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null,
        ?MimeType $mimeType = null
    ): Operation;
    public function importFile(
        string $fileName,
        ?array $customMetadata = null,
        ?ChunkingConfig $chunkingConfig = null
    ): Operation;
    public function documents(?string $documentId = null): Documents;
    public function operations(?string $operationId = null): Operations;
    public function uploadOperations(?string $operationId = null): UploadOperations;
}
```

**`DocumentsContract.php`** - Interface for Documents resource
```php
interface DocumentsContract
{
    // Global operations (work with store scope)
    public function list(?int $pageSize = null, ?string $pageToken = null): ListDocumentsResponse;

    // Scoped operations (require documentId)
    public function get(): Document;
    public function delete(bool $force = false): void;
    public function query(
        string $query,
        ?int $resultsCount = null,
        ?array $metadataFilters = null
    ): QueryDocumentResponse;
}
```

**`OperationsContract.php`** - Interface for Operations resource
```php
interface OperationsContract
{
    public function get(): Operation;
}
```

**Note:** Both scoped `Operations` and `UploadOperations` implement this contract.

### 8. Testing Support

#### Fake Responses (`src/Testing/Responses/Fixtures/`)

**`FileSearchStores/`**
- `create_file_search_store.json`
- `get_file_search_store.json`
- `list_file_search_stores.json`
- `upload_to_file_search_store_operation.json`
- `import_file_operation.json`

**`Documents/`**
- `get_document.json`
- `list_documents.json`
- `query_document.json`

**`Operations/`**
- `get_operation.json` (general operation)
- `get_operation_pending.json`
- `get_operation_complete.json`
- `get_operation_error.json`
- `get_upload_operation.json` (upload operation)

#### ClientFake Updates (`src/Testing/ClientFake.php`)

Add support for:
- `$fake->fileSearchStores()` - Returns fake FileSearchStores resource
- `$fake->fileSearchStores('store-id')->operations('op-id')` - Returns fake scoped Operations resource
- `$fake->fileSearchStores('store-id')->uploadOperations('op-id')` - Returns fake scoped UploadOperations resource
- `$fake->assertSent(FileSearchStores::class, ...)`
- `$fake->assertSent(Operations::class, ...)`
- `$fake->assertSent(UploadOperations::class, ...)`

#### Testing Resource Classes (`src/Testing/Resources/`)

**`FileSearchStoresFake.php`** - Fake implementation
**`DocumentsFake.php`** - Fake implementation
**`OperationsFake.php`** - Fake implementation (scoped, nested under store)
**`UploadOperationsFake.php`** - Fake implementation (scoped, nested under store)

### 9. Tests (`tests/`)

**`tests/Resources/FileSearchStoresTest.php`**
- Test create, get, list, delete operations
- Test uploadToFileSearchStore
- Test importFile
- Test pagination
- Test documents() accessor

**`tests/Resources/DocumentsTest.php`**
- Test get, list, delete operations
- Test query with filters
- Test pagination

**`tests/Resources/OperationsTest.php`**
- Test scoped operations polling (nested under store)
- Test scoped upload operations polling
- Test normalization (short IDs and full names)
- Test scope validation (throws exception when operation ID missing)

**`tests/Data/FileSearchTest.php`**
- Test FileSearch tool integration
- Test metadata filters

## Implementation Sequence

**IMPORTANT - PHPStan Requirements**:
This SDK uses **PHPStan at max level**. During implementation:
- Run `vendor/bin/phpstan analyse --memory-limit=2G` frequently to catch type errors early
- Fix errors as you go rather than batching them
- Some errors are expected when referencing classes not yet created (e.g., Documents class in Phase 3)
- These dependency errors can be deferred until the referenced class is implemented in its phase
- But all other type errors should be fixed immediately

### Phase 1: Core Data Objects (~4-6 hours)
1. Create enum: `DocumentState` (4 states)
2. Create `FileSearchStore` data object (8 properties, handle int64 strings)
3. Create `Document` data object (8 properties, handle int64 strings)
4. Create `CustomMetadata` with validation (exactly one value type, camelCase keys)
5. Create `ChunkingConfig` and `WhiteSpaceConfig`
6. Create `Operation` data object (handle union type for error/response)
7. Create `Status` data object
8. Create `RelevantChunk` (based on RetrievedContext from grounding-chunk.md)
9. Create `MetadataFilter` and `Condition` (for document queries with chunk.custom_metadata.* keys)
10. Run PHPStan to verify no type errors
11. Write unit tests for data objects (deferred - will do comprehensively later)

### Phase 2: Tool Integration (~2 hours)
1. Create `FileSearch` data object (fileSearchStoreNames array, metadataFilter string)
2. Update `Tool.php` to add `?FileSearch $fileSearch` property
3. Update `Tool::toArray()` to serialize fileSearch with correct key (`file_search`)
4. Run PHPStan to verify no type errors
5. Integration testing deferred (will verify with full integration tests later)

### Phase 3: FileSearchStores Resource (~6-8 hours)
1. Create `CreateFileSearchStoreRequest` (POST fileSearchStores)
2. Create `GetFileSearchStoreRequest` (GET fileSearchStores/{name})
3. Create `ListFileSearchStoresRequest` (GET with pagination)
4. Create `DeleteFileSearchStoreRequest` (DELETE with force param)
5. Create `UploadToFileSearchStoreRequest` (multipart upload)
6. Create `ImportFileRequest` (POST with file reference)
7. Create all corresponding Response objects
8. Create `FileSearchStores` resource class with all methods
9. Create `FileSearchStoresContract` interface
10. Add `fileSearchStores()` method to `Client`
11. Run PHPStan to verify (note: Documents class errors expected until Phase 4)
12. Write comprehensive tests (CRUD + upload/import flows) - deferred

### Phase 4: Documents Resource (~4-6 hours)
1. Create `GetDocumentRequest` (GET fileSearchStores/{store}/documents/{doc})
2. Create `ListDocumentsRequest` (GET with parent and pagination)
3. Create `DeleteDocumentRequest` (DELETE with force param)
4. Create `QueryDocumentRequest` (POST with query and filters)
5. Create all corresponding Response objects
6. Create `Documents` resource class (takes store name in constructor)
7. Create `DocumentsContract` interface
8. Wire up `documents($storeName)` accessor in FileSearchStores
9. Run PHPStan to verify (Documents class errors from Phase 3 should now be resolved)
10. Write tests for all document operations

### Phase 5: Operations Resource (~4-5 hours)
1. Create `GetOperationRequest` (special: name IS the endpoint - no path construction)
2. Create `GetOperationResponse`
3. Create scoped `Operations` resource class (nested under FileSearchStores)
4. Create scoped `UploadOperations` resource class (nested under FileSearchStores)
5. Create `OperationsContract` interface
6. Add `operations()` and `uploadOperations()` accessors to `FileSearchStores`
7. Run PHPStan to verify (Operations class errors from Phase 3 should now be resolved)
8. Test scoped operations polling (nested under store)
9. Test scoped upload operations polling
10. Test normalization and scope validation

### Phase 6: Testing Support (~4-6 hours)
1. Create fixture: `create_file_search_store.json`
2. Create fixture: `list_file_search_stores.json`
3. Create fixture: `upload_to_file_search_store_operation.json`
4. Create fixture: `import_file_operation.json`
5. Create fixture: `get_document.json`
6. Create fixture: `list_documents.json`
7. Create fixture: `query_document.json`
8. Create fixture: `get_operation_pending.json`
9. Create fixture: `get_operation_complete.json`
10. Create fixture: `get_operation_error.json`
11. Update `ClientFake` to support new resources
12. Create `FileSearchStoresFake`, `DocumentsFake`, `OperationsFake`
13. Add assertion methods for new resources
14. Write tests using ClientFake

### Phase 7: Documentation & Examples (~3-4 hours)
1. Add "File Search" section to README.md (after Cached Content)
2. Include basic usage example (create, upload, poll, query with error handling)
3. Include import workflow example
4. Include chunking configuration example
5. Include metadata filtering example (with chunk.custom_metadata.* prefix)
6. Include document management examples
7. Document operation polling pattern (user manually polls, no helper)
8. Include pagination example (user manually paginates, no helper)
9. Document supported models (gemini-2.5-pro, gemini-2.5-flash only)
10. Document file size limits (100 MB) and storage tiers
11. Add upload vs import decision guide
12. Update CLAUDE.md with File Search architecture details
13. Add File Search to "Common Development Tasks" section

## Key Design Considerations

### 1. File Upload Handling

The `uploadToFileSearchStore` method requires multipart upload similar to `Files\UploadRequest`:
- Use `/upload/v1beta/` base URL for actual file uploads
- Use `/v1beta/` for metadata-only requests
- Support chunking configuration in request body
- Auto-detect MIME type if not provided

### 2. Long-running Operations

Operations are asynchronous:
- Return `Operation` object immediately
- Client polls using nested operations API:
  - General operations: `fileSearchStores('store-id')->operations('op-id')->get()`
  - Upload operations: `fileSearchStores('store-id')->uploadOperations('op-id')->get()`
- Check `operation->done` boolean
- Handle both success (`response`) and error (`error`) cases
- Support polling with delays (user responsibility)

**Two operation families:**
- `fileSearchStores/*/operations/*` - General operations (e.g., import operations)
- `fileSearchStores/*/upload/operations/*` - Upload-specific operations

### 3. Name Handling and Normalization

Resource names have hierarchical structure:
- `fileSearchStores/{id}`
- `fileSearchStores/{id}/documents/{docId}`
- `fileSearchStores/{id}/operations/{opId}` (general operations)
- `fileSearchStores/{id}/upload/operations/{opId}` (upload operations)

**Smart normalization** - Accept both short IDs and full resource names for better developer experience:
```php
// All of these work equivalently:
$client->fileSearchStores('my-store-123')->get();
$client->fileSearchStores('fileSearchStores/my-store-123')->get();

// Documents too:
$client->fileSearchStores('my-store')->documents('doc-456')->get();
$client->fileSearchStores('fileSearchStores/my-store')
    ->documents('fileSearchStores/my-store/documents/doc-456')
    ->get();

// Operations (nested under store):
$client->fileSearchStores('my-store')->operations('op-123')->get();
$client->fileSearchStores('fileSearchStores/my-store')
    ->operations('fileSearchStores/my-store/operations/op-123')
    ->get();

// Upload operations:
$client->fileSearchStores('my-store')->uploadOperations('up-456')->get();
```

**Implementation:**
- Check if ID already has prefix (`fileSearchStores/`)
- If yes, use as-is
- If no, add the appropriate prefix
- For documents, construct the full path: `fileSearchStores/{storeId}/documents/{docId}`

**Rationale:** PHP offers a better developer experience by accepting both forms. The full resource names are still used internally and in API requests.

### 4. Metadata Filtering

Two levels of metadata support:
1. **Document-level**: Added during import/upload
2. **Query-level**: Filter expression string (e.g., `"author=Robert Graves"`)

Filter syntax follows [google.aip.dev/160](https://google.aip.dev/160).

### 5. Pagination Pattern

**Match existing Files API** - Explicit pagination, no automatic iteration:

```php
// First page
$response = $client->fileSearchStores()->list(pageSize: 10);
foreach ($response->fileSearchStores as $store) {
    // Process store
}

// Manually fetch next page if needed
if ($response->nextPageToken) {
    $nextPage = $client->fileSearchStores()->list(
        pageSize: 10,
        pageToken: $response->nextPageToken
    );
}
```

Same pattern for:
- `fileSearchStores()->list()`
- `documents()->list()`

**No auto-iterators** - User manages pagination explicitly.

### 7. Error Handling

Operations can fail:
- Check `operation->done` before accessing results
- If `operation->error` is set, operation failed
- `Status` object contains `code`, `message`, `details`
- Document states: `STATE_FAILED` indicates processing failure

## Usage Examples (PHP)

### Upload vs Import Decision Guide

**Use `uploadToFileSearchStore()` when**:
- File is local or temporary
- File is only needed for File Search (not generation)
- Want one-step upload + chunking + indexing
- File will be deleted after 48 hours (temporary File object)
- Simpler API - one method call

**Use `importFile()` when**:
- File is already uploaded via Files API
- File is used in multiple contexts (generation + search)
- Want to reuse existing file metadata
- Need file persistence beyond 48 hours (in Files API)
- Want to separate upload from chunking/indexing
- More flexible - can re-import with different chunking configs

**Key Difference**: `uploadToFileSearchStore` creates a temporary File object (deleted after 48h) while `importFile` references a persistent File API object. The indexed data in File Search store persists indefinitely in both cases.

### Basic File Search Flow
```php
use Gemini;
use Gemini\Data\FileSearch;
use Gemini\Data\Tool;

$client = Gemini::client($apiKey);

// 1. Method: fileSearchStores.create
// Create file search store
$store = $client->fileSearchStores()->create(displayName: 'My Documents');
echo "Created store: {$store->name}\n"; // Output: fileSearchStores/my-documents-abc123

// Extract the store ID from the name for convenience
// $store->name is like "fileSearchStores/my-documents-abc123"
// We can use either the full name or just the ID part
$storeId = basename($store->name); // "my-documents-abc123"

// 2. Method: media.uploadToFileSearchStore
// Upload and import file (returns Operation immediately)
// Note: Can use either full name or short ID
$operation = $client->fileSearchStores($storeId)->uploadToFileSearchStore(
    filePath: 'sample.txt',
    displayName: 'Sample Document'
);

// 3. Poll until processing complete (user's responsibility)
echo "Uploading";
while (!$operation->done) {
    echo ".";
    sleep(seconds: 5);
    // Extract operation ID from operation name (e.g., "fileSearchStores/abc/upload/operations/xyz" -> "xyz")
    $opId = basename($operation->name);
    // Use nested uploadOperations API
    $operation = $client->fileSearchStores($storeId)->uploadOperations($opId)->get();
}
echo "\n";

// 4. Check for errors
if ($operation->error) {
    throw new Exception(message: "Upload failed: {$operation->error->message}");
}

echo "Upload complete!\n";

// 5. Use file search in generation
// Note: Must use full resource name in Tool
$response = $client->generativeModel('gemini-2.5-flash')
    ->withTool(new Tool(
        fileSearch: new FileSearch(
            fileSearchStoreNames: [$store->name] // Use full name here
        )
    ))
    ->generateContent('What is this document about?');

echo $response->text();

// 6. Access citations (grounding metadata)
$candidate = $response->candidates[0];
if (isset($candidate->groundingMetadata)) {
    echo "\nSources:\n";
    foreach ($candidate->groundingMetadata->groundingChunks ?? [] as $chunk) {
        if (isset($chunk->web?->uri)) {
            echo "- {$chunk->web->uri}\n";
        }
    }
}
```

### Alternative: Import Existing File
```php
// First upload file to Files API
$file = $client->files()->upload(
    filename: 'sample.txt',
    displayName: 'Sample File'
);

// Method: fileSearchStores.importFile
// Then import into file search store
$operation = $client->fileSearchStores($storeId)->importFile(
    fileName: $file->name  // Use full file name from Files API
);

// Poll until complete
$opId = basename($operation->name);
while (!$operation->done) {
    sleep(seconds: 5);
    $operation = $client->fileSearchStores($storeId)->operations($opId)->get();
}

if ($operation->error) {
    throw new Exception(message: "Import failed: {$operation->error->message}");
}
```

### With Custom Metadata and Filtering
```php
use Gemini\Data\CustomMetadata;
use Gemini\Data\ChunkingConfig;
use Gemini\Data\WhiteSpaceConfig;

// Import with metadata
$operation = $client->fileSearchStores($storeId)->importFile(
    fileName: 'files/abc-123',
    customMetadata: [
        new CustomMetadata(key: 'author', stringValue: 'Robert Graves'),
        new CustomMetadata(key: 'year', numericValue: 1934),
    ],
    chunkingConfig: new ChunkingConfig(
        whiteSpaceConfig: new WhiteSpaceConfig(
            maxTokensPerChunk: 200,
            maxOverlapTokens: 20
        )
    )
);

// Query with metadata filter
$response = $client->generativeModel('gemini-2.5-flash')
    ->withTool(new Tool(
        fileSearch: new FileSearch(
            fileSearchStoreNames: [$store->name],
            metadataFilter: 'author="Robert Graves"'
        )
    ))
    ->generateContent("Tell me about the book 'I, Claudius'");
```

### Document Management
```php
// Method: fileSearchStores.documents.list
// List documents in store with pagination
$response = $client->fileSearchStores($storeId)->documents()->list(pageSize: 10);
foreach ($response->documents as $doc) {
    echo "{$doc->displayName}: {$doc->state->value} ({$doc->sizeBytes} bytes)\n";
}

// Get next page if available
if ($response->nextPageToken) {
    $nextPage = $client->fileSearchStores($storeId)->documents()->list(
        pageSize: 10,
        pageToken: $response->nextPageToken
    );
}

// Method: fileSearchStores.documents.get
// Get specific document (accepts short ID or full resource name)
$docId = 'doc-123'; // Can also use 'fileSearchStores/my-store/documents/doc-123'
$doc = $client->fileSearchStores($storeId)->documents($docId)->get();

// Method: fileSearchStores.documents.query
// Query document directly with semantic search
$results = $client->fileSearchStores($storeId)->documents($docId)->query(
    query: 'What are the main topics?',
    resultsCount: 5
);

foreach ($results->relevantChunks as $chunk) {
    echo "Score: {$chunk->relevanceScore}\n";
    echo "Text: {$chunk->chunkData}\n\n";
}

// Method: fileSearchStores.documents.delete
// Delete document (force=true to delete chunks too)
$client->fileSearchStores($storeId)->documents($docId)->delete(force: true);

// Fluent chaining also works
$client->fileSearchStores('my-store-123')
    ->documents('my-doc-456')
    ->delete(force: true);

// Operations polling with nested API
$operation = $client->fileSearchStores('my-store-123')
    ->operations('my-op-456')
    ->get();

// Upload operations polling
$uploadOp = $client->fileSearchStores('my-store-123')
    ->uploadOperations('my-upload-op-789')
    ->get();
```

## Testing Strategy

### Unit Tests
- Data object serialization/deserialization
- Request object endpoint generation
- Response object parsing
- Enum values

### Integration Tests (with mocks)
- FileSearchStores CRUD operations
- Document operations
- Operation polling
- Tool integration with generateContent
- Error handling

### Fake Client Tests
```php
use Gemini\Testing\ClientFake;
use Gemini\Responses\FileSearchStores\CreateFileSearchStoreResponse;

$fake = new ClientFake([
    CreateFileSearchStoreResponse::fake(data: [
        'name' => 'fileSearchStores/test-123',
        'displayName' => 'Test Store',
    ]),
]);

$store = $fake->fileSearchStores()->create(displayName: 'Test Store');

expect($store->name)->toBe('fileSearchStores/test-123');

$fake->fileSearchStores()->assertSent(function ($method, $params) {
    return $method === 'create' && $params['displayName'] === 'Test Store';
});
```

## Documentation Updates

### README.md
Add new section after "Cached content":
- File Search Resource
- Basic usage example
- Upload vs. Import workflows
- Chunking configuration
- Metadata and filtering
- Citations
- **Nested operations polling** - Show nested API (`fileSearchStores('store-id')->operations('op-id')->get()`)
- **Upload operations** - Show `uploadOperations()` accessor for upload-specific operations
- Note both operation families: `fileSearchStores.operations.get` and `fileSearchStores.upload.operations.get`

### CLAUDE.md
Add to Architecture section:
- FileSearchStores, Documents, Operations resources
- Operation polling pattern
- File Search tool integration
- Metadata filtering

## Critical Implementation Gotchas

### 1. Operation Endpoint Handling
**Operation resource names follow the same normalization pattern as documents.**

```php
// User calls with short operation ID:
$client->fileSearchStores('abc-123')->operations('xyz')->get();

// SDK normalizes the operation ID to full resource name:
// 'xyz' → 'fileSearchStores/abc-123/operations/xyz'

// That normalized name IS the endpoint:
// GET /v1beta/fileSearchStores/abc-123/operations/xyz

// IMPLEMENTATION in Operations class:
private function normalizeOperationName(string $storeId, string $opId): string
{
    $store = $this->normalizeStoreName($storeId); // 'fileSearchStores/abc-123'

    // If opId already has the full path, use as-is
    if (str_starts_with($opId, "{$store}/operations/")) {
        return $opId;
    }

    // Otherwise, construct the full resource name
    return "{$store}/operations/{$opId}";
}

// Then use this normalized name as the endpoint
$name = $this->normalizeOperationName($this->fileSearchStoreId, $this->operationId);
$request = new GetOperationRequest(name: $name);
```

**Key Point**: Normalize short IDs to full resource names (just like documents), then use the normalized name as the endpoint. No additional path construction after normalization.

### 2. CustomMetadata Validation
Must have exactly one value type (not both, not neither):

```php
// CORRECT
new CustomMetadata(key: 'author', stringValue: 'John');
new CustomMetadata(key: 'year', numericValue: 2024);

// WRONG
new CustomMetadata(key: 'test', stringValue: 'a', numericValue: 1); // ❌ Both set
new CustomMetadata(key: 'test'); // ❌ Neither set
```

Add validation in constructor or provide static factory methods.

### 3. Multipart Upload URL Replacement
UploadToFileSearchStoreRequest must replace base URL:

```php
// Replace /v1beta/ with /upload/v1beta/ in base URL
$baseUrl = str_replace('/v1beta/', '/upload/v1beta/', $baseUrl);
```

This is similar to Files\UploadRequest pattern.

### 4. Int64 String Handling
**API returns numeric counts/sizes as strings (int64 format).** Must cast to int in data objects.

```php
// API Response JSON:
{
    "activeDocumentsCount": "42",  // ← String, not int!
    "sizeBytes": "1048576"          // ← String, not int!
}

// Data Object Implementation:
public static function from(array $attributes): self
{
    return new self(
        // Cast strings to ints in constructor
        activeDocumentsCount: (int) $attributes['activeDocumentsCount'],
        sizeBytes: (int) $attributes['sizeBytes'],
    );
}
```

**Affected fields**:
- `FileSearchStore`: `activeDocumentsCount`, `pendingDocumentsCount`, `failedDocumentsCount`, `sizeBytes`
- `Document`: `sizeBytes`

### 5. Two Different Metadata Filter Formats

**Document.query** - Structured array:
```php
$metadataFilters = [
    new MetadataFilter(
        key: 'author',
        conditions: [new Condition(operation: 'EQUAL', stringValue: 'Graves')]
    )
];
```

**Tool.fileSearch** - String expression:
```php
$fileSearch = new FileSearch(
    fileSearchStoreNames: [$store->name],
    metadataFilter: 'author="Robert Graves"'  // String!
);
```

These are **different** and not interchangeable!

### 6. Operation Union Types
Operation has mutually exclusive fields:
- If `done` is false: neither `error` nor `response` is set
- If `done` is true: exactly one of `error` or `response` is set

Handle appropriately:
```php
if ($operation->done) {
    if ($operation->error) {
        // Handle error
    } elseif ($operation->response) {
        // Handle success
    }
}
```

### 7. RelevantChunk Structure
Based on `RetrievedContext` from grounding-chunk.md. Structure includes:
- `uri`, `title`, `text` (all optional strings)
- `chunkRelevanceScore` (optional float)
- May need adjustment after testing with real API responses

### 8. Tool Serialization Key
The `fileSearch` property serializes to `file_search` (snake_case):

```php
// In Tool::toArray()
if ($this->fileSearch !== null) {
    $data['file_search'] = $this->fileSearch->toArray(); // Note: snake_case key
}
```

This matches the existing pattern for `google_search` and `url_context`.

### 9. Resource Name Normalization
Accept both short IDs and full resource names:
- `'abc-123'` ✅ (normalized to `'fileSearchStores/abc-123'`)
- `'fileSearchStores/abc-123'` ✅ (used as-is)

**Implementation:**
```php
private function normalizeStoreName(string $id): string
{
    if (str_starts_with($id, 'fileSearchStores/')) {
        return $id;
    }
    return "fileSearchStores/{$id}";
}
```

This provides better DX while maintaining compatibility with full resource names returned by the API.

### 10. Document States
Documents go through lifecycle states:
- `STATE_PENDING` - Processing/indexing
- `STATE_ACTIVE` - Ready for queries
- `STATE_FAILED` - Processing failed

Don't query documents until state is `ACTIVE`.

### 11. Force Delete Cascading
Both stores and documents support `force` parameter:
- Store: deletes all documents and chunks
- Document: deletes all chunks
- Without `force`: fails if children exist

Default to `force: false` to prevent accidental data loss.

### 12. Stateful Resource Validation
Resources must validate scope before executing scoped operations:

```php
// In FileSearchStores class
public function get(): FileSearchStore
{
    if ($this->fileSearchStoreId === null) {
        throw new InvalidArgumentException(
            'This operation requires a file search store ID. ' .
            'Use $client->fileSearchStores(\'store-id\')->get()'
        );
    }
    // ... proceed with operation
}
```

**Operations requiring scope:**
- FileSearchStores: `get()`, `delete()`, `uploadToFileSearchStore()`, `importFile()`, `documents()`, `operations()`, `uploadOperations()`
- Documents: `get()`, `delete()`, `query()`
- Operations (scoped): `get()` (requires operation ID)
- UploadOperations (scoped): `get()` (requires operation ID)

**Operations NOT requiring scope:**
- FileSearchStores: `list()`, `create()`
- Documents: `list()`

### 13. Method Naming Convention
Method names match Google API documentation exactly:
- Google API: `fileSearchStores.list` → PHP: `list()`
- Google API: `fileSearchStores.get` → PHP: `get()`
- Google API: `fileSearchStores.documents.query` → PHP: `query()`

This makes the SDK easier to learn by referencing official Google documentation.

## Migration Notes

This is a new feature (not breaking changes):
- No existing code needs updating
- Purely additive API surface
- Tool class gains optional `fileSearch` property
- Follows established patterns

## Design Decisions (Finalized)

1. **✅ Operation polling** - Users poll manually, no automatic polling helper
   ```php
   while (!$operation->done) {
       sleep(seconds: 5);
       $opId = basename($operation->name);
       $operation = $client->fileSearchStores('store-id')->operations($opId)->get();
   }
   ```

2. **✅ Stateful resources** - Resources can be scoped to specific IDs for fluent API
   ```php
   // Scoped to a specific store
   $client->fileSearchStores('abc-123')->get();
   $client->fileSearchStores('abc-123')->documents()->list();
   $client->fileSearchStores('abc-123')->operations('op-id')->get();
   $client->fileSearchStores('abc-123')->uploadOperations('up-id')->get();

   // Not scoped - for global operations
   $client->fileSearchStores()->list();
   $client->fileSearchStores()->create(displayName: 'New Store');
   ```

3. **✅ Pagination** - Match existing Files API: explicit pagination with `pageToken`, no auto-iterators
   ```php
   $response = $client->fileSearchStores()->list(pageSize: 10, pageToken: $token);
   ```

4. **✅ Name normalization** - Accept both short IDs and full resource names
   ```php
   // Both work - normalization happens internally
   $client->fileSearchStores('abc-123')->get();
   $client->fileSearchStores('fileSearchStores/abc-123')->get();
   ```

5. **✅ Operation endpoint** - Special case: operation name IS the endpoint (no path construction)
   ```php
   // The name 'fileSearchStores/abc/operations/xyz' is used directly as endpoint
   // Supports both operation families:
   // - fileSearchStores/*/operations/* (general)
   // - fileSearchStores/*/upload/operations/* (upload)
   ```

6. **✅ Method naming** - Match Google API documentation exactly
   ```php
   // Methods named after Google API methods:
   // fileSearchStores.list, fileSearchStores.get, fileSearchStores.documents.query, etc.
   ```

7. **✅ Error handling** - Throw `InvalidArgumentException` when scoped methods called without required ID
   ```php
   // This throws an exception - no store ID provided
   $client->fileSearchStores()->get(); // ❌

   // Correct usage with named parameter
   $client->fileSearchStores('abc-123')->get(); // ✅
   ```

8. **Future consideration** - Streaming uploads for very large files (not in initial implementation)

## Success Criteria

### Functionality
- [ ] All data objects implement `Arrayable` with proper serialization
- [ ] All requests properly construct endpoints and bodies
- [ ] All responses properly parse API data
- [ ] **Stateful resources** - FileSearchStores, Documents, and Operations can be scoped to specific IDs
- [ ] **Name normalization** - Accept both short IDs and full resource names
- [ ] **Scope validation** - Throw `InvalidArgumentException` when required IDs are missing
- [ ] FileSearchStores resource fully functional
- [ ] Documents resource fully functional
- [ ] **Nested operations** - Operations and UploadOperations resources scoped under FileSearchStores
- [ ] Operations polling works correctly (nested API)
- [ ] Both operation families supported (general and upload operations)
- [ ] Tool integration works with generateContent
- [ ] Metadata filtering works (both structured for queries and string for tools)
- [ ] Pagination works correctly (matching Files API pattern)
- [ ] Multipart upload works (similar to Files\UploadRequest)
- [ ] Operation name used directly as endpoint (special case)
- [ ] **Method naming** - All methods match Google API documentation naming

### Code Quality
- [ ] Comprehensive test coverage (>80%)
- [ ] Fake client supports all new resources with assertions
- [ ] Follows existing SDK patterns and conventions
- [ ] Type-safe with PHPStan level compliance
- [ ] Code style matches (passes `composer lint`)
- [ ] All contracts defined for resources
- [ ] Proper error handling (Operation errors, failed documents)

### Documentation
- [ ] README updated with File Search examples
- [ ] Examples show both upload and import workflows
- [ ] Examples show operation polling pattern
- [ ] Examples show tool integration with generateContent
- [ ] Examples show metadata filtering and citations
- [ ] CLAUDE.md updated with architecture details
- [ ] API limitations documented (file size, rate limits, supported models)

## Key Architectural Features

This implementation plan includes several architectural features:

### 1. Stateful Resource Pattern
Resources can be scoped to specific IDs for cleaner, more fluent API:
```php
$client->fileSearchStores('abc-123')->get();
$client->fileSearchStores('abc-123')->uploadToFileSearchStore(filePath: 'file.txt');
$client->fileSearchStores('abc-123')->documents('doc-456')->get();
```

### 2. Name Normalization
Accepts both short IDs and full resource names:
- `'abc-123'` is automatically normalized to `'fileSearchStores/abc-123'`
- `'fileSearchStores/abc-123'` works as-is
- Provides better developer experience while maintaining API compatibility

### 3. Consolidated Folder Structure
All FileSearchStore-related code in one place:
- `src/Requests/FileSearchStores/` (includes Documents and Operations requests)
- `src/Responses/FileSearchStores/` (includes Documents and Operations responses)
- `src/Resources/FileSearchStores/` (includes FileSearchStores, Documents, Operations, and UploadOperations resources)
- Better organization and discoverability
- All resources use `Gemini\Resources\FileSearchStores` namespace

### 4. Method Naming Alignment
Method names explicitly match Google API documentation:
- Comments reference official API methods (e.g., `// Method: fileSearchStores.list`)
- Makes SDK easier to learn by cross-referencing Google's docs
- Clear mapping between SDK methods and API endpoints

### 5. Enhanced Error Handling
Explicit validation for scoped operations:
- Throws `InvalidArgumentException` with helpful messages when scope is missing
- Clear distinction between global operations (list, create) and scoped operations (get, delete)

### 6. Nested Operations Resources
Operations are first-class nested resources under FileSearchStores, mirroring Documents:
- `operations(?string $operationId = null)` - General operations (fileSearchStores.operations.get)
- `uploadOperations(?string $operationId = null)` - Upload operations (fileSearchStores.upload.operations.get)
- Both operation families supported per Google's API spec

### Implementation Benefits
✅ **Cleaner API** - Less repetition, more intuitive chaining
✅ **Better DX** - Accept flexible input formats, validate early with clear errors
✅ **Easier to learn** - Direct mapping to Google API documentation
✅ **Well-organized** - Related code grouped together
✅ **Type-safe** - Maintain strong typing and PHPStan compliance

## Timeline Estimate

- Phase 1 (Data Objects): 4-6 hours
- Phase 2 (Tool Integration): 2 hours
- Phase 3 (FileSearchStores): 6-8 hours
- Phase 4 (Documents): 4-6 hours
- Phase 5 (Operations): 4-5 hours
- Phase 6 (Testing Support): 4-6 hours
- Phase 7 (Documentation): 3-4 hours

**Total: ~31-41 hours** for complete implementation with tests and documentation.
