<?php

declare(strict_types=1);

namespace Gemini\Contracts\Resources;

use Gemini\Data\Operation;

/**
 * Contract for operation polling resources.
 *
 * Implemented by both Operations (general) and UploadOperations (upload-specific).
 */
interface OperationsContract
{
    /**
     * Get the current state of an operation.
     * Requires the resource to be scoped to an operation ID.
     */
    public function get(): Operation;
}
