<?php

declare(strict_types=1);

namespace Gemini\Enums;

/**
 * States for the lifecycle of a Document.
 *
 * @see https://ai.google.dev/api/file-search/documents#State
 */
enum DocumentState: string
{
    /**
     * The default value. This value is used if the state is omitted.
     */
    case STATE_UNSPECIFIED = 'STATE_UNSPECIFIED';

    /**
     * Some Chunks of the Document are being processed (embedding and vector storage).
     */
    case STATE_PENDING = 'STATE_PENDING';

    /**
     * All Chunks of the Document are processed and available for querying.
     */
    case STATE_ACTIVE = 'STATE_ACTIVE';

    /**
     * Some Chunks of the Document failed processing.
     */
    case STATE_FAILED = 'STATE_FAILED';
}
