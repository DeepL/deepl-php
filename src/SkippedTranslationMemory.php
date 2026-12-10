<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * A translation memory of the request that was not used for a text.
 * @see TextResultCustomizations::$skippedTranslationMemories
 */
class SkippedTranslationMemory
{
    /** @var string|null ID of the skipped translation memory, or null if the response did not include it. */
    public $translationMemoryId;

    /**
     * @var string|null Why it was skipped, for example 'not_found' or 'language_pair_not_supported', or null if
     * the response did not include it.
     */
    public $reason;

    public function __construct(?string $translationMemoryId, ?string $reason)
    {
        $this->translationMemoryId = $translationMemoryId;
        $this->reason = $reason;
    }
}
