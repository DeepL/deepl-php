<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

use DateTime;

/**
 * Information about an example document. Only fully imported documents exist; their content
 * cannot be retrieved.
 */
class ExampleDocumentInfo
{
    /** @var string Unique ID assigned to the example document. */
    public $exampleDocumentId;

    /** @var string Name of the example document. */
    public $name;

    /**
     * @var string Language code of the language the document is written in, detected during import. The
     * document applies to translations into this language.
     */
    public $sourceLanguage;

    /** @var DateTime|null Timestamp when the example document was created, or null if not provided. */
    public $creationTime;

    public function __construct(
        string $exampleDocumentId,
        string $name,
        string $sourceLanguage,
        ?DateTime $creationTime = null
    ) {
        $this->exampleDocumentId = $exampleDocumentId;
        $this->name = $name;
        $this->sourceLanguage = $sourceLanguage;
        $this->creationTime = $creationTime;
    }

    /**
     * @param string|ExampleDocumentInfo $exampleDocument Example document ID or ExampleDocumentInfo.
     * @throws \InvalidArgumentException If the ID is empty.
     */
    public static function getExampleDocumentId($exampleDocument): string
    {
        $exampleDocumentId = is_string($exampleDocument)
            ? $exampleDocument
            : ($exampleDocument->exampleDocumentId ?? null);
        if (!is_string($exampleDocumentId) || $exampleDocumentId === '') {
            throw new \InvalidArgumentException('exampleDocumentId must be a non-empty string');
        }
        return $exampleDocumentId;
    }

    /**
     * @throws InvalidContentException If a required field is missing or invalid.
     */
    public static function fromJson(array $json): ExampleDocumentInfo
    {
        return ParsingUtils::guard(function () use ($json): ExampleDocumentInfo {
            return new ExampleDocumentInfo(
                $json['example_document_id'],
                $json['name'],
                $json['source_language'],
                ParsingUtils::parseOptionalTimestamp($json['creation_time'] ?? null)
            );
        });
    }

    /**
     * @throws InvalidContentException
     */
    public static function parse(string $content): ExampleDocumentInfo
    {
        return self::fromJson(ParsingUtils::decodeJson($content));
    }

    /**
     * @return ExampleDocumentInfo[]
     * @throws InvalidContentException
     */
    public static function parseList(string $content): array
    {
        $decoded = ParsingUtils::decodeJson($content);

        return ParsingUtils::guard(function () use ($decoded): array {
            $result = [];
            foreach ($decoded['example_documents'] ?? [] as $object) {
                $result[] = self::fromJson($object);
            }
            return $result;
        });
    }

    public function __toString(): string
    {
        return "ExampleDocument \"{$this->name}\" ({$this->exampleDocumentId})";
    }
}
