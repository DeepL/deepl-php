<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL\RealApi;

use DeepL\Fixtures;
use DeepL\ImportExampleDocumentOptions;
use DeepL\NotFoundException;

class ExampleDocumentsTest extends RealApiTestCase
{
    private const EXAMPLE_TEXT = "Dear members,\n\nwe are delighted to invite you to our annual meeting.\n" .
        "Please confirm your attendance by the end of the month.\n";

    private const JOB_TIMEOUT = 120.0;

    public function testImportsGetsListsAndDeletesAnExampleDocument(): void
    {
        $client = $this->makeDeepLClient();
        $name = self::uniqueName('exampleDocument');
        $exampleDocumentId = null;
        try {
            $path = Fixtures::tempFile('example.txt', self::EXAMPLE_TEXT);
            $job = QuotaRetry::run(
                function () use ($client, $path, $name) {
                    return $client->importExampleDocumentFromFilepath($path, [
                        ImportExampleDocumentOptions::DISPLAY_NAME => $name,
                        ImportExampleDocumentOptions::TIMEOUT => self::JOB_TIMEOUT,
                    ]);
                },
                function () use ($client) {
                    QuotaRetry::deleteStaleExampleDocuments($client);
                }
            );
            $exampleDocumentId = $job->exampleDocumentId();
            $this->assertTrue($job->done());
            $this->assertNotEmpty($exampleDocumentId);

            $fetched = $this->retryWhileMissing(function () use ($client, $exampleDocumentId) {
                return $client->getExampleDocument($exampleDocumentId);
            }, NotFoundException::class);
            $this->assertSame([$exampleDocumentId, $name], [$fetched->exampleDocumentId, $fetched->name]);
            $this->assertNotEmpty($fetched->sourceLanguage);

            $listed = false;
            for ($page = 0; !$listed && $page < 20; $page++) {
                $documents = $client->listExampleDocuments($page, 100);
                if (count($documents) === 0) {
                    break;
                }
                foreach ($documents as $document) {
                    $listed = $listed || $document->exampleDocumentId === $exampleDocumentId;
                }
            }
            $this->assertTrue($listed, 'the new example document was not in the list');

            $client->deleteExampleDocument($fetched);
            $exampleDocumentId = null;
        } finally {
            if ($exampleDocumentId !== null) {
                try {
                    $client->deleteExampleDocument($exampleDocumentId);
                } catch (\Exception $exception) {
                    // Best effort: the original failure is more useful than a failed cleanup.
                }
            }
        }
    }
}
