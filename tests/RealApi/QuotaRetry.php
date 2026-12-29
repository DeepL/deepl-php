<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL\RealApi;

use DeepL\DeepLClient;
use DeepL\ExampleDocumentJobException;
use DeepL\NotFoundException;
use DeepL\QuotaExceededException;

/**
 * Retries the creation of an example document or translation memory while the API answers HTTP 456.
 * The client library pipelines share one test account with a limit on the number of stored items,
 * so the limit can be reached briefly when pipelines overlap. A lasting quota error still fails the test.
 */
final class QuotaRetry
{
    /** Prefix of the names of all resources created by this suite. */
    public const NAME_PREFIX = 'sdktest-php-';

    /** Age in seconds after which a resource of this suite is no longer used by any test run. */
    public const STALE_AGE = 3600;

    /** Longest total time in seconds to wait between retries. */
    public const LIMIT = 180.0;

    /**
     * Calls $create, retrying after a random 10 to 30 s while it fails with HTTP 456, for at most $limit
     * seconds of waiting. $create must not have created anything when it fails with HTTP 456.
     * @param callable $create Creates the resource and returns it.
     * @param callable|null $cleanUp Runs once before the first retry, to delete items earlier runs left behind;
     *  best effort, its failures are ignored.
     * @param callable|null $sleep Waits the given seconds (float); a real sleep by default.
     * @return mixed What $create returns.
     */
    public static function run(
        callable $create,
        ?callable $cleanUp = null,
        float $limit = self::LIMIT,
        ?callable $sleep = null
    ) {
        $waited = 0.0;
        for ($attempt = 1;; $attempt++) {
            try {
                return $create();
            } catch (\Exception $exception) {
                if (!self::isQuotaExceeded($exception)) {
                    throw $exception;
                }
                $next = 10.0 + 20.0 * mt_rand() / mt_getrandmax();
                if ($waited + $next > $limit) {
                    throw new \RuntimeException(
                        sprintf(
                            'The API still reported the quota as exceeded after %d attempts over %.0f s: %s',
                            $attempt,
                            $waited,
                            $exception->getMessage()
                        ),
                        0,
                        $exception
                    );
                }
                if ($attempt === 1 && $cleanUp !== null) {
                    try {
                        $cleanUp();
                    } catch (\Exception $cleanUpError) {
                        // Best effort: the retry below is what matters.
                    }
                }
                $sleep !== null ? $sleep($next) : usleep((int)($next * 1e6));
                $waited += $next;
            }
        }
    }

    /** Whether a resource was left behind by this suite: it has the suite's prefix and is older than STALE_AGE. */
    public static function isStale(string $name, ?\DateTimeInterface $creationTime, \DateTimeInterface $now): bool
    {
        return strncmp($name, self::NAME_PREFIX, strlen(self::NAME_PREFIX)) === 0 && $creationTime !== null &&
            $now->getTimestamp() - $creationTime->getTimestamp() > self::STALE_AGE;
    }

    public static function deleteStaleExampleDocuments(DeepLClient $client): void
    {
        self::deleteStale(
            function (int $page) use ($client): array {
                return $client->listExampleDocuments($page, 100);
            },
            'exampleDocumentId',
            function (string $id) use ($client): void {
                $client->deleteExampleDocument($id);
            }
        );
    }

    public static function deleteStaleTranslationMemories(DeepLClient $client): void
    {
        self::deleteStale(
            function (int $page) use ($client): array {
                return $client->listTranslationMemories($page, 100);
            },
            'translationMemoryId',
            function (string $id) use ($client): void {
                $client->deleteTranslationMemory($id);
            }
        );
    }

    /** HTTP 456, directly or as the cause of an example document import that created no job. */
    private static function isQuotaExceeded(\Exception $exception): bool
    {
        return $exception instanceof QuotaExceededException ||
            ($exception instanceof ExampleDocumentJobException && $exception->jobId === null &&
                $exception->getPrevious() instanceof QuotaExceededException);
    }

    private static function deleteStale(callable $list, string $idProperty, callable $delete): void
    {
        $now = new \DateTime();
        $stale = [];
        for ($page = 0; $page < 20; $page++) {
            $items = $list($page);
            if (count($items) === 0) {
                break;
            }
            foreach ($items as $item) {
                if (self::isStale($item->name, $item->creationTime, $now)) {
                    $stale[] = $item->$idProperty;
                }
            }
        }
        foreach ($stale as $staleId) {
            try {
                $delete($staleId);
            } catch (NotFoundException $exception) {
                // Another run deleted it first.
            }
        }
    }
}
