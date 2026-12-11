<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * The customizations applied to one translated text, as returned with a TextResult. Every field is null if
 * the response did not include it.
 * @see TextResult::$customizations
 */
class TextResultCustomizations
{
    /**
     * @var string[]|null IDs of the glossaries applied to this text; empty if every glossary was skipped.
     * Returned when the request sets TranslationCustomizations::$onNoMatch together with a glossary.
     */
    public $glossaryIds;

    /**
     * @var SkippedTranslationMemory[]|null Translation memories of the request not used for this text.
     * Returned when the request lists several translation memories.
     */
    public $skippedTranslationMemories;

    /** @var bool|null True if the translation memories were too large to search in full. */
    public $translationMemorySearchCapped;

    /**
     * @var TranslationMemoryMatch[]|null Translation memory segments used in the translation of this text; empty
     * if none was used. Returned when the request sets TranslateTextOptions::SHOW_TRANSLATION_MEMORY_MATCHES.
     */
    public $translationMemoryMatches;

    public function __construct(
        ?array $glossaryIds,
        ?array $skippedTranslationMemories,
        ?bool $translationMemorySearchCapped,
        ?array $translationMemoryMatches = null
    ) {
        $this->glossaryIds = $glossaryIds;
        $this->skippedTranslationMemories = $skippedTranslationMemories;
        $this->translationMemorySearchCapped = $translationMemorySearchCapped;
        $this->translationMemoryMatches = $translationMemoryMatches;
    }

    /**
     * Parses the customizations object of a translation; missing or null keys become null.
     * @param mixed $json
     */
    public static function fromJson($json): ?TextResultCustomizations
    {
        if (!is_array($json)) {
            return null;
        }
        $glossaryIds = $json['glossary_ids'] ?? null;
        $skipped = $json['skipped_translation_memories'] ?? null;
        $capped = $json['translation_memory_search_capped'] ?? null;
        $matches = $json['translation_memory_matches'] ?? null;
        return new TextResultCustomizations(
            is_array($glossaryIds) ? array_values(array_filter($glossaryIds, 'is_string')) : null,
            is_array($skipped) ? array_values(array_map(function ($entry): SkippedTranslationMemory {
                $id = is_array($entry) ? ($entry['translation_memory_id'] ?? null) : null;
                $reason = is_array($entry) ? ($entry['reason'] ?? null) : null;
                return new SkippedTranslationMemory(
                    is_string($id) ? $id : null,
                    is_string($reason) ? $reason : null
                );
            }, $skipped)) : null,
            is_bool($capped) ? $capped : null,
            is_array($matches) ? array_values(array_map([TranslationMemoryMatch::class, 'fromJson'], $matches)) : null
        );
    }
}
