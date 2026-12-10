<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

use DateTime;

/**
 * A newly created example document import job. The file must be uploaded to the upload URL
 * before it expires; processing starts automatically once the upload is detected.
 */
class ExampleDocumentImport
{
    /** @var string Unique ID assigned to the import job. */
    public $jobId;

    /** @var string URL to upload the file to. */
    public $uploadUrl;

    /** @var DateTime|null Timestamp after which the upload URL is no longer valid. */
    public $expiresAt;

    public function __construct(string $jobId, string $uploadUrl, ?DateTime $expiresAt = null)
    {
        $this->jobId = $jobId;
        $this->uploadUrl = $uploadUrl;
        $this->expiresAt = $expiresAt;
    }

    /**
     * @throws InvalidContentException If a required field is missing or invalid.
     */
    public static function fromJson(array $json): ExampleDocumentImport
    {
        return ParsingUtils::guard(function () use ($json): ExampleDocumentImport {
            return new ExampleDocumentImport(
                $json['job_id'],
                $json['upload_url'],
                ParsingUtils::parseOptionalTimestamp($json['expires_at'] ?? null)
            );
        });
    }

    /**
     * @throws InvalidContentException
     */
    public static function parse(string $content): ExampleDocumentImport
    {
        return self::fromJson(ParsingUtils::decodeJson($content));
    }

    public function __toString(): string
    {
        return "ExampleDocumentImport ({$this->jobId})";
    }
}
