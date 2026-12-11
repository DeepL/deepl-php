<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * A translation memory segment used in the translation of a text. Every field is null if the response did not
 * include it.
 * @see TextResultCustomizations::$translationMemoryMatches
 * @see TranslateTextOptions::SHOW_TRANSLATION_MEMORY_MATCHES
 */
class TranslationMemoryMatch
{
    /** @var string|null ID of the translation memory that holds the segment. */
    public $translationMemoryId;

    /** @var string|null ID of the matched segment in the translation memory. */
    public $segmentId;

    /** @var float|null How closely the segment matched the source text, up to 100. */
    public $matchScore;

    /**
     * @var TextRange[]|null The parts of the translated text that come from the segment. Not returned when the
     * request sets TAG_HANDLING.
     */
    public $textRanges;

    public function __construct(
        ?string $translationMemoryId,
        ?string $segmentId,
        ?float $matchScore,
        ?array $textRanges
    ) {
        $this->translationMemoryId = $translationMemoryId;
        $this->segmentId = $segmentId;
        $this->matchScore = $matchScore;
        $this->textRanges = $textRanges;
    }

    /**
     * Parses one entry of translation_memory_matches; missing or mistyped keys become null and text ranges
     * without integer start and end are dropped.
     * @param mixed $json
     */
    public static function fromJson($json): TranslationMemoryMatch
    {
        $json = is_array($json) ? $json : [];
        $id = $json['translation_memory_id'] ?? null;
        $segmentId = $json['segment_id'] ?? null;
        $score = $json['match_score'] ?? null;
        $ranges = $json['text_ranges'] ?? null;
        if (is_array($ranges)) {
            $ranges = array_values(array_filter(array_map(function ($range): ?TextRange {
                $start = is_array($range) ? ($range['start'] ?? null) : null;
                $end = is_array($range) ? ($range['end'] ?? null) : null;
                return is_int($start) && is_int($end) ? new TextRange($start, $end) : null;
            }, $ranges)));
        } else {
            $ranges = null;
        }
        return new TranslationMemoryMatch(
            is_string($id) ? $id : null,
            is_string($segmentId) ? $segmentId : null,
            is_int($score) || is_float($score) ? (float)$score : null,
            $ranges
        );
    }
}
