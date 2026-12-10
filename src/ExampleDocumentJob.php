<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

use DateTime;

/**
 * Status of an example document import job.
 */
class ExampleDocumentJob
{
    /** @var string Unique ID assigned to the job. */
    public $jobId;

    /** @var string Operation the job performs, 'import'. */
    public $operation;

    /** @var string Product the job belongs to, 'example_document'. */
    public $product;

    /** @var ExampleDocumentJobResult[] Results of the job; the API returns exactly one. */
    public $results;

    /** @var DateTime|null Timestamp when the job was created, or null if not provided. */
    public $creationTime;

    /** @var DateTime|null Timestamp when the job was last updated, or null if not provided. */
    public $updatedTime;

    /** @var string|null Display name the import assigns to the new example document. */
    public $displayName;

    /** @var string|null MIME type declared for the file; an empty string if none was declared. */
    public $sourceContentType;

    /** @var int|null Size in bytes declared for the file. */
    public $sourceContentLength;

    public function __construct(
        string $jobId,
        string $operation,
        string $product,
        array $results,
        ?DateTime $creationTime = null,
        ?DateTime $updatedTime = null,
        ?string $displayName = null,
        ?string $sourceContentType = null,
        ?int $sourceContentLength = null
    ) {
        $this->jobId = $jobId;
        $this->operation = $operation;
        $this->product = $product;
        $this->results = $results;
        $this->creationTime = $creationTime;
        $this->updatedTime = $updatedTime;
        $this->displayName = $displayName;
        $this->sourceContentType = $sourceContentType;
        $this->sourceContentLength = $sourceContentLength;
    }

    /**
     * @param string|ExampleDocumentJob $job Job ID or ExampleDocumentJob.
     * @throws \InvalidArgumentException If the ID is empty.
     */
    public static function getJobId($job): string
    {
        $jobId = is_string($job) ? $job : ($job->jobId ?? null);
        if (!is_string($jobId) || $jobId === '') {
            throw new \InvalidArgumentException('jobId must be a non-empty string');
        }
        return $jobId;
    }

    /**
     * @throws InvalidContentException If a required field is missing or invalid.
     */
    public static function fromJson(array $json): ExampleDocumentJob
    {
        return ParsingUtils::guard(function () use ($json): ExampleDocumentJob {
            $results = [];
            foreach ($json['results'] ?? [] as $result) {
                $results[] = ExampleDocumentJobResult::fromJson($result);
            }

            return new ExampleDocumentJob(
                $json['job_id'],
                $json['operation'] ?? '',
                $json['product'] ?? 'example_document',
                $results,
                ParsingUtils::parseOptionalTimestamp($json['creation_time'] ?? null),
                ParsingUtils::parseOptionalTimestamp($json['updated_time'] ?? null),
                $json['parameters']['display_name'] ?? null,
                $json['source_file']['content_type'] ?? null,
                $json['source_file']['content_length'] ?? null
            );
        });
    }

    /**
     * @throws InvalidContentException
     */
    public static function parse(string $content): ExampleDocumentJob
    {
        return self::fromJson(ParsingUtils::decodeJson($content));
    }

    /**
     * @return ExampleDocumentJobResult|null The single result of the job, or null if the API
     * returned none.
     */
    public function result(): ?ExampleDocumentJobResult
    {
        return count($this->results) > 0 ? $this->results[0] : null;
    }

    /**
     * @return string|null The status of the job, or null if the API returned no result.
     * @see ExampleDocumentJobResult for the possible status values.
     */
    public function status(): ?string
    {
        $result = $this->result();
        return $result === null ? null : $result->status;
    }

    /**
     * @return string|null The ID of the example document created by a completed import, otherwise null.
     */
    public function exampleDocumentId(): ?string
    {
        $result = $this->result();
        return $result === null ? null : $result->exampleDocumentId;
    }

    /**
     * @return bool True if the job completed successfully, otherwise false. A failed or expired job
     * is not done; check ok() for those.
     */
    public function done(): bool
    {
        $result = $this->result();
        return $result !== null && $result->done();
    }

    /**
     * @return bool False if the job failed or expired, otherwise true.
     * Note that while the job is in progress, this returns true.
     */
    public function ok(): bool
    {
        $result = $this->result();
        return $result === null || $result->ok();
    }

    public function __toString(): string
    {
        return "ExampleDocumentJob ({$this->jobId})";
    }
}
