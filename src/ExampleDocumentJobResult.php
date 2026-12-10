<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * The outcome of an example document import job.
 */
class ExampleDocumentJobResult
{
    /** The job is waiting for the caller to upload the file. */
    public const STATUS_AWAITING_INPUT = ExampleDocumentJobStatus::AWAITING_INPUT;

    /** The job is being processed. */
    public const STATUS_PROCESSING = ExampleDocumentJobStatus::PROCESSING;

    /** The job completed successfully. */
    public const STATUS_COMPLETED = ExampleDocumentJobStatus::COMPLETED;

    /** The job failed. */
    public const STATUS_FAILED = ExampleDocumentJobStatus::FAILED;

    /** The job expired before it was completed. */
    public const STATUS_EXPIRED = ExampleDocumentJobStatus::EXPIRED;

    /**
     * @var string The job status, one of the ExampleDocumentJobStatus constants. A value the API
     * adds later is kept as a plain string.
     */
    public $status;

    /** @var string|null Action the caller must take, set while the job is waiting on the caller. */
    public $requiredAction;

    /** @var string|null Error description, set when the job failed. */
    public $errorMessage;

    /** @var string|null ID of the example document created by a completed import. */
    public $exampleDocumentId;

    /**
     * @var int|null Number of passages of the document that were not stored, set on completed jobs. A
     * non-zero value does not mean the import failed.
     */
    public $skippedChunkCount;

    public function __construct(
        string $status,
        ?string $requiredAction = null,
        ?string $errorMessage = null,
        ?string $exampleDocumentId = null,
        ?int $skippedChunkCount = null
    ) {
        $this->status = $status;
        $this->requiredAction = $requiredAction;
        $this->errorMessage = $errorMessage;
        $this->exampleDocumentId = $exampleDocumentId;
        $this->skippedChunkCount = $skippedChunkCount;
    }

    public static function fromJson(array $json): ExampleDocumentJobResult
    {
        return new ExampleDocumentJobResult(
            $json['status'] ?? '',
            $json['status_metadata']['required_action'] ?? null,
            $json['error']['message'] ?? null,
            $json['example_document_id'] ?? null,
            $json['skipped_chunk_count'] ?? null
        );
    }

    /**
     * @return bool True if the job completed successfully, otherwise false. A failed or expired job
     * is not done; check ok() for those.
     */
    public function done(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * @return bool False if the job failed or expired, otherwise true.
     * Note that while the job is in progress, this returns true.
     */
    public function ok(): bool
    {
        return !in_array($this->status, [self::STATUS_FAILED, self::STATUS_EXPIRED], true);
    }

    public function __toString(): string
    {
        return "ExampleDocumentJobResult ({$this->status})";
    }
}
