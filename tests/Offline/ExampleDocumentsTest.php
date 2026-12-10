<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL\Offline;

use DeepL\CreateExampleDocumentImportOptions;
use DeepL\DeepLClient;
use DeepL\DeepLException;
use DeepL\ExampleDocumentImport;
use DeepL\ExampleDocumentInfo;
use DeepL\ExampleDocumentJob;
use DeepL\ExampleDocumentJobException;
use DeepL\Fixtures;
use DeepL\ImportExampleDocumentOptions;
use DeepL\NotFoundException;

class ExampleDocumentsTest extends OfflineTestCase
{
    private const STORAGE_URL = 'https://storage.example.com/ed/upload?sig=a%2Bb&exp=1';

    private static function job(string $status, array $result = []): array
    {
        return [
            'job_id' => 'job1',
            'product' => 'example_document',
            'operation' => 'import',
            'creation_time' => '2026-11-19T09:37:09.355Z',
            'updated_time' => '2026-11-19T09:38:46.107Z',
            'source_file' => ['content_type' => 'text/plain', 'content_length' => 1070],
            'parameters' => ['display_name' => 'Member newsletter'],
            'results' => [['status' => $status] + $result],
        ];
    }

    public function testSendsImportRequestWithRequiredFieldsOnly(): void
    {
        $this->reply([
            'job_id' => 'job1',
            'upload_url' => self::STORAGE_URL,
            'expires_at' => '2026-11-19T09:52:09.410Z',
        ], 202);

        $import = $this->makeDeepLClient()->createExampleDocumentImport('a.txt', 42);

        $this->assertRequest('POST', '/v3/example_documents/import');
        $this->assertSame(['source_file' => ['file_name' => 'a.txt', 'content_length' => 42]], $this->jsonBody());
        $this->assertInstanceOf(ExampleDocumentImport::class, $import);
        $this->assertSame(['job1', self::STORAGE_URL], [$import->jobId, $import->uploadUrl]);
        $this->assertSame('2026-11-19', $import->expiresAt->format('Y-m-d'));
    }

    public function testSendsImportRequestWithContentTypeAndDisplayName(): void
    {
        $this->reply(['job_id' => 'job1', 'upload_url' => self::STORAGE_URL], 202);

        $this->makeDeepLClient()->createExampleDocumentImport('a.txt', 42, [
            CreateExampleDocumentImportOptions::CONTENT_TYPE => 'text/plain',
            CreateExampleDocumentImportOptions::DISPLAY_NAME => 'My doc',
        ]);

        $this->assertSame([
            'source_file' => ['file_name' => 'a.txt', 'content_length' => 42, 'content_type' => 'text/plain'],
            'parameters' => ['display_name' => 'My doc'],
        ], $this->jsonBody());
    }

    public function testThrowsWithoutRequestForInvalidArguments(): void
    {
        $client = $this->makeDeepLClient();
        $calls = [
            [function () use ($client) {
                $client->createExampleDocumentImport('', 10);
            }, 'fileName must be a non-empty string'],
            [function () use ($client) {
                $client->createExampleDocumentImport('a.txt', 0);
            }, 'contentLength must be greater than 0'],
            [function () use ($client) {
                $client->getExampleDocument('');
            }, 'exampleDocumentId must be a non-empty string'],
            [function () use ($client) {
                $client->deleteExampleDocument('');
            }, 'exampleDocumentId must be a non-empty string'],
            [function () use ($client) {
                $client->getExampleDocumentJob('');
            }, 'jobId must be a non-empty string'],
        ];
        foreach ($calls as list($call, $message)) {
            try {
                $call();
                $this->fail("expected an InvalidArgumentException: $message");
            } catch (\InvalidArgumentException $exception) {
                $this->assertSame($message, $exception->getMessage());
            }
        }
        $this->assertRequestCount(0);
    }

    public function testSendsPagingQueryOnlyWhenSet(): void
    {
        $this->reply(['example_documents' => [], 'total_count' => 0]);
        $this->reply(['example_documents' => [], 'total_count' => 0]);
        $client = $this->makeDeepLClient();

        $client->listExampleDocuments();
        $client->listExampleDocuments(2, 25);

        $this->assertRequest('GET', '/v3/example_documents', 0, '');
        $this->assertRequest('GET', '/v3/example_documents', 1, 'page=2&page_size=25');
    }

    public function testParsesTheListExample(): void
    {
        $this->reply([
            'example_documents' => [
                [
                    'example_document_id' => '32f1815a-be0b-4ed8-9e73-d375f0131295',
                    'name' => 'Member newsletter',
                    'source_language' => 'de',
                    'creation_time' => '2026-11-19T09:38:46.107Z',
                ],
                [
                    'example_document_id' => '2c4f8a16-7d3b-4e59-a1c0-6b9d5e8f3a72',
                    'name' => 'Annual report 2025',
                    'source_language' => 'en',
                    'creation_time' => '2026-10-15T09:40:40.922Z',
                    'unknown_field' => 'ignored',
                ],
            ],
            'total_count' => 2,
        ]);

        $documents = $this->makeDeepLClient()->listExampleDocuments();

        $this->assertCount(2, $documents);
        $this->assertSame(
            ['32f1815a-be0b-4ed8-9e73-d375f0131295', 'Member newsletter', 'de'],
            [$documents[0]->exampleDocumentId, $documents[0]->name, $documents[0]->sourceLanguage]
        );
        $this->assertSame('2026-11-19', $documents[0]->creationTime->format('Y-m-d'));
        $this->assertSame('Annual report 2025', $documents[1]->name);
    }

    public function testGetsAndDeletesByIdOrExampleDocumentInfo(): void
    {
        $document = [
            'example_document_id' => 'ed/1',
            'name' => 'Doc',
            'source_language' => 'de',
            'creation_time' => '2026-11-19T09:38:46.107Z',
        ];
        $this->reply($document);
        $this->reply($document);
        $this->reply('', 204);
        $this->reply('', 204);
        $client = $this->makeDeepLClient();
        $info = new ExampleDocumentInfo('ed/1', 'Doc', 'de');

        $fetched = $client->getExampleDocument('ed/1');
        $client->getExampleDocument($info);
        $client->deleteExampleDocument('ed/1');
        $client->deleteExampleDocument($info);

        $this->assertSame('ed/1', $fetched->exampleDocumentId);
        $this->assertRequest('GET', '/v3/example_documents/ed%2F1', 0);
        $this->assertRequest('GET', '/v3/example_documents/ed%2F1', 1);
        $this->assertRequest('DELETE', '/v3/example_documents/ed%2F1', 2);
        $this->assertRequest('DELETE', '/v3/example_documents/ed%2F1', 3);
    }

    public function testParsesACompletedJob(): void
    {
        $this->reply(self::job('completed', [
            'example_document_id' => '32f1815a-be0b-4ed8-9e73-d375f0131295',
            'skipped_chunk_count' => 3,
        ]));

        $job = $this->makeDeepLClient()->getExampleDocumentJob('job1');

        $this->assertRequest('GET', '/v3/example_documents/jobs/job1');
        $this->assertSame(['job1', 'import', 'example_document', 'Member newsletter', 'text/plain', 1070], [
            $job->jobId,
            $job->operation,
            $job->product,
            $job->displayName,
            $job->sourceContentType,
            $job->sourceContentLength,
        ]);
        $this->assertSame('32f1815a-be0b-4ed8-9e73-d375f0131295', $job->result()->exampleDocumentId);
        $this->assertSame('32f1815a-be0b-4ed8-9e73-d375f0131295', $job->exampleDocumentId());
        $this->assertSame(3, $job->result()->skippedChunkCount);
        $this->assertTrue($job->done());
        $this->assertTrue($job->ok());
    }

    public function testParsesAFailedJob(): void
    {
        $job = ExampleDocumentJob::fromJson(
            self::job('failed', ['error' => ['message' => 'The uploaded document could not be read.']])
        );

        $this->assertSame('The uploaded document could not be read.', $job->result()->errorMessage);
        $this->assertFalse($job->ok());
        $this->assertFalse($job->done());
    }

    public function testKeepsAnUnknownJobStatusAsAString(): void
    {
        $job = ExampleDocumentJob::fromJson(self::job('queued_somewhere'));

        $this->assertSame('queued_somewhere', $job->status());
        $this->assertFalse($job->done());
        $this->assertTrue($job->ok());
    }

    public function testImportsAFileByCreatingUploadingAndWaiting(): void
    {
        $this->reply(['job_id' => 'job1', 'upload_url' => self::STORAGE_URL], 202);
        $this->reply('', 200);
        $this->reply(self::job('completed', ['example_document_id' => 'ed1', 'skipped_chunk_count' => 0]));
        $file = Fixtures::tempFile('example.txt', 'Hello there');

        $job = $this->makeDeepLClient()->importExampleDocumentFromFilepath($file, [
            ImportExampleDocumentOptions::DISPLAY_NAME => 'My doc',
            ImportExampleDocumentOptions::TIMEOUT => 60,
        ]);

        $this->assertRequest('POST', '/v3/example_documents/import', 0);
        $this->assertSame([
            'source_file' => ['file_name' => 'example.txt', 'content_length' => 11],
            'parameters' => ['display_name' => 'My doc'],
        ], $this->jsonBody(0));
        $upload = $this->request(1);
        $this->assertSame('PUT', $upload->getMethod());
        $this->assertSame('storage.example.com', $upload->getUri()->getHost());
        $this->assertSame('application/octet-stream', $upload->getHeaderLine('Content-Type'));
        $this->assertFalse($upload->hasHeader('Authorization'));
        $this->assertSame('Hello there', (string)$upload->getBody());
        $this->assertRequest('GET', '/v3/example_documents/jobs/job1', 2);
        $this->assertSame('ed1', $job->exampleDocumentId());
    }

    public function testImportsAFileWithADeclaredContentType(): void
    {
        $this->reply(['job_id' => 'job1', 'upload_url' => self::STORAGE_URL], 202);
        $this->reply('', 200);
        $this->reply(self::job('completed', ['example_document_id' => 'ed1']));
        $file = Fixtures::tempFile('example.txt', 'Hello there');

        $this->makeDeepLClient()->importExampleDocumentFromFilepath($file, [
            ImportExampleDocumentOptions::CONTENT_TYPE => 'text/plain',
        ]);

        $this->assertSame('text/plain', $this->jsonBody(0)['source_file']['content_type']);
        $this->assertSame('text/plain', $this->request(1)->getHeaderLine('Content-Type'));
    }

    public function testThrowsInvalidArgumentExceptionWithoutRequestWhenTheImportFileDoesNotExist(): void
    {
        $file = Fixtures::tempDir() . '/missing.txt';
        try {
            $this->makeDeepLClient()->importExampleDocumentFromFilepath($file);
            $this->fail('expected an InvalidArgumentException');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame("File does not exist at input file path $file", $exception->getMessage());
        }
        $this->assertRequestCount(0);
    }

    public function testWrapsAnUnreadableImportFileWithoutRequest(): void
    {
        $file = Fixtures::tempFile('example.txt', 'Hello');
        chmod($file, 0);
        if (is_readable($file)) {
            chmod($file, 0600);
            $this->markTestSkipped('file permissions are not enforced for this user');
        }
        try {
            $this->makeDeepLClient()->importExampleDocumentFromFilepath($file);
            $this->fail('expected an ExampleDocumentJobException');
        } catch (ExampleDocumentJobException $exception) {
            $this->assertNull($exception->jobId);
            $this->assertNull($exception->job);
            $this->assertStringContainsString('Failed reading input file', $exception->getMessage());
        } finally {
            chmod($file, 0600);
        }
        $this->assertRequestCount(0);
    }

    public function testWrapsAnEmptyImportFileWithoutRequest(): void
    {
        try {
            $this->makeDeepLClient()->importExampleDocumentFromFilepath(Fixtures::tempFile('empty.txt', ''));
            $this->fail('expected an ExampleDocumentJobException');
        } catch (ExampleDocumentJobException $exception) {
            $this->assertNull($exception->jobId);
            $this->assertNull($exception->job);
            $this->assertInstanceOf(\InvalidArgumentException::class, $exception->getPrevious());
            $this->assertSame('contentLength must be greater than 0', $exception->getMessage());
        }
        $this->assertRequestCount(0);
    }

    public function testWrapsAnUnknownOptionWithoutRequest(): void
    {
        try {
            $this->makeDeepLClient()->importExampleDocumentFromFilepath(
                Fixtures::tempFile('example.txt', 'Hello'),
                ['unknown' => 1]
            );
            $this->fail('expected an ExampleDocumentJobException');
        } catch (ExampleDocumentJobException $exception) {
            $this->assertNull($exception->jobId);
            $this->assertInstanceOf(\InvalidArgumentException::class, $exception->getPrevious());
            $this->assertSame('Unknown example document option: unknown', $exception->getMessage());
        }
        $this->assertRequestCount(0);
    }

    public function testWrapsAFailedImportJobWithTheJob(): void
    {
        $this->reply(['job_id' => 'job1', 'upload_url' => self::STORAGE_URL], 202);
        $this->reply('', 200);
        $this->reply(self::job('failed', ['error' => ['message' => 'The uploaded document could not be read.']]));
        $file = Fixtures::tempFile('example.txt', 'Hello');

        try {
            $this->makeDeepLClient()->importExampleDocumentFromFilepath($file);
            $this->fail('expected an ExampleDocumentJobException');
        } catch (ExampleDocumentJobException $exception) {
            $this->assertSame('The uploaded document could not be read.', $exception->getMessage());
            $this->assertSame('job1', $exception->jobId);
            $this->assertSame('failed', $exception->job->status());
            $this->assertInstanceOf(DeepLException::class, $exception->getPrevious());
        }
    }

    public function testWrapsAFailedUploadWithTheJobIdAndTheCausesStatus(): void
    {
        $this->reply(['job_id' => 'job1', 'upload_url' => self::STORAGE_URL], 202);
        $this->reply('', 503);
        $file = Fixtures::tempFile('example.txt', 'Hello');

        try {
            $this->makeDeepLClient(['max_retries' => 0])->importExampleDocumentFromFilepath($file);
            $this->fail('expected an ExampleDocumentJobException');
        } catch (ExampleDocumentJobException $exception) {
            $this->assertSame('job1', $exception->jobId);
            $this->assertNull($exception->job);
            $this->assertSame(503, $exception->httpStatusCode);
            $this->assertSame($exception->getPrevious()->shouldRetry, $exception->shouldRetry);
            $this->assertStringContainsString('uploading example document file', $exception->getMessage());
        }
    }

    public function testWrapsAWaitTimeoutWithTheJob(): void
    {
        $this->useFakeClock();
        $this->reply(['job_id' => 'job1', 'upload_url' => self::STORAGE_URL], 202);
        $this->reply('', 200);
        $this->reply(self::job('processing'));
        $this->reply(self::job('processing'));
        $file = Fixtures::tempFile('example.txt', 'Hello');

        try {
            $this->makeDeepLClient()->importExampleDocumentFromFilepath($file, [
                ImportExampleDocumentOptions::TIMEOUT => 3,
            ]);
            $this->fail('expected an ExampleDocumentJobException');
        } catch (ExampleDocumentJobException $exception) {
            $this->assertStringContainsString('timeout', $exception->getMessage());
            $this->assertSame('job1', $exception->jobId);
            $this->assertSame('processing', $exception->job->status());
        }
    }

    public function testThrowsNotFoundWhenTheExampleDocumentDoesNotExist(): void
    {
        $this->reply(['message' => 'not found'], 404);

        $this->expectException(NotFoundException::class);

        $this->makeDeepLClient()->getExampleDocument('gone');
    }

    public function testDoesNotRetryImportCreationAfterAServerError(): void
    {
        $this->assertNotRetriedAfterAServerError(function (DeepLClient $client) {
            $client->createExampleDocumentImport('doc.txt', 10);
        });
    }
}
