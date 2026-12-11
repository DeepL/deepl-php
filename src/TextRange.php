<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * A half-open range [start, end) of Unicode code points in the translated text. Use mb_substr() rather than
 * substr() to extract it, as substr() counts bytes.
 * @see TranslationMemoryMatch::$textRanges
 */
class TextRange
{
    /** @var int Code point offset of the first character of the range. */
    public $start;

    /** @var int Code point offset just after the last character of the range. */
    public $end;

    public function __construct(int $start, int $end)
    {
        $this->start = $start;
        $this->end = $end;
    }
}
