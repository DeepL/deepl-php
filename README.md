# deepl-php

[![Latest Stable Version](https://img.shields.io/packagist/v/deepl/deepl-php.svg)](https://packagist.org/packages/deepl/deepl-php)
[![Minimum PHP version](https://img.shields.io/packagist/php-v/deepl/deepl-php)](https://packagist.org/packages/deepl/deepl-php)
[![License: MIT](https://img.shields.io/badge/license-MIT-blueviolet.svg)](https://github.com/DeepL/deepl-php/blob/main/LICENSE)

Official PHP client library for the DeepL API.

The [DeepL API][api-docs] is a language translation API that allows other
computer programs to send texts and documents to DeepL's servers and receive
high-quality translations. This opens a whole universe of opportunities for
developers: any translation product you can imagine can now be built on top of
DeepL's best-in-class translation technology.

The DeepL PHP library offers a convenient way for applications written for
PHP to interact with the DeepL API. We intend to support all API functions
with the library, though support for new features may be added to the library
after they’re added to the API.

## Getting an authentication key

To use deepl-php, you'll need an API authentication key. To get a key,
[please create an account here][create-account]. With a DeepL API Free account
you can translate up to 500,000 characters/month for free.

## Installation

To use this library in your project, install it using Composer:

```shell
composer require deepl/deepl-php
```

Earlier versions were published as `deeplcom/deepl-php`; switch with
`composer remove deeplcom/deepl-php && composer require deepl/deepl-php`.
The PHP namespace `DeepL\` does not change.

### Requirements

The library officially supports PHP 8.0 and later.

If you are upgrading from 1.x, see [Upgrading to 2.0.0](upgrading_to_v2.md) for the
breaking changes.

Starting in 2024, we will drop support for older PHP versions that have reached
official end-of-life. You can find the PHP versions and support timelines 
[here][php-version-list].

## Usage

Construct a `DeepLClient` object. The first argument is a string containing your
API authentication key as found in your [DeepL Pro Account][pro-account].

Be careful not to expose your key, for example when sharing source code.

```php
$authKey = "f63c02c5-f056-..."; // Replace with your key
$deeplClient = new \DeepL\DeepLClient($authKey);

$result = $deeplClient->translateText('Hello, world!', null, 'fr');
echo $result->text; // Bonjour, le monde!
```

`DeepLClient` accepts options as the second argument, see
[Configuration](#configuration) for more information. Whitespace around the
key is removed; an empty key throws an `InvalidArgumentException`.

`DeepLClient::isFreeAccountAuthKey($authKey)` returns `true` if the key belongs
to a DeepL API Free account (it ends with `:fx`). Without a `server_url` option,
such a key is sent to `https://api-free.deepl.com`.

#### Errors

An invalid argument, such as an empty text, language code, name or resource ID,
an option key the function or the client constructor does not know, or a value
that cannot be JSON-encoded (invalid UTF-8, INF/NAN), throws PHP's
`\InvalidArgumentException` before any request is sent. It is not a
`DeepLException`. The v2 glossary functions `getGlossary()`,
`getGlossaryEntries()` and `deleteGlossary()` do not check the glossary ID.
The library does not check argument types beyond PHP's declared parameter
types; PHP raises its own `TypeError` for those. Every
optional `$options` parameter, the client constructors' included, also takes
`null`, which means no options.

Every other exception this library throws is a `DeepL\DeepLException`. Its
subclasses tell the cause apart:

- `AuthorizationException`: HTTP 401 or 403, the authentication key is invalid
  or not authorized.
- `NotFoundException`: HTTP 404, on every endpoint including glossaries.
- `QuotaExceededException`: HTTP 456, the quota is exceeded.
- `TooManyRequestsException`: HTTP 429 after all retries.
- `DocumentNotReadyException`: HTTP 503 when downloading a document.
- `ConnectionException`: no HTTP response, for example a DNS, connect or
  timeout failure, or a response body cut off mid-read.
- `InvalidContentException`: the response is not valid JSON or lacks a required
  field.

Any other status that is not 2xx throws a `DeepLException`. Two properties
describe the failure: `httpStatusCode` is the HTTP status of the failed
response, or `null` if there was none; `shouldRetry` is `true` if a retry could
succeed (HTTP 429, any 5xx status and transient connection failures).

```php
try {
    $deeplClient->translateText('Hello', null, 'de');
} catch (\DeepL\DeepLException $error) {
    echo $error->httpStatusCode, ' ', $error->shouldRetry ? 'retryable' : 'final';
}
```

### Translating text

To translate text, call `translateText()`. The first argument is a string
containing the text you want to translate, or an array of strings if you want to
translate multiple texts. The array keys are ignored; texts are sent, and results
returned, in array order. The same applies to `rephraseText()` and `correctText()`.

The second and third arguments are the source and target language codes.
Language codes are **case-insensitive** strings according to ISO 639-1, for
example `'de'`, `'fr'`, `'ja''`. Some target languages also include the regional
variant according to ISO 3166-1, for example `'en-US'`, or `'pt-BR'`. A target
language without a variant translates to its default variant, for example `'en'`
to `'en-US'` and `'pt'` to `'pt-PT'`; specify the variant to choose it
explicitly. The source language also accepts `null`, to enable auto-detection of
the source language. Pass language codes as plain strings; to list the
supported languages, see [Listing available languages](#listing-available-languages).

The last argument to `translateText()` is optional, and specifies extra
translation options, see [Text translation options](#text-translation-options)
below.

`translateText()` returns a `TextResult`, or an array of `TextResult`s
corresponding to your input text(s). `TextResult` has the following properties:
- `text` is the translated text,
- `detectedSourceLang` is the detected source language code,
- `billedCharacters` is the number of characters billed for the text, or `null`
  if the response does not include it.
- `modelTypeUsed` indicates the translation model used, but is `null` unless the
  `model_type` option is specified. The `ModelType` class defines constants for
  its values.
- `tagHandlingVersion` is the version of the tag handling algorithm used (see
  `TagHandlingVersion`), or `null` if the response does not include it.
- `customizations` is a `TextResultCustomizations` describing how the
  `customizations` option was applied to this text and, with
  `show_translation_memory_matches`, which translation memory segments were
  used, or `null` if the response does not include it. Its properties are
  `null` when not returned:
  - `glossaryIds`: IDs of the glossaries applied to this text; empty if every
    glossary was skipped. Returned when `onNoMatch` is set with a glossary.
  - `skippedTranslationMemories`: `SkippedTranslationMemory` objects
    (`translationMemoryId`, `reason`) for translation memories not used for
    this text, when several are listed.
  - `translationMemorySearchCapped`: `true` if the translation memories were
    too large to search in full.
  - `translationMemoryMatches`: `TranslationMemoryMatch` objects for the
    translation memory segments used in this text (empty if none was used),
    when `show_translation_memory_matches` is set. Each has
    `translationMemoryId`, `segmentId`, `matchScore` (a float up to 100) and
    `textRanges`: `TextRange` objects (`start`, `end`) marking the parts of
    `text` that come from the segment, as half-open ranges of Unicode code
    points (use `mb_substr()`); `null` when `tag_handling` is set.

```php
// Translate text into a target language, in this case, French:
$translationResult = $deeplClient->translateText('Hello, world!', 'en', 'fr');
echo $translationResult->text; // 'Bonjour, le monde !'

// Translate multiple texts into British English:
$translations = $deeplClient->translateText(
    ['お元気ですか？', '¿Cómo estás?'],
    null,
    'en-GB',
);
echo $translations[0]->text; // 'How are you?'
echo $translations[0]->detectedSourceLang; // 'ja'
echo $translations[0]->billedCharacters;  // 7 - the number of characters in the source text "お元気ですか？"
echo $translations[1]->text; // 'How are you?'
echo $translations[1]->detectedSourceLang; // 'es'
echo $translations[1]->billedCharacters; // 12 - the number of characters in the source text "¿Cómo estás?"

// Translate into German with less and more Formality:
echo $deeplClient->translateText('How are you?', null, 'de', ['formality' => 'less']); // 'Wie geht es dir?'
echo $deeplClient->translateText('How are you?', null, 'de', ['formality' => 'more']); // 'Wie geht es Ihnen?'
```

#### Text translation options

Provide options to the `translateText` function as an associative array,
using the following keys:

-   `split_sentences`: specify how input text should be split into sentences,
    default: `'1'`. The `SentenceSplittingMode` class defines constants for the
    values.
    -   `'1'` (`SentenceSplittingMode::ALL`): input text will be split into
        sentences using both newlines and punctuation.
    -   `'0'` (`SentenceSplittingMode::OFF`): input text will not be split into
        sentences. Use this for applications where each input text contains only
        one sentence.
    -   `'nonewlines'` (`SentenceSplittingMode::NO_NEWLINES`): input text will be
        split into sentences using punctuation but not newlines.
-   `preserve_formatting`: controls automatic-formatting-correction. Set to `true`
    to prevent automatic-correction of formatting, default: `false`.
-   `formality`: controls whether translations should lean toward informal or
    formal language. This option is only available for some target languages, see
    [Listing available languages](#listing-available-languages). Use the
    `prefer_*` options to apply formality if it is available for the target
    language, or otherwise fallback to the default. The `Formality` class defines
    constants for the values (`Formality::LESS`, ...).
    - `'less'`: use informal language.
    - `'more'`: use formal, more polite language.
    - `'default'`: use default formality.
    - `'prefer_less'`: use informal language if available, otherwise default.
    - `'prefer_more'`: use formal, more polite language if available, otherwise default.
-   `tag_handling`: type of tags to parse before translation, options are `'html'`
    and `'xml'` (`TagHandlingMode::HTML`, `TagHandlingMode::XML`).
-   `tag_handling_version`: specifies which version of the tag handling algorithm to use.
    Options are `v1` and `v2` (`TagHandlingVersion::V1`, `TagHandlingVersion::V2`). This parameter is only relevant when `tag_handling` is set to
    `'html'` or `'xml'`.
-   `context`: specifies additional context to influence translations, that is not
    translated itself. Characters in the `context` parameter are not counted toward billing.
    See the [API documentation][api-docs-context-param] for more information and
    example usage.
-   `customizations`: a `TranslationCustomizations` object grouping the
    customizations to apply. Only the fields you set are sent. Its constructor
    arguments, all optional:
    - `glossaryIds`: up to 5 glossaries, each a glossary ID, a `GlossaryInfo` or a
      `MultilingualGlossaryInfo`.
    - `styleRule`: a style rule ID or `StyleRuleInfo`.
    - `customInstructions`: up to 10 custom instructions (see `custom_instructions` below).
    - `translationMemories`: up to 5 `TranslationMemoryCustomization` objects, each
      a translation memory ID or `TranslationMemoryInfo` and an optional threshold.
      One threshold applies to all: set it on the first entry or give every entry
      the same value.
    - `exampleDocumentIds`: an array of example documents, each an example
      document ID or an `ExampleDocumentInfo`.
    - `onNoMatch`: what happens to a text when a glossary has no dictionary for its
      language pair: `OnNoMatch::FAIL` (`'fail'`, the API default) rejects the
      request, `OnNoMatch::SKIP` (`'skip'`) translates it without that glossary.

    Cannot be combined with `glossary`, `glossary_ids`, `style_rule`,
    `style_profile`, `translation_memory`, `translation_memory_threshold` or
    `custom_instructions`: `translateText()` throws a
    `CustomizationsConflictException` (an `InvalidArgumentException`) before
    sending the request. Field limits are checked by the API.
-   `custom_instructions`: deprecated in favour of `customizations`.
    An array of instructions (keys are ignored) to customize the translation behavior.
    Up to 10 custom instructions can be specified, each with a maximum of 300 characters.
    Important: The target language must be `de`, `en`, `es`, `fr`, `it`, `ja`, `ko`, `zh`
    or any variants of these languages.
    Note: Any request with the `custom_instructions` parameter enabled will use the
    `quality_optimized` model type as the default. Requests combining
    `custom_instructions` and `model_type: latency_optimized` will be rejected.
-   `glossary`: deprecated in favour of `customizations`. Glossary ID of glossary
    to use for translation.
-   `glossary_ids`: deprecated in favour of `customizations`. An array of up to 5 glossaries to apply for translation, allowing
    multiple glossaries to be used in a single request. Each element may be a glossary
    ID string, a `GlossaryInfo`, or a `MultilingualGlossaryInfo` object. Cannot be
    combined with the singular `glossary` option.
-   `style_rule`: deprecated in favour of `customizations`. Specifies a style rule to use with translation, either as a string
    containing the ID of the style rule, or a `StyleRuleInfo` object.
-   `style_profile`: specifies a style profile to use with translation, either as
    a string containing the ID of the style profile, or a `StyleProfile` object. The
    profile applies its linked glossaries, style rule lists and translation memories;
    a component that does not fit the language pair is left out. Cannot be combined
    with `customizations`, `glossary`, `glossary_ids`, `style_rule`, `translation_memory`,
    `translation_memory_threshold` or `custom_instructions`.
-   `translation_memory`: deprecated in favour of `customizations`. Specifies a translation memory to use with translation,
    either as a string containing the ID of the translation memory, or a
    `TranslationMemoryInfo` object.
-   `translation_memory_threshold`: deprecated in favour of `customizations`. An integer from 0 to 100 controlling the
    minimum matching percentage for translation memory matches. We recommend
    a minimum threshold of 75%.
-   `show_translation_memory_matches`: set to `true` to return the translation
    memory segments used for each text in
    `$result->customizations->translationMemoryMatches`. Requires a translation
    memory in the request (`customizations`, `translation_memory` or a
    `style_profile` that links one); otherwise the API rejects the request.
    Can be combined with `customizations` and `style_profile`.
-   `model_type`: specifies the type of translation model to use, options are
    (constants in `ModelType`):
    - `'quality_optimized'`: use a translation model that maximizes translation quality, at
                             the cost of response time. This option may be unavailable for
                             some language pairs.
    - `'prefer_quality_optimized'`: use the highest-quality translation model for the given
                                    language pair.
    - `'latency_optimized'`: use a translation model that minimizes response time, at the
                             cost of translation quality.
-   `extra_body_parameters`: an associative array of additional parameters to send in
    the request body, for example API parameters this library does not support yet.
    They are added last and replace a parameter of the same name. Values may be any
    JSON value (string, number, boolean, array, object or `null`) and are sent as given.

The following options are only used if `tag_handling` is `'xml'`:

-   `outline_detection`: specify `false` to disable automatic tag detection,
    default is `true`.
-   `splitting_tags`: list of XML tags that should be used to split text into
    sentences. Tags may be specified as an array of strings (`['tag1', 'tag2']`),
    or a comma-separated list of strings (`'tag1,tag2'`). Array keys are ignored.
    The default is an empty list.
-   `non_splitting_tags`: list of XML tags that should not be used to split text
    into sentences. Format and default are the same as for `splitting_tags`.
-   `ignore_tags`: list of XML tags that containing content that should not be
    translated. Format and default are the same as for `splitting_tags`.

The `TranslateTextOptions` class defines constants for the options above, for
example `TranslateTextOptions::FORMALITY` is defined as `'formality'`.
The deprecated options keep working until the next major version; each one
raises an `E_USER_DEPRECATED` notice once per process when it is used.

```php
use DeepL\OnNoMatch;
use DeepL\TranslateTextOptions;
use DeepL\TranslationCustomizations;
use DeepL\TranslationMemoryCustomization;

$result = $deeplClient->translateText('Hello, world!', 'en', 'de', [
    TranslateTextOptions::CUSTOMIZATIONS => new TranslationCustomizations(
        glossaryIds: [$myGlossary],
        styleRule: $myStyleRule,
        customInstructions: ['Use a friendly tone'],
        translationMemories: [new TranslationMemoryCustomization($myTranslationMemory, 80)],
        onNoMatch: OnNoMatch::SKIP,
    ),
]);
echo $result->customizations?->glossaryIds[0] ?? 'no glossary applied';
```

### Rephrasing text

To rephrase text, call `rephraseText()`. The first argument is a string containing the text you want to rephrase, or an array of strings if you want to rephrase multiple texts.

The second argument is the target language code, which is optional. If not provided, the text will be rephrased in its original language.

The last argument is optional and specifies extra rephrasing options, see [Rephrasing options](#rephrasing-options) below.

`rephraseText()` returns a `RephraseTextResult`, or an array of `RephraseTextResult`s corresponding to your input text(s), similar to `translateText()`.

```php
// Rephrase a single text:
$result = $deeplClient->rephraseText('The cat sat on the mat.');
echo $result->text; // Returns a rephrased version

// Rephrase multiple texts:
$results = $deeplClient->rephraseText([
    'The cat sat on the mat.',
    'The dog chased the ball.'
]);
echo $results[0]->text; // First rephrased text
echo $results[1]->text; // Second rephrased text

// Rephrase with specific style:
$result = $deeplClient->rephraseText(
    'The meeting went well.',
    'en-US',
    [RephraseTextOptions::WRITING_STYLE => WritingStyle::BUSINESS]
);

// Rephrase with specific tone:
$result = $deeplClient->rephraseText(
    'We need to discuss this matter.',
    'en-US',
    [RephraseTextOptions::TONE => WritingTone::DIPLOMATIC]
);
```

#### Rephrasing options

Provide options to the `rephraseText` function as an associative array, using the following keys:

- `writing_style`: Sets the style for the rephrased text:

  - `'academic'`: Academic writing style
  - `'business'`: Business writing style
  - `'casual'`: Casual writing style
  - `'default'`: Default writing style
  - `'simple'`: Simple writing style
  - `'prefer_academic'`: Use academic style if available, otherwise default
  - `'prefer_business'`: Use business style if available, otherwise default
  - `'prefer_casual'`: Use casual style if available, otherwise default
  - `'prefer_simple'`: Use simple style if available, otherwise default

- `tone`: Sets the tone for the rephrased text:
  - `'confident'`: Confident tone
  - `'default'`: Default tone
  - `'diplomatic'`: Diplomatic tone
  - `'enthusiastic'`: Enthusiastic tone
  - `'friendly'`: Friendly tone
  - `'prefer_confident'`: Use confident tone if available, otherwise default
  - `'prefer_diplomatic'`: Use diplomatic tone if available, otherwise default
  - `'prefer_enthusiastic'`: Use enthusiastic tone if available, otherwise default
  - `'prefer_friendly'`: Use friendly tone if available, otherwise default

- `extra_body_parameters`: associative array of additional parameters added
  to the JSON request body, after the fields set by the library; a key that is
  already set is replaced. Values are sent as given.

Note: Currently, you can only specify either a style OR a tone, not both at the same time.

The `RephraseTextOptions` class defines constants for these options:

- `RephraseTextOptions::WRITING_STYLE`
- `RephraseTextOptions::TONE`
- `RephraseTextOptions::EXTRA_BODY_PARAMETERS`

The `WritingStyle` and `WritingTone` classes define constants for the values
above, for example `WritingStyle::PREFER_BUSINESS` is `'prefer_business'` and
`WritingTone::DIPLOMATIC` is `'diplomatic'`. Other strings are also accepted.

`rephraseText()` and `correctText()` throw an `InvalidContentException` if the
response does not contain one improvement with a text per input text.

### Correcting text

To fix spelling and grammar with minimal changes, without rewriting the text for style or tone, call `correctText()`. The first argument is a string containing the text you want to correct, or an array of strings if you want to correct multiple texts. An empty string, alone or in the array, is rejected with an `InvalidArgumentException` before any request is sent; the same applies to `translateText()` and `rephraseText()`.

The second argument is the target language code, which is optional. If not provided, the text is corrected in its original language.

The last argument is optional: an associative array of options. Its only key is
`extra_body_parameters` (`CorrectTextOptions::EXTRA_BODY_PARAMETERS`), an
associative array of additional parameters added to the JSON request body,
after the fields set by the library; a key that is already set is replaced.

`correctText()` returns a `RephraseTextResult`, or an array of `RephraseTextResult`s corresponding to your input text(s).

```php
// Correct a single text:
$result = $deeplClient->correctText('I has a apple.', 'en-US');
echo $result->text; // Returns the corrected text

// Correct multiple texts:
$results = $deeplClient->correctText([
    'I has a apple.',
    'She go to school yesterday.'
]);
echo $results[0]->text; // First corrected text
echo $results[1]->text; // Second corrected text
```

### Translating documents

To translate documents, call `translateDocument()`. The first and second
arguments are the input and output file paths.

The third and fourth arguments are the source and target language codes, and
they work exactly the same as when translating text with `translateText()`.

The last argument to `translateDocument()` is optional, and specifies extra
translation options, see
[Document translation options](#document-translation-options) below.

```php
// Translate a formal document from English to German:
try {
    $deeplClient->translateDocument(
        'Instruction Manual.docx',
        'Bedienungsanleitung.docx',
        'en',
        'de',
        ['formality' => 'more'],
    );
} catch (\DeepL\DocumentTranslationException $error) {
    // If the error occurs after the document was already uploaded,
    // handle will contain the document ID and key
    echo 'Error occurred while translating document: ' . ($error->getMessage() ?? 'unknown error');
    if ($error->handle) {
        $handle = $error->handle;
        echo "Document ID: {$handle->documentId}, document key: {$handle->documentKey}";
    } else {
        echo 'Unknown document handle';
    }
}
```

If no file exists at the input file path, `translateDocument()` and
`translateDocumentUpload()` throw an `InvalidArgumentException` before any
request is sent. If the input path is a directory or the file cannot be read,
`translateDocumentUpload()` throws a `DeepLException` before any request is
sent. Every other failure of `translateDocument()` throws a
`DocumentTranslationException`. If a file already exists at the output file
path, or the output directory does not exist or is not writable, it is thrown
before any request is sent, with a `null` handle. For a
failure during upload, translation or download, its `httpStatusCode` and `shouldRetry` are those of the
`DeepLException` that caused it, which `getPrevious()` returns.

The translation memory file helpers `importTranslationMemoryFromFilepath()` and
`exportTranslationMemoryToFilepath()` work the same way with a
`TranslationMemoryJobException`: every failure except a missing input file is
wrapped in it, the cause is `getPrevious()`, and its `httpStatusCode` and
`shouldRetry` are copied from a `DeepLException` cause. Its `jobId` is the ID
of the import or export job, set as soon as the job was created, and its `job`
is the last `TranslationMemoryJob` status the helper fetched, `null` before the
first status check. Both are `null` for a failure before the job was created. See
[Importing a translation memory](#importing-a-translation-memory).
`importExampleDocumentFromFilepath()` wraps its failures the same way in an
`ExampleDocumentJobException`, see
[Importing an example document](#importing-an-example-document).

`translateDocument()` wraps multiple API calls: uploading, polling status until
the translation is complete, and downloading. If your application needs to
execute these steps individually, you can instead use the following functions
directly:

-   `translateDocumentUpload()`,
-   `translateDocumentGetStatus()` (or `translateDocumentWaitUntilDone()`), and
-   `translateDocumentDownload()`

```php
$handle = $deeplClient->translateDocumentUpload('Instruction Manual.docx', 'en', 'de');
// Polls the status every 5 seconds; throws a DeepLException if the translation
// fails or is not done within 300 seconds
$status = $deeplClient->translateDocumentWaitUntilDone($handle, ['timeout' => 300]);
$deeplClient->translateDocumentDownload($handle, 'Bedienungsanleitung.docx');
echo "Billed characters: {$status->billedCharacters}";
```

`translateDocumentWaitUntilDone()` accepts an optional `timeout` (in seconds,
`TranslateDocumentOptions::TIMEOUT`); without it, it waits without limit. With a
zero or negative timeout, the status is requested once and the wait times out if
the translation is not done. The status is polled every 5 seconds; the last sleep
is cut short to the deadline, so the wait does not run past the timeout. A status
this library does not know keeps polling, so pass `timeout` to bound the wait.
`timeout` is the only option it accepts; any other key throws an
`InvalidArgumentException` before any request is sent.

`translateDocumentGetStatus()` returns a `DocumentStatus` with the `documentId`,
`status`, `secondsRemaining`, `billedCharacters` and `errorMessage` of the
translation; `done()` and `ok()` tell whether it succeeded and whether it has
not failed. The `DocumentStatusCode` class defines constants for the `status`
values `queued`, `translating`, `done` and `error`; the API may add others.

#### Document translation options

Provide options to the `translateDocument` function as an associative array,
using the following keys. Document translation has no `customizations` option,
so the options below are not deprecated here:

-   `formality`: same as in [Text translation options](#text-translation-options).
-   `glossary`: same as in [Text translation options](#text-translation-options).
    Requires the `sourceLang` argument to be set.
-   `glossary_ids`: same as in [Text translation options](#text-translation-options).
    Apply up to 5 glossaries in a single document translation request. Requires the
    `sourceLang` argument to be set.
-   `style_rule`: same as in [Text translation options](#text-translation-options).
    Specify a style rule to use for the document translation, either as a style rule
    ID string or a `StyleRuleInfo` object.
-   `style_profile`: same as in [Text translation options](#text-translation-options).
    Specify a style profile to use for the document translation, either as a style
    profile ID string or a `StyleProfile` object. An unknown style profile is not
    rejected at upload: the document translation fails with a
    `DocumentTranslationException` whose message contains `Style profile not found.`.
-   `translation_memory`: same as in [Text translation options](#text-translation-options).
    Specify a translation memory to use for the document translation, either as a
    translation memory ID string or a `TranslationMemoryInfo` object.
-   `translation_memory_ids`: an array of up to 5 translation memories to use for the
    document translation, each a translation memory ID string or a `TranslationMemoryInfo`
    object. Each segment is compared against all of them and the best match is applied;
    the order of the list does not set a priority. The API leaves out translation memories
    it cannot use, without an error. Cannot be combined with `translation_memory` or
    `style_profile`; the API rejects such a request. An empty array is not sent.
-   `translation_memory_threshold`: same as in [Text translation options](#text-translation-options).
    An integer from 0 to 100 controlling the minimum matching percentage for translation
    memory matches. Requires `translation_memory` or a non-empty `translation_memory_ids`,
    and applies to every translation memory listed.
-   `custom_instructions`: an array of strings with instructions to customize the
    translation, for example `['Use a friendly, diplomatic tone']`. Up to 10 instructions
    of at most 300 characters each; the API checks these limits. Cannot be combined with
    `style_profile`; the API rejects such a request. An empty array is not sent.
-   `filename`: the file name sent with the uploaded document, for example `'report.docx'`.
    The API detects the document format from its extension. If unspecified, the base name of
    the input file path is sent.
-   `timeout`: the maximum time in seconds (`float`) that `translateDocument()` waits for the
    translation to complete after the upload. When it expires, `translateDocument()` throws a
    `DocumentTranslationException` whose `handle` can be used to resume. If
    unspecified, it waits without limit. Zero or negative: the status is requested
    once and the wait times out if the translation is not done. Not sent to the API.
-   `output_format`: a string containing the file extension of the desired format of the
    translated document, for example `'docx'`. If unspecified, the translated document is in
    the same format as the input file.
-   `enable_watermark`: a `bool` value. If set to `true`, a "Translated by DeepL" watermark is
    added to the translated document. Only supported for `docx` and `pdf` output; for other
    output formats the API ignores it. If unset, the parameter is not sent.
-   `extra_body_parameters`: same as in [Text translation options](#text-translation-options).
    The document request is a multipart form, so booleans are sent as `'true'`/`'false'`,
    arrays and objects as their JSON encoding, and other values as strings; a `null`
    value removes the field, including one this library would send.

The `translateDocumentUpload` function also supports these options, except `timeout`.

The `TranslateDocumentOptions` class defines constants for the options above,
for example `TranslateDocumentOptions::FORMALITY` is defined as `'formality'`.


### Glossaries

Glossaries allow you to customize your translations using user-defined terms.
Multiple glossaries can be stored with your account, each with a user-specified
name and a uniquely-assigned ID.

### v2 versus v3 glossary APIs

The newest version of the glossary APIs are the `/v3` endpoints, allowing both
editing functionality plus support for multilingual glossaries. New methods and
objects have been created to support interacting with these new glossaries.
Due to this new functionality, users are recommended to utilize these
multilingual glossary methods. However, to continue using the `v2` glossary API
endpoints, please continue to use the existing `DeepLClient` methods
`createGlossary()`, `getGlossary()`, etc.

To migrate to use the new multilingual glossary methods from the current
monolingual glossary methods, please refer to
[this migration guide](upgrading_to_multilingual_glossaries.md).

The following sections describe how to interact with multilingual glossaries
using the new functionality:

#### Creating a glossary

You can create a glossary with your desired terms and name using
`createMultilingualGlossary()`. ach glossary contains a list of dictionaries, where each dictionary applies to a single source-target language pair. Note: Glossaries are only supported for some language pairs, see
[Listing available glossary languages](#listing-available-glossary-languages)
for more information. The entries should be specified as a plain
associative array with the source terms as keys and the target terms as values.

Then use `createMultilingualGlossary()` with the glossary name, and its list of
dictionaries. Each dictionary should have source and target language codes and 
the entries array. If successful, the glossary is created and stored with 
your DeepL account, and a `MultilingualGlossaryInfo` object is returned
including the ID, name, languages and entry count.

```php
// Create an English to German glossary with two terms:
$entries = ['artist' => 'Maler', 'prize' => 'Gewinn'];
$myGlossaryDict = new MultilingualGlossaryDictionaryEntries('en', 'de', $entries);
$myGlossary = $deeplClient->createMultilingualGlossary('My glossary', [$myGlossaryDict]);
echo "Created '$myGlossary->name' ($myGlossary->glossaryId) " .
    "with a dictionary from {$myGlossary->dictionaries[0]->sourceLang} to " .
    "{$myGlossary->dictionaries[0]->targetLang} containing " .
    "{$myGlossary->dictionaries[0]->entryCount} entries";
// Example: Created 'My glossary' (559192ed-8e23-...) with a dictionary from en to de containing 2 entries
```

You can also upload a glossary downloaded from the DeepL website using
`createMultilingualGlossaryFromCsv()`. Specify the glossary
name, and source and target language codes, and instead of specifying the terms
as an associative array, specify the CSV data as a string:

```php
// Read CSV data from a file, for example: "artist,Maler,en,de\nprize,Gewinn,en,de"
$csvData = file_get_contents('/path/to/glossary_file.csv');
$myCsvGlossary = $deeplClient->createMultilingualGlossaryFromCsv(
    'CSV glossary',
    'en',
    'de',
    $csvData,
);
```

The [API documentation][api-docs-csv-format] explains the expected CSV format in
detail. An empty language code throws an `InvalidArgumentException` before any
request is sent.

`MultilingualGlossaryDictionaryEntries` trims surrounding whitespace from every
source and target term, then rejects empty terms, terms containing control
characters, and source terms that are duplicates after trimming. The entries
are trimmed and checked again when they are sent, so a dictionary whose
`entries` were changed, or one returned by the API, is sent trimmed; one without
entries throws an `InvalidArgumentException` without sending a request. An
empty source or target language code throws an `InvalidArgumentException` too,
when the object is created and when it is sent.

The entries can also be given as `GlossaryEntries`, for example
`new MultilingualGlossaryDictionaryEntries('en', 'de', GlossaryEntries::fromEntries([...]))`;
the `entries` property is a `GlossaryEntries`, whose `getEntries()` returns the
source-target pairs as an associative array.

`createMultilingualGlossary()`, `createMultilingualGlossaryFromCsv()`,
`updateMultilingualGlossary()`, `updateMultilingualGlossaryName()`,
`updateMultilingualGlossaryDictionary()`,
`updateMultilingualGlossaryDictionaryFromCsv()`,
`replaceMultilingualGlossaryDictionary()` and
`replaceMultilingualGlossaryDictionaryFromCsv()` (see
[Editing a glossary](#editing-a-glossary)) take an optional trailing options
array. `MultilingualGlossaryOptions::EXTRA_BODY_PARAMETERS` is an associative
array of additional parameters added to the JSON body last, replacing a field
the library sets with the same key.

#### Getting, listing and deleting stored glossaries

Functions to get, list, and delete stored glossaries are also provided:

- `getMultilingualGlossary()` takes a glossary ID and returns a 
  `MultilingualGlossaryInfo` object for a stored glossary, or raises an
  exception if no such glossary is found.
- `listMultilingualGlossaries()` returns a list of `MultilingualGlossaryInfo`
  objects corresponding to all of your stored glossaries.
- `deleteMultilingualGlossary()` takes a glossary ID or 
  `MultilingualGlossaryInfo` object and deletes the stored glossary from the
  server, or raises an exception if no such glossary is found.
- `deleteMultilingualGlossaryDictionary()` takes a glossary ID or
  `MultilingualGlossaryInfo` object to identify the glossary, then either the
  source and target language codes or one `MultilingualGlossaryDictionaryInfo`
  object, and deletes the stored dictionary from the server, or raises an
  exception if no such glossary dictionary is found.

```php
// Retrieve a stored glossary using the ID
$glossaryId = $myGlossary->glossaryId; // for example '559192ed-8e23-...'
$storedGlossary = $deeplClient->getMultilingualGlossary($glossaryId);

// Delete dictionaries, here of a glossary with en-de, en-fr and en-es dictionaries
$oldGlossary = $deeplClient->createMultilingualGlossary('Old glossary', [
    new MultilingualGlossaryDictionaryEntries('en', 'de', ['hello' => 'hallo']),
    new MultilingualGlossaryDictionaryEntries('en', 'fr', ['hello' => 'bonjour']),
    new MultilingualGlossaryDictionaryEntries('en', 'es', ['hello' => 'hola']),
]);
$deeplClient->deleteMultilingualGlossaryDictionary($oldGlossary, $oldGlossary->dictionaries[0]);
$deeplClient->deleteMultilingualGlossaryDictionary($oldGlossary, 'en', 'fr');

// Find and delete glossaries named 'Old glossary'
$glossaries = $deeplClient->listMultilingualGlossaries();
foreach ($glossaries as $glossary) {
    if ($glossary->name === 'Old glossary') {
        $deeplClient->deleteMultilingualGlossary($glossary);
    }
}
```

#### Listing entries in a stored glossary

The `MultilingualGlossaryDictionaryInfo` object does not contain the glossary 
entries, but instead only the number of entries in the `entryCount` property.

To list the entries of a dictionary in a stored glossary, use
`getMultilingualGlossaryDictionaryEntries()` with either the
`MultilingualGlossaryInfo` object or glossary ID, and the source and target
language of the dictionary. It returns a `MultilingualGlossaryDictionaryEntries`
object, or throws a `NotFoundException` if the glossary has no such dictionary:

```php
$glossaryDict = $deeplClient->getMultilingualGlossaryDictionaryEntries($myGlossary, "en", "de");
print_r($glossaryDict->entries->getEntries()); // Array ( [artist] => Maler, [prize] => Gewinn)
```

An empty language code throws an `InvalidArgumentException` before any request
is sent.

#### Editing a glossary

Functions to edit stored glossaries are also provided:

- `updateMultilingualGlossary()` takes a glossary ID or
  `MultilingualGlossaryInfo` object and an options array:
  `MultilingualGlossaryOptions::NAME`, a new name for the glossary, and
  `MultilingualGlossaryOptions::DICTIONARIES`, an array of
  `MultilingualGlossaryDictionaryEntries` to merge into the glossary; both are
  optional. For a given glossary dictionary, it will then either
  update the list of entries for that dictionary (either inserting new entries
  or replacing the target phrase for any existing entries) or will insert a new
  glossary dictionary if that language pair is not currently in the stored
  glossary.
- `updateMultilingualGlossaryName()` takes a glossary ID or
  `MultilingualGlossaryInfo` object and a new name for the glossary.
- `updateMultilingualGlossaryDictionary()` takes a glossary ID or
  `MultilingualGlossaryInfo` object and one
  `MultilingualGlossaryDictionaryEntries`, and merges its entries into the
  dictionary of that language pair, like `updateMultilingualGlossary()`.
- `updateMultilingualGlossaryDictionaryFromCsv()` does the same with source and
  target language codes and CSV data, as for
  `createMultilingualGlossaryFromCsv()`. An empty language code, or empty or
  whitespace-only CSV data, throws an `InvalidArgumentException` before any
  request is sent.
- `replaceMultilingualGlossaryDictionary()` takes a glossary ID or 
  `MultilingualGlossaryInfo` object, plus a 
  `MultilingualGlossaryDictionaryEntries` object representing the updated
  glossary dictionary. It will then either set the dictionary to whatever was
  passed in as a parameter, completely replacing any pre-existing entries for 
  that language pair.
- `replaceMultilingualGlossaryDictionaryFromCsv()` does the same with source and
  target language codes and CSV data. An empty language code, or empty or
  whitespace-only CSV data, throws an `InvalidArgumentException` before any
  request is sent.

```php
// Update glossary
$editGlossaryDict = new MultilingualGlossaryDictionaryEntries('en', 'de', ['artist' => 'Maler', 'hello' => 'guten tag']);
$editGlossary = $deeplClient->createMultilingualGlossary('Edited glossary', [$editGlossaryDict]);

$myUpdatedGlossaryDict = new MultilingualGlossaryDictionaryEntries('en', 'de', ['hello' => 'hallo', 'prize' => 'Gewinn']);
$myUpdatedGlossary = $deeplClient->updateMultilingualGlossary($editGlossary, [
    MultilingualGlossaryOptions::NAME => 'My updated glossary',
    MultilingualGlossaryOptions::DICTIONARIES => [$myUpdatedGlossaryDict],
]);
echo $myUpdatedGlossary->dictionaries[0]->entryCount; // 3: artist, hello and prize

$deeplClient->updateMultilingualGlossaryName($editGlossary, 'My renamed glossary');
$deeplClient->updateMultilingualGlossaryDictionaryFromCsv($editGlossary, 'en', 'de', "car,Auto\n");

// Replace glossary dictionary
$myReplacementDict = new MultilingualGlossaryDictionaryEntries('en', 'de', ['hello' => 'hallo', 'prize' => 'Gewinn']);
$myNewGlossaryDict = $deeplClient->replaceMultilingualGlossaryDictionary($editGlossary, $myReplacementDict);
echo $myNewGlossaryDict->entryCount; // 2

$myNewGlossaryDict = $deeplClient->replaceMultilingualGlossaryDictionaryFromCsv($editGlossary, 'en', 'de', "car,Auto\n");
echo $myNewGlossaryDict->entryCount; // 1
```

#### Using a stored glossary

You can use a stored glossary for text translation by setting `glossaryIds` of
the `customizations` option to an array of glossary IDs, `GlossaryInfo` or
`MultilingualGlossaryInfo` objects (up to 5). If you
omit the `sourceLang` argument, the API detects the source language and uses
the glossary's dictionary for the detected language pair; the request fails if
the glossary has no dictionary for that pair:

```php
$text = 'The artist was awarded a prize.';
$withGlossary = $deeplClient->translateText($text, 'en', 'de', [
    'customizations' => new TranslationCustomizations(glossaryIds: [$myGlossary]),
]);
echo $withGlossary->text; // "Der Maler wurde mit einem Gewinn ausgezeichnet."

// For comparison, the result without a glossary:
$withoutGlossary = $deeplClient->translateText($text, null, 'de');
echo $withoutGlossary->text; // "Der Künstler wurde mit einem Preis ausgezeichnet."
```

Using a stored glossary for document translation is the same: set the `glossary`
option. The `sourceLang` argument must also be specified:

```php
$deeplClient->translateDocument(
    $inFile, $outFile, 'en', 'de', ['glossary' => $myGlossary]
);
```

The `translateDocument()`  and `translateDocumentUpload()` functions both
support the `glossary` argument.

To apply multiple glossaries (up to 5) to a document, use the `glossary_ids`
option instead of `glossary`. Set it to an array of glossary IDs, `GlossaryInfo`,
or `MultilingualGlossaryInfo` objects. `glossary_ids` cannot be combined with
the singular `glossary` option:

```php
$deeplClient->translateDocument(
    $inFile, $outFile, 'en', 'de', ['glossary_ids' => [$glossaryA, $glossaryB]]
);
```

### Spoken terms

Spoken terms collections improve speech transcription of terms such as product
names. Each collection has a user-specified name, a uniquely-assigned ID and
one term list per language. The `DeepLClient` methods below accept either the
spoken terms ID or a `SpokenTerms` object. Terms are passed and returned as
arrays of strings. `createSpokenTerms()`, `updateSpokenTerms()` and
`replaceSpokenTermsList()` trim each term and check it like a glossary term
before sending anything: a term that is blank or contains a control character
such as a newline throws an `InvalidArgumentException`. The trimmed terms are sent.
An empty language code, also for `getSpokenTermsEntries()` and
`deleteSpokenTermsList()`, throws an `InvalidArgumentException`.

`updateSpokenTerms()` takes its changes as an options array with the keys of
`SpokenTermsOptions`: `NAME` (new name) and `TERM_LISTS` (an array of
`SpokenTermsEntries` to merge into the term lists). Options that are not set, or
`null`, are not sent. `createSpokenTerms()`, `updateSpokenTerms()` and
`replaceSpokenTermsList()` also accept `SpokenTermsOptions::EXTRA_BODY_PARAMETERS`,
an associative array of additional fields added last to the JSON request body;
a field the library already sets is replaced.

```php
// Create a collection with an English term list
$spokenTerms = $deeplClient->createSpokenTerms(
    'Product names',
    [new SpokenTermsEntries('en', ['DeepL', 'webhook'])]
);
echo $spokenTerms->spokenTermsId;
foreach ($spokenTerms->termLists as $termList) {
    echo "$termList->lang: $termList->entryCount terms"; // "en: 2 terms"
}

// List all collections, or get one
foreach ($deeplClient->listSpokenTerms() as $item) {
    echo "$item->name ($item->spokenTermsId)";
}
$spokenTerms = $deeplClient->getSpokenTerms($spokenTerms->spokenTermsId);

// Rename the collection and/or merge terms into its term lists; unset options are not sent
$spokenTerms = $deeplClient->updateSpokenTerms($spokenTerms, [
    SpokenTermsOptions::NAME => 'Product names v2',
    SpokenTermsOptions::TERM_LISTS => [new SpokenTermsEntries('en', ['authentication'])],
]);

// Read the terms of one language
$entries = $deeplClient->getSpokenTermsEntries($spokenTerms, 'en');
print_r($entries->entries); // Array ( [0] => DeepL [1] => authentication [2] => webhook )

// Replace the term list of one language, or add it if the language is new
$termList = $deeplClient->replaceSpokenTermsList($spokenTerms, new SpokenTermsEntries('de', ['Schnittstelle']));
echo $termList->entryCount; // 1

// Delete the term list of one language, then the whole collection
$deeplClient->deleteSpokenTermsList($spokenTerms, 'de');
$deeplClient->deleteSpokenTerms($spokenTerms);
```

### Checking account usage

To check account usage, use the `getUsage()` function.

The returned `Usage` object has a `character` property with the account's
character usage. It has `count` and `limit` properties giving the amount used
and maximum amount respectively, and the `limitReached()` function that checks
if the usage has reached the limit. The top level `Usage` object has the
`anyCharacterLimitReached()` function: it returns true if the account's
character limit or this API key's character limit (`apiKeyCharacter`) is
reached. The speech minutes described below have their own details; call
`limitReached()` on those directly, e.g.
`$usage->speechToTextMinutes->limitReached()`.

```php
$usage = $deeplClient->getUsage();
if ($usage->anyCharacterLimitReached()) {
    echo 'Translation limit exceeded.';
}
if ($usage->character) {
    echo 'Characters: ' . $usage->character->count . ' of ' . $usage->character->limit;
}
```

For API Pro accounts the `Usage` object has these additional properties; for
other accounts they are `null`:

- `apiKeyCharacter`: character usage of the API key making the request, as
  opposed to `character`, which covers the whole account.
- `speechToTextMinutes` and `speechToSpeechMinutes`: speech usage in minutes.
  Like `character`, these have `count` and `limit` properties.
- `startTime` and `endTime`: the current billing period, as `DateTime` objects.
- `products`: an array of `UsageProduct` objects, one per product, with
  `productType` (for example `'translate'`, `'write'` or `'speechToText'`),
  `billingUnit` (`'characters'` or `'minutes'`), `apiKeyUnitCount` and
  `accountUnitCount`. Each of these is `null` when the API omits it.

```php
$usage = $deeplClient->getUsage();
if ($usage->apiKeyCharacter) {
    echo 'Characters (account): ' . $usage->character->count . ' of ' . $usage->character->limit;
    echo 'Characters (this key): ' . $usage->apiKeyCharacter->count . ' of ' . $usage->apiKeyCharacter->limit;
}
if ($usage->startTime && $usage->endTime) {
    echo 'Billing period: ' . $usage->startTime->format(DATE_ATOM) . ' to ' . $usage->endTime->format(DATE_ATOM);
}
foreach ($usage->products ?? [] as $product) {
    echo "$product->productType: $product->apiKeyUnitCount (this key) / "
        . "$product->accountUnitCount (account) $product->billingUnit";
}
```

### Listing available languages

You can request the list of languages supported by DeepL API for text and
documents using the `getSourceLanguages()` and `getTargetLanguages()` functions.
They both return an array of `Language` objects.

The `name` property gives the name of the language in English, and the `code`
property gives the language code. The `supportsFormality` property only appears
for target languages, and is a `bool` indicating whether the target language
supports the optional `formality` parameter.

```php
$sourceLanguages = $deeplClient->getSourceLanguages();
foreach ($sourceLanguages as $sourceLanguage) {
    echo $sourceLanguage->name . ' (' . $sourceLanguage->code . ')'; // Example: 'English (en)'
}

$targetLanguages = $deeplClient->getTargetLanguages();
foreach ($targetLanguages as $targetLanguage) {
    if ($targetLanguage->supportsFormality) {
        echo $targetLanguage->name . ' (' . $targetLanguage->code . ') supports formality';
        // Example: 'German (de) supports formality'
    }
}
```

#### Listing per-resource language support

`getLanguagesForResource()` queries the languages supported for a given DeepL
resource (text translation, document translation, glossaries, voice, write,
style rules), together with per-feature support information. It covers newer
languages and features than `getSourceLanguages()` / `getTargetLanguages()`, and
returns a single list per resource in which each `LanguageSupport` exposes
`usableAsSource` and `usableAsTarget` flags.

```php
use DeepL\GetLanguagesForResourceOptions;
use DeepL\LanguageFeature;
use DeepL\LanguageInclude;
use DeepL\LanguageResourceName;

$languages = $deeplClient->getLanguagesForResource(LanguageResourceName::TRANSLATE_TEXT);
foreach ($languages as $language) {
    echo $language->name . ' (' . $language->code . ')';
    if ($language->usableAsSource) {
        echo ' source';
    }
    if ($language->usableAsTarget) {
        echo ' target';
    }
    // Check feature support with the FEATURE_* constants:
    if ($language->supports(LanguageFeature::FEATURE_FORMALITY)) {
        echo ' (formality)';
    }
}

// Optionally include beta and third-party-backed languages/features:
$languages = $deeplClient->getLanguagesForResource(
    LanguageResourceName::TRANSLATE_TEXT,
    [GetLanguagesForResourceOptions::INCLUDE => [LanguageInclude::BETA, LanguageInclude::EXTERNAL]]
);
```

The second parameter is an options array with the `include` option
(`GetLanguagesForResourceOptions::INCLUDE`), an array of include values. The
plain list of include values, for example `[LanguageInclude::BETA]`, is also
accepted.

The `LanguageResourceName` constants define the resource values
(`TRANSLATE_TEXT`, `TRANSLATE_DOCUMENT`, `GLOSSARY`, `VOICE`, `WRITE`,
`STYLE_RULES`, `TRANSLATION_MEMORY`) and the `LanguageInclude` constants the
include values (`BETA`, `EXTERNAL`); other strings are also accepted.

To discover which features each resource exposes (and whether a feature needs
source/target language support), use `getLanguageResources()`:

```php
$resources = $deeplClient->getLanguageResources();
foreach ($resources as $resource) {
    echo $resource->resource; // Example: 'translate_text'
    foreach ($resource->features as $name => $feature) {
        echo "  $name needsSource=" . var_export($feature->needsSourceSupport, true);
    }
}
```

#### Listing available glossary languages

Glossaries are supported for a subset of language pairs. To retrieve those
languages use the `getGlossaryLanguages()` function, which returns an array
of `GlossaryLanguagePair` objects. Each has `sourceLang` and `targetLang`
properties indicating that that pair of language codes is supported.

```php
$glossaryLanguages = $deeplClient->getGlossaryLanguages();
foreach ($glossaryLanguages as $glossaryLanguage) {
    echo "$glossaryLanguage->sourceLang to $glossaryLanguage->targetLang";
    // Example: "en to de", "de to en", etc.
}
```

You can also find the list of supported glossary language pairs in the
[API documentation][api-docs-glossary-lang-list].

Note that glossaries work for all target regional-variants: a glossary for the
target language English (`'en'`) supports translations to both American English
(`'en-US'`) and British English (`'en-GB'`).

### Style Rules

Style rules allow you to customize your translations using a managed, shared list
of rules for style, formatting, and more. Multiple style rules can be stored with
your account, each with a user-specified name and a uniquely-assigned ID.

#### Creating a style rule

Use `createStyleRule()` to create a new style rule with a name and language.
You can optionally pass configured rules and custom instructions:

```php
// Create a basic style rule
$styleRule = $deeplClient->createStyleRule('My Style', 'en');
echo "Created: {$styleRule->name} ({$styleRule->styleId})\n";

// Create with configured rules and custom instructions
$styleRule = $deeplClient->createStyleRule(
    'Calendar eras',
    'en',
    ['dates_and_times' => ['calendar_era' => 'use_bc_and_ad']],
    [['label' => 'Formality', 'prompt' => 'Always use formal language']]
);
```

#### Getting a style rule

Use `getStyleRule()` to retrieve a single style rule by its ID or a
`StyleRuleInfo` object:

```php
$styleRule = $deeplClient->getStyleRule('dca2e053-8ae5-45e6-a0d2-881156e7f4e4');
echo "{$styleRule->name} ({$styleRule->language})\n";
```

#### Listing all style rules

`getAllStyleRules()` returns a list of `StyleRuleInfo` objects
corresponding to all of your stored style rules. The method accepts optional
parameters: `page` (page number for pagination, 0-indexed), `pageSize` (number
of items per page), and `detailed` (whether to include detailed configuration
rules in the `configuredRules` property). `configuredRules` is the array the
API returns, in the same shape that `createStyleRule()` and
`updateStyleRuleConfiguredRules()` take: category => rule => value, with
snake_case keys such as `'dates_and_times'`. Categories and rules are not
validated, so new ones appear as the API adds them.

```php
// Get all style rules
$styleRules = $deeplClient->getAllStyleRules();
foreach ($styleRules as $rule) {
    echo "{$rule->name} ({$rule->styleId})\n";
}

// Get style rules with detailed configuration
$styleRulesDetailed = $deeplClient->getAllStyleRules(detailed: true);
foreach ($styleRulesDetailed as $rule) {
    if (isset($rule->configuredRules['numbers'])) {
        echo "  Number formatting: " . implode(", ", array_keys($rule->configuredRules['numbers'])) . "\n";
    }
}
```

#### Updating a style rule

Use `updateStyleRuleName()` to rename a style rule, and
`updateStyleRuleConfiguredRules()` to replace the configured rules:

```php
// Update the name
$updated = $deeplClient->updateStyleRuleName($styleRule, 'New Name');

// Replace configured rules
$updated = $deeplClient->updateStyleRuleConfiguredRules($styleRule, [
    'dates_and_times' => ['calendar_era' => 'use_bc_and_ad'],
]);
```

#### Deleting a style rule

Use `deleteStyleRule()` to delete a style rule:

```php
$deeplClient->deleteStyleRule($styleRule);
```

#### Managing custom instructions

Custom instructions allow you to add free-text prompts to a style rule. Use the
custom instruction methods to create, get, update, and delete them:

```php
// Create a custom instruction
$instruction = $deeplClient->createStyleRuleCustomInstruction(
    $styleRule,
    'Formality',
    'Always use formal language',
    'de' // optional source language
);
echo "Instruction ID: {$instruction->id}\n";

// Get a custom instruction, by ID or CustomInstruction object
$instruction = $deeplClient->getStyleRuleCustomInstruction($styleRule, $instruction->id);

// Update a custom instruction
$updated = $deeplClient->updateStyleRuleCustomInstruction(
    $styleRule,
    $instruction->id,
    'Updated Label',
    'Use very formal language'
);

// Delete a custom instruction
$deeplClient->deleteStyleRuleCustomInstruction($styleRule, $instruction);
```

`getStyleRuleCustomInstruction()`, `updateStyleRuleCustomInstruction()` and
`deleteStyleRuleCustomInstruction()` take the instruction ID or the
`CustomInstruction` object.

The optional source language of `createStyleRule()` custom instructions
(`source_language`), `createStyleRuleCustomInstruction()` and
`updateStyleRuleCustomInstruction()` is not sent when it is `null`; an empty
string throws an `InvalidArgumentException` before any request is sent.

`createStyleRule()`, `updateStyleRuleName()`, `updateStyleRuleConfiguredRules()`,
`createStyleRuleCustomInstruction()` and `updateStyleRuleCustomInstruction()`
take an optional trailing options array, with the keys of
`CreateStyleRuleOptions`, `UpdateStyleRuleNameOptions`,
`UpdateStyleRuleConfiguredRulesOptions`, `CreateStyleRuleCustomInstructionOptions`
and `UpdateStyleRuleCustomInstructionOptions`. Their only key,
`EXTRA_BODY_PARAMETERS`, is an associative array of additional parameters added
to the JSON body last, replacing a field the library sets with the same key; for
`updateStyleRuleConfiguredRules()` they are further keys of the configured rules
object.

#### Using a stored style rule

You can use a stored style rule for text translation by setting `styleRule` of
the `customizations` option to either the style rule ID or a `StyleRuleInfo` object:

```php
// A style rule applies to translations into its language
$germanStyleRule = $deeplClient->createStyleRule('My German style', 'de');

// Using a style rule ID
$result = $deeplClient->translateText(
    'Hello, world!',
    'en',
    'de',
    ['customizations' => new TranslationCustomizations(styleRule: $germanStyleRule->styleId)]
);

// Using a StyleRuleInfo object
$result = $deeplClient->translateText(
    'Hello, world!',
    'en',
    'de',
    ['customizations' => new TranslationCustomizations(styleRule: $germanStyleRule)]
);
```

Style rules are also supported for document translation. Set the `style_rule`
option (`TranslateDocumentOptions::STYLE_RULE`) on `translateDocument()` (or `translateDocumentUpload()`):

```php
$englishStyleRule = $deeplClient->createStyleRule('My English style', 'en');
$deeplClient->translateDocument(
    $inFile,
    $outFile,
    'de',
    'en-US',
    ['style_rule' => $englishStyleRule]
);
```

### Style profiles

A style profile is a named set of linked glossaries, style rule lists and
translation memories, with an optional description and industry. The
`DeepLClient` methods below accept either the style profile ID or a
`StyleProfile` object; an empty ID throws an `InvalidArgumentException` before any request
is sent. Optional fields are passed as an array keyed by the
`CreateStyleProfileOptions` constants for `createStyleProfile()` and the
`UpdateStyleProfileOptions` constants for `updateStyleProfile()`; only the
latter has `NAME`. An option is sent only if it is set and not `null`: an empty
string `''` clears the description or industry, and an empty array `[]`
unlinks all components of that kind. `updateStyleProfile()` without options
sends an empty update. The ID lists `GLOSSARY_IDS`, `STYLE_RULE_IDS` and
`TRANSLATION_MEMORY_IDS` take IDs or the objects returned by the library
(`GlossaryInfo` or `MultilingualGlossaryInfo`, `StyleRuleInfo`,
`TranslationMemoryInfo`). `EXTRA_BODY_PARAMETERS` takes an associative array of
additional JSON body fields, added after the library's fields and replacing any
with the same key. `StyleProfile::$creationTime` and `$updatedTime` are
`DateTime` objects.

```php
// Create a style profile with only a name
$profile = $deeplClient->createStyleProfile('Legal, German');

// Create a style profile with components; if any ID cannot be used, nothing is created
$profile = $deeplClient->createStyleProfile('Legal, German', [
    CreateStyleProfileOptions::DESCRIPTION => 'Contract wording for the German market.',
    CreateStyleProfileOptions::INDUSTRY => 'Legal',
    CreateStyleProfileOptions::GLOSSARY_IDS => [$glossary],
    CreateStyleProfileOptions::STYLE_RULE_IDS => [$styleRule->styleId],
    CreateStyleProfileOptions::TRANSLATION_MEMORY_IDS => [$translationMemory],
    CreateStyleProfileOptions::GLOSSARY_PRIORITY_ORDER_ENABLED => true,
]);
echo "Created: {$profile->name} ({$profile->styleProfileId})\n";

// Get a style profile
$profile = $deeplClient->getStyleProfile($profile->styleProfileId);
print_r($profile->styleRuleIds);

// List style profiles, one page at a time (page is 0-indexed, page size at most 100)
foreach ($deeplClient->listStyleProfiles(0, 100) as $item) {
    echo "{$item->name} ({$item->styleProfileId})\n";
}

// Update: options you leave out are not changed, an ID list replaces the linked list in full
$profile = $deeplClient->updateStyleProfile($profile, [
    UpdateStyleProfileOptions::NAME => 'Legal, German v2',
    UpdateStyleProfileOptions::DESCRIPTION => '',    // clears the description
    UpdateStyleProfileOptions::STYLE_RULE_IDS => [], // unlinks all style rule lists
]);
var_dump($profile->description); // NULL

// Delete a style profile
$deeplClient->deleteStyleProfile($profile);
```

To translate with a style profile, pass its ID or the `StyleProfile` object as
the `style_profile` option of `translateText()` or `translateDocument()`:

```php
$result = $deeplClient->translateText('The artist is here.', null, 'de', [
    TranslateTextOptions::STYLE_PROFILE => $profile,
]);
$deeplClient->translateDocument('in.txt', 'out.txt', null, 'de', [TranslateDocumentOptions::STYLE_PROFILE => $profile]);
```

### Translation Memories

Translation memories allow you to leverage previously translated segments to
improve consistency and efficiency. Translation memories are managed on your
account, each with a user-specified name and a uniquely-assigned ID.

Translation memories can also be uploaded and managed in the DeepL UI via
https://www.deepl.com/translation-memory.

#### Listing all translation memories

`listTranslationMemories()` returns a list of `TranslationMemoryInfo` objects
corresponding to all of your stored translation memories. The method accepts
optional parameters: `page` (page number for pagination, 0-indexed) and
`pageSize` (number of items per page).

```php
$translationMemories = $deeplClient->listTranslationMemories();
foreach ($translationMemories as $tm) {
    echo "{$tm->name} ({$tm->translationMemoryId})\n";
    echo "  Source: {$tm->sourceLanguage}\n";
    echo "  Targets: " . implode(', ', $tm->targetLanguages) . "\n";
    echo "  Segments: {$tm->segmentCount}\n";
}
```

#### Getting a translation memory

Use `getTranslationMemory()` to retrieve a single translation memory by its ID
or a `TranslationMemoryInfo` object:

```php
$tm = $deeplClient->getTranslationMemory('a74d88fb-ed2a-4943-a664-a4512398b994');
echo "{$tm->name}: {$tm->segmentCount} segments\n";
if ($tm->updatedTime !== null) {
    echo "  Updated: " . $tm->updatedTime->format(DateTime::ATOM) . "\n";
}
```

#### Listing the segments of a translation memory

`listTranslationMemorySegments()` returns one page of segments as a
`TranslationMemorySegments` object. Pagination is cursor-based: omit
`page_cursor` on the first call, then pass the previous response's
`nextPageCursor` until it is `null`. Optionally filter with `filter_text`
(at least 2 characters, matched against both source and target text) and
`filter_case_sensitive`. Note that `segmentCount` is the translation-memory
total and is not reduced by the filter.

```php
$pageCursor = null;
do {
    $options = ['page_size' => 50];
    if ($pageCursor !== null) {
        $options['page_cursor'] = $pageCursor;
    }
    $page = $deeplClient->listTranslationMemorySegments('YOUR_TM_ID', $options);
    foreach ($page->segments as $segment) {
        echo "{$segment->sourceText}\n";
        foreach ($segment->targets as $target) {
            echo "  {$target->targetLanguage}: {$target->targetText}\n";
        }
    }
    $pageCursor = $page->nextPageCursor;
} while ($pageCursor !== null);
```

#### Importing a translation memory

`importTranslationMemoryFromFilepath()` imports a TMX file as a new translation
memory: it creates the import job, uploads the file, and waits for processing to
finish. The returned `TranslationMemoryJob` carries the ID of the new translation
memory. An import usually takes under a minute. The second argument is an
options array with the `ImportTranslationMemoryOptions` keys `DISPLAY_NAME` (name of
the new translation memory, defaults to the file name), `CONTENT_TYPE` (MIME type
of the file, used for the import job and the upload, default
`'application/xml'`), `TIMEOUT` (maximum time in seconds to wait) and
`EXTRA_BODY_PARAMETERS` (added last to the JSON body of the import request). A
string as the second argument is the display name, as in the released form;
pass the timeout as `TIMEOUT`.
If no file exists at the input file path, it throws an
`InvalidArgumentException` before sending any request. Every other failure
throws a `TranslationMemoryJobException`: an empty or unreadable file before any
request, with `jobId` and `job` `null`; a failure of the job creation, the
upload or the wait with `jobId` set once the job was created, so you can poll
or inspect it, and `job` set to the last status fetched (still `null` if the
upload fails).

```php
$job = $deeplClient->importTranslationMemoryFromFilepath('/path/to/legal.tmx', [
    ImportTranslationMemoryOptions::DISPLAY_NAME => 'Legal TM',
    ImportTranslationMemoryOptions::TIMEOUT => 300,
]);
echo "Created translation memory {$job->result()->translationMemoryId}\n";
echo "Skipped segments: {$job->result()->skippedSegmentCount}\n";
```

The three steps are also available separately, for example to upload the file
yourself or to poll for progress. `createTranslationMemoryImport()` returns an
upload URL that the file must be uploaded to before processing starts, then
`getTranslationMemoryJob()` reports the status. Note that the upload URL is a
pre-signed storage URL outside the DeepL API, so your authentication key is not
sent to it.

```php
$fileContent = file_get_contents('/path/to/legal.tmx');
$created = $deeplClient->createTranslationMemoryImport('legal.tmx', strlen($fileContent), [
    CreateTranslationMemoryImportOptions::DISPLAY_NAME => 'Legal TM',
]);
// Until the file is uploaded, the job status is 'awaiting_input'
$deeplClient->uploadTranslationMemoryFile($created, $fileContent);

$job = $deeplClient->waitUntilTranslationMemoryJobDone($created->jobId, [WaitOptions::TIMEOUT => 300]);
```

`createTranslationMemoryImport()` takes an options array with the
`CreateTranslationMemoryImportOptions` keys `CONTENT_TYPE`, `DISPLAY_NAME` and
`EXTRA_BODY_PARAMETERS` as its third argument;
the released positional form, a content type and a display name, is still
accepted. `uploadTranslationMemoryFile()` takes the file's MIME type as an
optional third argument, `'application/xml'` if omitted or `null`.

`waitUntilTranslationMemoryJobDone()` polls the job every 5 seconds until its
status is `completed`, and throws a `DeepLException` with the
API's error message if it is `failed` or `expired` (the file helpers wrap it in a
`TranslationMemoryJobException`). Any other status, including
one this library does not know, keeps polling, so pass a timeout in seconds, or
`[WaitOptions::TIMEOUT => seconds]`, as the second argument to bound
the wait; the wait never runs past it. `exportTranslationMemoryToFilepath()`
takes the same timeout as its third argument. The known
values are the `TranslationMemoryJobStatus` constants. Note that the job keeps
reporting `'awaiting_input'` for a while after the file has been uploaded,
because the API detects the upload asynchronously, and a job whose file is never
uploaded does not finish on its own.

#### Exporting a translation memory

`exportTranslationMemoryToFilepath()` exports a translation memory to a TMX file:
it creates the export job, waits for it to finish, and writes the result. If a
file already exists at the output path, or its directory does not exist or is not
writable, it throws a `TranslationMemoryJobException` with `jobId` and `job`
`null` before creating the export job. Every later failure, of the job
creation, the wait or the download, throws a `TranslationMemoryJobException`
with `jobId` set once the job was created and `job` set to the last status
fetched.

```php
$job = $deeplClient->exportTranslationMemoryToFilepath('YOUR_TM_ID', '/path/to/exported.tmx');
```

As with import, the individual steps are available separately. Note that the API
may reuse a previously completed export of an unchanged translation memory,
indicated by `reusedExisting`.

```php
$created = $deeplClient->createTranslationMemoryExport('YOUR_TM_ID');
echo $created->reusedExisting ? "Reused an existing export\n" : "Started a new export\n";
$job = $deeplClient->waitUntilTranslationMemoryJobDone($created->jobId);
$deeplClient->downloadTranslationMemoryExport($job, '/path/to/exported.tmx');
```

#### Deleting a translation memory

Use `deleteTranslationMemory()` to delete a translation memory by its ID or a
`TranslationMemoryInfo` object:

```php
$deeplClient->deleteTranslationMemory('YOUR_TM_ID');
```

#### Using a translation memory for translation

You can use translation memories for text translation by setting
`translationMemories` of the `customizations` option to up to 5
`TranslationMemoryCustomization` objects, each with the translation memory ID
or a `TranslationMemoryInfo` object. Optionally, set a threshold to control the
minimum similarity score for matches:

```php
// Using a translation memory ID
$result = $deeplClient->translateText(
    'Hello, world!',
    'en',
    'de',
    ['customizations' => new TranslationCustomizations(
        translationMemories: [new TranslationMemoryCustomization('tm-example-id-0001')]
    )]
);

// Using a TranslationMemoryInfo object with threshold
$translationMemories = $deeplClient->listTranslationMemories();
$result = $deeplClient->translateText(
    'Hello, world!',
    'en',
    'de',
    ['customizations' => new TranslationCustomizations(
        translationMemories: [new TranslationMemoryCustomization($translationMemories[0], 80)]
    )]
);
```

Translation memories are also supported for document translation. Set the
`translation_memory` option, or `translation_memory_ids` for up to 5 translation
memories (and optionally `translation_memory_threshold`), on `translateDocument()`
(or `translateDocumentUpload()`):

```php
$deeplClient->translateDocument(
    $inFile,
    $outFile,
    'de',
    'en-US',
    [
        'translation_memory_ids' => ['tm-example-id-0001', 'tm-example-id-0002'],
        'translation_memory_threshold' => 80,
    ]
);
```

### Example documents

Example documents are documents in your own style that DeepL uses as a
reference when translating into their language. Example documents are managed on
your account, each with a name and a uniquely-assigned ID. Only fully imported
documents exist as example documents; their content cannot be retrieved.

#### Importing an example document

`importExampleDocumentFromFilepath()` imports a file as a new example document:
it creates the import job, uploads the file, and waits for processing to finish.
The extension of the file name decides how the file is read. The returned
`ExampleDocumentJob` carries the ID of the new example document in
`exampleDocumentId()`. The second argument is an options array with the
`ImportExampleDocumentOptions` keys `DISPLAY_NAME` (name of the new example
document, defaults to the file name), `CONTENT_TYPE` (MIME type of the file,
declared on the import job and used for the upload; unset, none is declared and
the file is uploaded as `'application/octet-stream'`), `TIMEOUT` (maximum time
in seconds to wait) and `EXTRA_BODY_PARAMETERS` (added last to the JSON body of
the import request).
If no file exists at the input file path, it throws an
`InvalidArgumentException` before sending any request. Every other failure
throws an `ExampleDocumentJobException`: an invalid option or an empty or
unreadable file before any request, with `jobId` and `job` `null`; a failure of
the job creation, the upload or the wait with `jobId` set once the job was
created, and `job` set to the last status fetched (still `null` if the upload
fails). `skippedChunkCount` of the job result is the number of passages that
were not stored; a non-zero value does not mean the import failed.

```php
$job = $deeplClient->importExampleDocumentFromFilepath('/path/to/newsletter.txt', [
    ImportExampleDocumentOptions::DISPLAY_NAME => 'Member newsletter',
    ImportExampleDocumentOptions::TIMEOUT => 300,
]);
echo "Created example document {$job->exampleDocumentId()}\n";
```

The three steps are also available separately. `createExampleDocumentImport()`
takes the file name, its size in bytes and an options array with the
`CreateExampleDocumentImportOptions` keys `CONTENT_TYPE`, `DISPLAY_NAME` and
`EXTRA_BODY_PARAMETERS`, and returns an upload URL that the file must be
uploaded to with `uploadExampleDocumentFile()` (its optional third argument is
the MIME type, `'application/octet-stream'` if omitted or `null`). The upload
URL is a pre-signed storage URL outside the DeepL API, so your authentication
key is not sent to it. `getExampleDocumentJob()` reports the job status, and
`waitUntilExampleDocumentJobDone()` polls it every 5 seconds until it is
`completed`, throwing a `DeepLException` with the API's error message if it is
`failed` or `expired`. Pass a timeout in seconds, or
`[WaitOptions::TIMEOUT => seconds]`, as its second argument to bound the wait.
The known status values are the `ExampleDocumentJobStatus` constants; any other
value is kept as a string.

```php
$fileContent = file_get_contents('/path/to/newsletter.txt');
$created = $deeplClient->createExampleDocumentImport('newsletter.txt', strlen($fileContent), [
    CreateExampleDocumentImportOptions::DISPLAY_NAME => 'Member newsletter',
]);
$deeplClient->uploadExampleDocumentFile($created, $fileContent);
$job = $deeplClient->waitUntilExampleDocumentJobDone($created->jobId, [WaitOptions::TIMEOUT => 300]);
```

#### Listing, getting and deleting example documents

`listExampleDocuments()` returns one page of `ExampleDocumentInfo` objects,
newest first. It accepts the optional parameters `page` (0-indexed, default 0)
and `pageSize` (default 10). `getExampleDocument()` and
`deleteExampleDocument()` take an example document ID or an
`ExampleDocumentInfo` object. Deleting an example document that was already
deleted succeeds.

```php
foreach ($deeplClient->listExampleDocuments(0, 25) as $document) {
    echo "{$document->name} ({$document->exampleDocumentId}): {$document->sourceLanguage}\n";
}
$document = $deeplClient->getExampleDocument('YOUR_EXAMPLE_DOCUMENT_ID');
$deeplClient->deleteExampleDocument($document);
```

#### Using an example document for translation

Set `exampleDocumentIds` of the `customizations` option to example document IDs
or `ExampleDocumentInfo` objects. An example document applies to translations
into its `sourceLanguage`.

```php
$result = $deeplClient->translateText(
    'Thank you for your support.',
    'en',
    $document->sourceLanguage,
    ['customizations' => new TranslationCustomizations(exampleDocumentIds: [$document])]
);
```

### Admin API

The Admin API lets you manage the developer keys of your organization and
retrieve usage analytics. It requires an admin API key, which you can create in
the "Admin API Keys" tab of your DeepL account. Admin keys cannot be used for
translation, and developer keys cannot access the Admin API.

Create a `DeepLAdminClient` with your admin key. It uses the
`https://api.deepl.com` server by default and accepts the same options as the
`DeepLClient` constructor, see [Configuration](#configuration).

```php
$adminClient = new \DeepL\DeepLAdminClient('YOUR_ADMIN_KEY');
```

#### Managing developer keys

```php
$key = $adminClient->createDeveloperKey([
    \DeepL\CreateDeveloperKeyOptions::LABEL => 'Staging Team Key',
]);
echo "Created {$key->label} ({$key->keyId})\n";

foreach ($adminClient->listDeveloperKeys() as $existingKey) {
    echo "{$existingKey->label}: deactivated=" . ($existingKey->isDeactivated ? 'true' : 'false') . "\n";
}

$key = $adminClient->renameDeveloperKey($key, 'Production Team Key');

// Only the given limits change; the others keep their current value. null
// removes a limit and 0 blocks that usage. Here the character limit is set and
// the speech-to-text limit is removed.
$key = $adminClient->setDeveloperKeyUsageLimits($key, [
    \DeepL\DeveloperKeyUsageLimitsOptions::CHARACTERS => 500000,
    \DeepL\DeveloperKeyUsageLimitsOptions::SPEECH_TO_TEXT_MILLISECONDS => null,
]);

// Deactivation is permanent.
$adminClient->deactivateDeveloperKey($key);
```

`renameDeveloperKey()`, `setDeveloperKeyUsageLimits()` and
`deactivateDeveloperKey()` accept either a key ID or a `DeveloperKey` object,
and return the updated `DeveloperKey`. The usage limits are also available for
speech-to-speech (`SPEECH_TO_SPEECH_MILLISECONDS`). Any other key in the limits
array of `setDeveloperKeyUsageLimits()` throws an `InvalidArgumentException`
before the request; send other fields with
`DeveloperKeyOptions::EXTRA_BODY_PARAMETERS`.

`createDeveloperKey()` takes an options array with the `CreateDeveloperKeyOptions`
keys: `LABEL`, the label of the new key (the API uses "DeepL API Key" if it is
not set), and `EXTRA_BODY_PARAMETERS`. `deactivateDeveloperKey()`,
`renameDeveloperKey()` and `setDeveloperKeyUsageLimits()` take an optional
trailing options array with `DeveloperKeyOptions::EXTRA_BODY_PARAMETERS`. The
extra body parameters are an associative array added to the JSON request body
after the library's fields, replacing fields with the same key.

`DeveloperKey::$label`, `DeveloperKey::$usageLimits` and `KeyUsage::$apiKeyLabel`
are `null` when the API response does not include them.

To avoid duplicate keys, `createDeveloperKey()` is retried only when the
request was not processed, like every function that creates a resource (see
[Request retries](#request-retries)).

#### Retrieving usage analytics

`getUsageAnalytics()` returns an `AdminUsageReport` for a date range. Dates are
UTC calendar days, and both the start and the end day are included. Pass
`YYYY-MM-DD` strings or `DateTimeInterface` objects. For a `DateTimeInterface`,
the library uses the UTC date of that moment, so local midnight in UTC+2
(`2026-10-20T00:00+02:00`) is sent as `2026-10-19`; your object is not
modified. The API requires the end date to be after the start date, so a report
covers at least two days, and at most 366 days after it. A date string that is
not a valid `YYYY-MM-DD` date throws an `InvalidArgumentException` before the
request is sent; the API rejects invalid ranges.
The same rules apply to `getCustomTagUsageAnalytics()`.
Timestamps in the reports without a time zone are in UTC. Use
the `groupBy` argument to break the usage down by key
(`AdminUsageGroupBy::KEY`, see `keyUsages`) or by key and day
(`AdminUsageGroupBy::KEY_AND_DAY`, see `keyAndDayUsages`).
`AdminUsageReport::$totalUsage` and `AdminUsageBreakdown::$speechToSpeechMinutes`
are `null` when the API response does not include them.

```php
$report = $adminClient->getUsageAnalytics(
    '2026-06-01',
    '2026-07-01',
    \DeepL\AdminUsageGroupBy::KEY
);
if ($report->totalUsage !== null) {
    echo "Total characters: {$report->totalUsage->totalCharacters}\n";
}
foreach ($report->keyUsages as $keyUsage) {
    echo "{$keyUsage->apiKeyLabel}: {$keyUsage->usage->totalCharacters}\n";
}
```

`getCustomTagUsageAnalytics()` returns a `CustomTagUsageReport` with the
usage per custom tag. Use the `aggregateBy` argument to choose between the
whole period (`CustomTagUsageAggregateBy::PERIOD`, the default) and per-day
usage (`CustomTagUsageAggregateBy::DAY`). The results are paginated: pass the
`nextPage` value of a report as `page` to get the next page.
`CustomTagUsageBreakdown::$speechToSpeechMinutes` is `null` when the API
response does not include it.

```php
$page = null;
do {
    $report = $adminClient->getCustomTagUsageAnalytics('2026-06-01', '2026-07-01', null, $page);
    foreach ($report->usage as $tagUsage) {
        echo "{$tagUsage->customTag}: {$tagUsage->breakdown->totalCharacters}\n";
    }
    $page = $report->nextPage;
} while ($page !== null);
```

`getLanguagePairUsageAnalytics()` returns a `LanguagePairUsageReport` with the
usage per source and target language pair, in `languagePairUsages`. Dates are
passed as for `getUsageAnalytics()`, but the API requires the start date to be
no later than the current UTC day and at most 63 days in the past, and rejects
other ranges with a `DeepLException`; data runs up to the previous UTC day.
Use the `groupBy` argument (`LanguagePairUsageGroupBy::KEY`) to split the usage
by API key, which sets `LanguagePairUsage::$apiKey` and `$apiKeyLabel`
(`-` and `unknown` for keys no longer on the account), and the `aggregateBy`
argument (`CustomTagUsageAggregateBy::PERIOD`, the default, or
`CustomTagUsageAggregateBy::DAY`, which sets `$usageDate`). `groupBy` is an
empty array when the request had no `groupBy`. The results are paginated like
the custom tag report. Accounts without language pair-level data get an empty
`languagePairUsages`.

```php
$report = $adminClient->getLanguagePairUsageAnalytics(
    '2026-10-01',
    '2026-10-14',
    \DeepL\LanguagePairUsageGroupBy::KEY,
    \DeepL\CustomTagUsageAggregateBy::DAY
);
foreach ($report->languagePairUsages as $pairUsage) {
    echo "{$pairUsage->sourceLanguage}->{$pairUsage->targetLanguage} {$pairUsage->apiKeyLabel}: "
        . "{$pairUsage->usage->totalCharacters}\n";
}
```

### Writing a Plugin

If you use this library in an application, please identify the application with
the `app_info` DeeplClientOption, which needs the name and version of the app:

```php
$options = ['app_info' => new \DeepL\AppInfo('my-custom-php-chat-client', '1.2.3')];
$deeplClient = new \DeepL\DeepLClient('YOUR_AUTH_KEY', $options);
```

This information is passed along when the library makes calls to the DeepL API.
Both name and version are required. Please note that setting the `User-Agent` header
via the `headers` DeeplClientOption will override this setting, if you need to use this,
please manually identify your Application in the `User-Agent` header.

### Configuration

The `DeepLClient` constructor accepts configuration options as a second argument,
for example:

```php
$options = [ 'max_retries' => 5, 'timeout' => 10.0 ];
$deeplClient = new \DeepL\DeepLClient('YOUR_AUTH_KEY', $options);
```

Provide the options as an associative array with the following keys: 

- `max_retries`: the maximum number of retries after the first attempt of an
    HTTP request, per function call. By default, 5 retries are made, so a
    request is sent at most 6 times; `0` disables retries, and a negative value
    throws an `InvalidArgumentException`. See
    [Request retries](#request-retries).
- `timeout`: the number of seconds used as connection timeout for each
    HTTP request retry. The default value is `10.0` (10 seconds).
- `server_url`: `string` containing the URL of the DeepL API, can be overridden
    for example for testing purposes. By default, the URL is selected based on
    the user account type (free or paid). It must be an absolute `http` or
    `https` URL with a host, such as `http://localhost:3000`; a port and a path
    are allowed. Any other value, such as `api.deepl.com` without a scheme,
    throws an `InvalidArgumentException` when the client is constructed.
- `headers`: extra HTTP headers attached to every HTTP request. By default, no
    extra headers are used. Note that Authorization and User-Agent headers are
    added automatically but may be overridden by this option. Header names are
    compared case-insensitively, so `user-agent` replaces the default
    `User-Agent`. `Content-Type`, `Content-Length`, `Transfer-Encoding` and
    `Host` are ignored.
- `proxy`: specify a proxy server URL: a host with an `http`, `https`,
    `socks4`, `socks4a`, `socks5` or `socks5h` scheme, or a `host:port` without
    a scheme, which is used as `http`. Any other value, such as an empty string,
    another scheme or a URL without a host, throws an `InvalidArgumentException`
    when the client is constructed.
- `logger`: specify a [`PSR-3` compatible logger][PSR-3-logger] that the library
    should log messages to.

The `DeepLClientOptions` class defines constants for the options above. An
option key that is not one of them throws an `InvalidArgumentException` when
the client is constructed.

#### Proxy configuration

You can configure a proxy using the `proxy` option when constructing a
`DeepLClient`:

```php
$proxy = 'http://user:pass@10.10.1.10:3128';
$deeplClient = new \DeepL\DeepLClient('YOUR_AUTH_KEY', ['proxy' => $proxy]);
```

The proxy option is used for the `CURLOPT_PROXY` option when preparing the cURL
request, see the [documentation for cURL][curl-proxy-docs].

#### Logging

To enable logging, specify a [`PSR-3` compatible logger][PSR-3-logger] as the
`'logger'` option in the `DeepLClient` configuration options.

#### Anonymous platform information

By default, we send some basic information about the platform the client library is running on with each request: the User-Agent header has the form `deepl-php/<version> (<os> <os-release> <os-version> <machine>) php/<version>`, see [here for an explanation](https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/User-Agent). This data is completely anonymous and only used to improve our product, not track any individual users. If you do not wish to send this data, you can opt-out when creating your `DeepLClient` object by setting the `send_platform_info` flag in the options like so:

```php
$deeplClient = new \DeepL\DeepLClient('YOUR_AUTH_KEY', ['send_platform_info' => false]);
```

You can also customize the `User-Agent` header completely by setting its value explicitly in the options via the `headers` field (this overrides the `send_platform_info` option). For example::

```php
$headers = [
    'User-Agent' => 'my-custom-php-client',
];
$deeplClient = new \DeepL\DeepLClient('YOUR_AUTH_KEY', ['headers' => $headers]);
```

### Custom HTTP client

If you want to set specific HTTP options that we don't expose (or otherwise want more control over the API calls by the library), you can configure the library to use a PSR-18 compliant HTTP client of your choosing.
For example, in order to use a connect timeout of 5.2 seconds and read timeout of 7.4 seconds while using a proxy with [Guzzle](https://github.com/guzzle/guzzle):

```php
$client = new \GuzzleHttp\Client([
    'connect_timeout' => 5.2,
    'read_timeout' => 7.4,
    'proxy' => 'http://localhost:8125'
]);
$deeplClient = new \DeepL\DeepLClient('YOUR_AUTH_KEY', [DeepLClientOptions::HTTP_CLIENT => $client]);
$deeplClient->getUsage(); // Or a translate call, etc
```

A custom HTTP client owns its timeouts and proxy: the `timeout` and `proxy`
options are ignored with it, so the per-attempt timeout and its extension up to
the next retry are not applied. Retries and `max_retries` still apply.

### Request retries

Requests to the DeepL API that fail due to transient conditions will be retried:
HTTP 429, any 5xx status, and network failures such as DNS resolution errors,
refused connections, timeouts, connection resets (also during the TLS handshake)
and broken pipes, also on the way to a proxy and inside its tunnel. An error
answer from the proxy (a non-2xx answer to `CONNECT`, 407 included) and a TLS
error (alert, wrong version, certificate) are not retried. A response body cut
off mid-read (cURL errors 18 and 92) is retried as well, except for the
functions that create a resource listed below; a downloaded file is rewritten
from the start on each attempt. If no attempt succeeds, a `ConnectionException`
with `shouldRetry` set to `true` is thrown.

To avoid creating duplicates, functions that create a resource are retried only
when the request was not processed: after HTTP 429, or when the connection
failed before any byte of the request was written (a DNS resolution failure of
the host or proxy, a refused connection, a reset by the proxy before it
answered, a reset during the TLS handshake, or a timeout while connecting, in
the TLS handshake or in the proxy tunnel). These are `translateDocumentUpload()`
(and the upload of `translateDocument()`), `createGlossary()`,
`createGlossaryFromCsv()`, `createMultilingualGlossary()`,
`createMultilingualGlossaryFromCsv()`, `createSpokenTerms()`,
`createStyleRule()`, `createStyleRuleCustomInstruction()`,
`createStyleProfile()`, `createTranslationMemoryImport()`,
`createTranslationMemoryExport()` and `createDeveloperKey()`. With a custom HTTP
client, only HTTP 429 is retried for them. When one of them fails, the
exception's `shouldRetry` is `true` only for these failures and for a response
body cut off mid-read; after a 5xx status, a timeout after the request was
written, an empty reply, a reset connection or a broken pipe it is `false`, as
the resource may already have been created.

The maximum number of
retries after the first attempt can be configured when constructing the `DeepLClient` object using the
`max_retries` option. The timeout for each request attempt may be controlled
using the `timeout` option. An exponential-backoff strategy is used, so
requests that fail multiple times will incur delays.

## Issues

If you experience problems using the library, or would like to request a new
feature, please open an [issue][issues].

## Development

We welcome Pull Requests, please read the
[contributing guidelines](CONTRIBUTING.md).

### Tests

The tests are split into two suites that must run in separate processes.

The offline suite in `tests/Offline` needs no API key and no network. It sends
the requests of the SDK to an in-process HTTP client and checks each request,
and it also covers errors, retries and polling. It is the default suite:

```bash
vendor/bin/phpunit --testsuite offline
```

The real-API suite in `tests/RealApi` sends one request per endpoint to the
DeepL API, using the auth key defined by the `DEEPL_AUTH_KEY` environment
variable. The Admin API tests also need an admin API key in the
`DEEPL_ADMIN_KEY` environment variable. Set `DEEPL_SERVER_URL` to use another
server than the default one:

```bash
DEEPL_AUTH_KEY=your-key DEEPL_ADMIN_KEY=your-admin-key vendor/bin/phpunit --testsuite realApi
```

Be aware that the real-API tests make DeepL API requests that contribute
toward your API usage. The resources they create are named
`sdktest-php-<date>-<random>-<label>` and are deleted at the end of each test.

### Formatting and fixing code

For formatting and fixing code style issues, run this command:

```bash
./vendor/bin/phpcbf
./vendor/bin/phpcs
```

[api-docs]: https://www.deepl.com/docs-api?utm_source=github&utm_medium=github-php-readme

[api-docs-csv-format]: https://www.deepl.com/docs-api/managing-glossaries/supported-glossary-formats/?utm_source=github&utm_medium=github-php-readme

[api-docs-context-param]: https://www.deepl.com/docs-api/translating-text/?utm_source=github&utm_medium=github-php-readme

[api-docs-glossary-lang-list]: https://www.deepl.com/docs-api/managing-glossaries/?utm_source=github&utm_medium=github-php-readme

[create-account]: https://www.deepl.com/pro?utm_source=github&utm_medium=github-php-readme#developer

[curl-proxy-docs]: https://www.php.net/manual/en/function.curl-setopt.php

[issues]: https://github.com/DeepL/deepl-php/issues

[php-version-list]: https://www.php.net/supported-versions.php

[pro-account]: https://www.deepl.com/pro-account/?utm_source=github&utm_medium=github-php-readme

[PSR-3-logger]: http://www.php-fig.org/psr/psr-3/
