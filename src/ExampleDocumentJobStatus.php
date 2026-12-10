<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * Values of ExampleDocumentJobResult::$status. The API may add further values, which
 * ExampleDocumentJobResult keeps as plain strings.
 * @see ExampleDocumentJobResult::$status
 */
class ExampleDocumentJobStatus
{
    /** The job is waiting for the caller to upload the file. */
    public const AWAITING_INPUT = 'awaiting_input';

    /** The job is being processed. */
    public const PROCESSING = 'processing';

    /** The job completed successfully. */
    public const COMPLETED = 'completed';

    /** The job failed. */
    public const FAILED = 'failed';

    /** The job expired before it was completed. */
    public const EXPIRED = 'expired';
}
