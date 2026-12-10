<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

use DateTime;
use DateTimeZone;

/**
 * Admin language pair usage analytics report for a date range.
 */
class LanguagePairUsageReport
{
    /**
     * @var string[] Dimensions the usage is grouped by, as returned by the API, for example ["key"]. Empty if the
     * request had no groupBy.
     */
    public $groupBy;

    /** @var string|null Aggregation used for the report, as returned by the API, for example "day". */
    public $aggregateBy;

    /** @var DateTime|null Start of the report period. */
    public $startDate;

    /** @var DateTime|null End of the report period. */
    public $endDate;

    /** @var int|null Page number to request the next page, or null if this is the last page. */
    public $nextPage;

    /**
     * @var LanguagePairUsage[] Usage entries per language pair. Empty for accounts without language pair-level
     * data.
     */
    public $languagePairUsages;

    public function __construct(
        array $groupBy,
        ?string $aggregateBy,
        ?DateTime $startDate,
        ?DateTime $endDate,
        ?int $nextPage,
        array $languagePairUsages
    ) {
        $this->groupBy = $groupBy;
        $this->aggregateBy = $aggregateBy;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->nextPage = $nextPage;
        $this->languagePairUsages = $languagePairUsages;
    }

    public static function fromJson(array $json): LanguagePairUsageReport
    {
        $report = is_array($json['language_pair_usage_report'] ?? null) ? $json['language_pair_usage_report'] : [];
        $groupBy = is_array($report['group_by'] ?? null)
            ? array_values(array_filter($report['group_by'], 'is_string'))
            : [];
        return new LanguagePairUsageReport(
            $groupBy,
            is_string($report['aggregate_by'] ?? null) ? $report['aggregate_by'] : null,
            ParsingUtils::parseOptionalTimestamp($report['start_date'] ?? null, new DateTimeZone('UTC')),
            ParsingUtils::parseOptionalTimestamp($report['end_date'] ?? null, new DateTimeZone('UTC')),
            is_numeric($report['next_page'] ?? null) ? (int)$report['next_page'] : null,
            ParsingUtils::mapObjects($report['language_pair_usages'] ?? null, [LanguagePairUsage::class, 'fromJson'])
        );
    }
}
