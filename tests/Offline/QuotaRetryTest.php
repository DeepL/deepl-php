<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL\Offline;

use DeepL\AuthorizationException;
use DeepL\ExampleDocumentJobException;
use DeepL\QuotaExceededException;
use DeepL\RealApi\QuotaRetry;
use PHPUnit\Framework\TestCase;

/** Checks the real-API suite's retry on HTTP 456 without sending requests or waiting. */
class QuotaRetryTest extends TestCase
{
    /** @var float[] */
    private $delays = [];

    private function recordDelay(): callable
    {
        return function (float $seconds): void {
            $this->delays[] = $seconds;
        };
    }

    public function testRetriesUntilTheQuotaIsAvailableAndCleansUpOnce(): void
    {
        $calls = 0;
        $cleanUps = 0;
        $result = QuotaRetry::run(
            function () use (&$calls, &$cleanUps) {
                $this->assertSame($calls === 0 ? 0 : 1, $cleanUps);
                if (++$calls < 3) {
                    throw new QuotaExceededException('Quota exceeded');
                }
                return 'created';
            },
            function () use (&$cleanUps) {
                $cleanUps++;
                throw new \RuntimeException('a failed cleanup is ignored');
            },
            QuotaRetry::LIMIT,
            $this->recordDelay()
        );
        $this->assertSame(['created', 3, 1], [$result, $calls, $cleanUps]);
        $this->assertCount(2, $this->delays);
        foreach ($this->delays as $delay) {
            $this->assertGreaterThanOrEqual(10, $delay);
            $this->assertLessThanOrEqual(30, $delay);
        }
    }

    public function testRetriesAnExampleDocumentImportThatCreatedNoJob(): void
    {
        $calls = 0;
        QuotaRetry::run(function () use (&$calls) {
            if (++$calls < 2) {
                throw new ExampleDocumentJobException('failed', 0, new QuotaExceededException('Quota exceeded'));
            }
        }, null, QuotaRetry::LIMIT, $this->recordDelay());
        $this->assertSame(2, $calls);
    }

    public function testGivesUpWhenTheQuotaStaysExceeded(): void
    {
        $calls = 0;
        try {
            QuotaRetry::run(function () use (&$calls) {
                $calls++;
                throw new QuotaExceededException('Quota exceeded');
            }, null, QuotaRetry::LIMIT, $this->recordDelay());
            $this->fail('expected an exception');
        } catch (\RuntimeException $exception) {
            $this->assertInstanceOf(QuotaExceededException::class, $exception->getPrevious());
            $this->assertStringContainsString('quota as exceeded', $exception->getMessage());
        }
        $this->assertCount($calls - 1, $this->delays);
        $waited = array_sum($this->delays);
        $this->assertGreaterThan(150, $waited);
        $this->assertLessThanOrEqual(180, $waited);
    }

    public function testDoesNotRetryOtherErrors(): void
    {
        $errors = [
            new AuthorizationException('Forbidden'),
            new ExampleDocumentJobException('failed', 0, new QuotaExceededException('Quota exceeded'), 'job-id'),
        ];
        foreach ($errors as $error) {
            $calls = 0;
            try {
                QuotaRetry::run(function () use (&$calls, $error) {
                    $calls++;
                    throw $error;
                }, null, QuotaRetry::LIMIT, $this->recordDelay());
                $this->fail('expected an exception');
            } catch (\Exception $exception) {
                $this->assertSame([$error, 1], [$exception, $calls]);
            }
        }
        $this->assertSame([], $this->delays);
    }

    /** @dataProvider staleCases */
    public function testOnlyOldItemsWithThisSuitesPrefixAreStale(string $name, int $ageMinutes, bool $stale): void
    {
        $now = new \DateTime('2026-12-29T12:00:00Z');
        $created = (clone $now)->modify("-$ageMinutes minutes");
        $this->assertSame($stale, QuotaRetry::isStale($name, $created, $now));
        $this->assertFalse(QuotaRetry::isStale($name, null, $now));
    }

    public function staleCases(): array
    {
        return [
            ['sdktest-php-202612281054-abc123-exampleDocument', 61, true],
            ['sdktest-php-202612281054-abc123-exampleDocument', 59, false],
            ['sdktest-java-202612281054-abc123-exampleDocument', 600, false],
            ['customer document', 600, false],
        ];
    }
}
