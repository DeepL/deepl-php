<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * Value of the TranslateTextOptions::CUSTOMIZATIONS option: the glossaries, style rule, custom instructions,
 * translation memories and example documents to apply to a text translation. Only the fields that are set are
 * sent. Field limits are checked by the API, not by the library.
 * @see TranslateTextOptions::CUSTOMIZATIONS
 */
class TranslationCustomizations
{
    /**
     * @var array|null Up to 5 glossaries; each element a glossary ID, a GlossaryInfo or a MultilingualGlossaryInfo.
     */
    public $glossaryIds;

    /** @var string|StyleRuleInfo|null Style rule ID or StyleRuleInfo as returned by getAllStyleRules. */
    public $styleRule;

    /** @var string[]|null Up to 10 custom instructions, each up to 300 characters. */
    public $customInstructions;

    /**
     * @var TranslationMemoryCustomization[]|null Up to 5 translation memories; the API applies the best match
     * across all of them.
     */
    public $translationMemories;

    /**
     * @var array|null Example documents; each element an example document ID or an ExampleDocumentInfo.
     */
    public $exampleDocumentIds;

    /**
     * @var string|null What happens to a text when a glossary in glossaryIds has no dictionary for its
     * language pair, see OnNoMatch. Any string is sent as given.
     * @see OnNoMatch
     */
    public $onNoMatch;

    /**
     * @param array|null $glossaryIds Glossary IDs, GlossaryInfos or MultilingualGlossaryInfos.
     * @param string|StyleRuleInfo|null $styleRule Style rule ID or StyleRuleInfo.
     * @param string[]|null $customInstructions Custom instructions.
     * @param TranslationMemoryCustomization[]|null $translationMemories Translation memories.
     * @param array|null $exampleDocumentIds Example document IDs or ExampleDocumentInfos.
     * @param string|null $onNoMatch See OnNoMatch.
     */
    public function __construct(
        ?array $glossaryIds = null,
        $styleRule = null,
        ?array $customInstructions = null,
        ?array $translationMemories = null,
        ?array $exampleDocumentIds = null,
        ?string $onNoMatch = null
    ) {
        $this->glossaryIds = $glossaryIds;
        $this->styleRule = $styleRule;
        $this->customInstructions = $customInstructions;
        $this->translationMemories = $translationMemories;
        $this->exampleDocumentIds = $exampleDocumentIds;
        $this->onNoMatch = $onNoMatch;
    }
}
