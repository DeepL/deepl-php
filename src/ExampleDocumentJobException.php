<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * Exception thrown if an error occurs in importExampleDocumentFromFilepath(). The previous exception is the
 * cause; if it is a DeepLException, its httpStatusCode and shouldRetry are copied.
 * @see DeepLClient::importExampleDocumentFromFilepath()
 */
class ExampleDocumentJobException extends DeepLException
{
    /**
     * ID of the import job, set as soon as the job was created; null if the failure occurred before.
     * @var string|null
     */
    public $jobId;

    /**
     * The last job status the helper fetched; null if the failure occurred before the first status check.
     * @var ExampleDocumentJob|null
     */
    public $job;

    public function __construct(
        $message = "",
        $code = 0,
        $previous = null,
        ?string $jobId = null,
        ?ExampleDocumentJob $job = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->jobId = $jobId;
        $this->job = $job;
    }
}
