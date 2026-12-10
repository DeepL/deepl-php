<?php

// Copyright 2026 DeepL SE (https://www.deepl.com)
// Use of this source code is governed by an MIT
// license that can be found in the LICENSE file.

namespace DeepL;

/**
 * Option keys for DeepLClient::importExampleDocumentFromFilepath().
 */
class ImportExampleDocumentOptions
{
    /**
     * MIME type of the file (string), declared on the import job as source_file.content_type and sent
     * on the upload. Unset, none is declared and the file is uploaded as 'application/octet-stream'.
     */
    public const CONTENT_TYPE = 'content_type';

    /** Name for the resulting example document (string), defaults to the file name. */
    public const DISPLAY_NAME = 'display_name';

    /**
     * Maximum time in seconds to wait for the job to finish (int or float). Unset or null waits without
     * limit.
     */
    public const TIMEOUT = 'timeout';

    /**
     * Associative array of additional parameters added to the JSON body of the import request, after
     * the fields set by the library; a key that is already set is replaced. Values are sent as given.
     */
    public const EXTRA_BODY_PARAMETERS = 'extra_body_parameters';
}
