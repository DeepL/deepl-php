<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * A translation memory entry of TranslationCustomizations::$translationMemories.
 */
class TranslationMemoryCustomization
{
    /**
     * @var string|TranslationMemoryInfo Translation memory ID, or a TranslationMemoryInfo as returned by
     * listTranslationMemories.
     */
    public $translationMemory;

    /**
     * @var int|null Minimum matching percentage for translation memory matches, or null to use the API default.
     * One threshold applies to all translation memories of a request: set it on the first entry or give every
     * entry the same value.
     */
    public $threshold;

    /**
     * @param string|TranslationMemoryInfo $translationMemory Translation memory ID or TranslationMemoryInfo.
     * @param int|null $threshold Minimum matching percentage, or null to use the API default.
     */
    public function __construct($translationMemory, ?int $threshold = null)
    {
        $this->translationMemory = $translationMemory;
        $this->threshold = $threshold;
    }
}
