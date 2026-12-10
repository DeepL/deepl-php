<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * Values for TranslationCustomizations::$onNoMatch: what happens to a text when a glossary in
 * TranslationCustomizations::$glossaryIds has no dictionary for its language pair. Affects glossaries only.
 * The option also accepts other strings, sent as given.
 * @see TranslationCustomizations
 */
class OnNoMatch
{
    /** The request is rejected; this is the API default. */
    public const FAIL = 'fail';

    /** The text is translated without that glossary. */
    public const SKIP = 'skip';
}
