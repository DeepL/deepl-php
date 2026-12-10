<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

use DateTime;
use DateTimeZone;

/**
 * Usage of a single language pair.
 */
class LanguagePairUsage
{
    /** @var string Source language code. */
    public $sourceLanguage;

    /** @var string Target language code. */
    public $targetLanguage;

    /**
     * @var string|null Masked API key, present when grouped by key. "-" for keys no longer on the account.
     */
    public $apiKey;

    /**
     * @var string|null Label of the API key, present when grouped by key. "unknown" for keys no longer on the
     * account.
     */
    public $apiKeyLabel;

    /** @var DateTime|null Day of the usage, present when aggregated by day. */
    public $usageDate;

    /** @var AdminUsageBreakdown Usage of the language pair. */
    public $usage;

    public function __construct(
        string $sourceLanguage,
        string $targetLanguage,
        ?string $apiKey,
        ?string $apiKeyLabel,
        ?DateTime $usageDate,
        AdminUsageBreakdown $usage
    ) {
        $this->sourceLanguage = $sourceLanguage;
        $this->targetLanguage = $targetLanguage;
        $this->apiKey = $apiKey;
        $this->apiKeyLabel = $apiKeyLabel;
        $this->usageDate = $usageDate;
        $this->usage = $usage;
    }

    public static function fromJson(array $json): LanguagePairUsage
    {
        return new LanguagePairUsage(
            is_string($json['source_language'] ?? null) ? $json['source_language'] : '',
            is_string($json['target_language'] ?? null) ? $json['target_language'] : '',
            is_string($json['api_key'] ?? null) ? $json['api_key'] : null,
            is_string($json['api_key_label'] ?? null) ? $json['api_key_label'] : null,
            ParsingUtils::parseOptionalTimestamp($json['usage_date'] ?? null, new DateTimeZone('UTC')),
            AdminUsageBreakdown::fromJson(ParsingUtils::objectOrNull($json['usage'] ?? null))
        );
    }
}
