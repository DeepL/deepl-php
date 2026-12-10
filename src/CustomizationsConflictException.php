<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * Thrown by DeepLClient::translateText() before any request is sent, when TranslateTextOptions::CUSTOMIZATIONS
 * is set together with GLOSSARY, GLOSSARY_IDS, STYLE_RULE, STYLE_PROFILE, TRANSLATION_MEMORY,
 * TRANSLATION_MEMORY_THRESHOLD or CUSTOM_INSTRUCTIONS. The message names the conflicting option.
 */
class CustomizationsConflictException extends \InvalidArgumentException
{
}
