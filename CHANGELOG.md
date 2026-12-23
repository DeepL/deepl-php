# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.3.0] - 2026-12-23
### Added
- Added the `TranslateDocumentOptions::TRANSLATION_MEMORY_IDS` and
  `TranslateDocumentOptions::CUSTOM_INSTRUCTIONS` options of document
  translation: up to 5 translation memories (IDs or `TranslationMemoryInfo`)
  and custom instructions. `TRANSLATION_MEMORY_THRESHOLD` now also works with
  a non-empty `TRANSLATION_MEMORY_IDS` instead of `TRANSLATION_MEMORY`.

## [2.2.0] - 2026-12-11
### Added
- Added the `TranslateTextOptions::SHOW_TRANSLATION_MEMORY_MATCHES` option of
  `translateText()` and `TextResultCustomizations::$translationMemoryMatches`,
  the translation memory segments used for each text, with the new classes
  `TranslationMemoryMatch` and `TextRange`.
- Added the `TranslateTextOptions::CUSTOMIZATIONS` option of `translateText()`,
  set to a `TranslationCustomizations` (glossaries, style rule, custom
  instructions, translation memories as `TranslationMemoryCustomization`,
  example document IDs and `onNoMatch`, see `OnNoMatch`).
  Combined with `GLOSSARY`, `GLOSSARY_IDS`, `STYLE_RULE`, `STYLE_PROFILE`,
  `TRANSLATION_MEMORY`, `TRANSLATION_MEMORY_THRESHOLD` or `CUSTOM_INSTRUCTIONS`
  it throws the new `CustomizationsConflictException` before sending a request.
- Added example documents: `listExampleDocuments()`, `getExampleDocument()`,
  `deleteExampleDocument()`, `createExampleDocumentImport()`,
  `uploadExampleDocumentFile()`, `importExampleDocumentFromFilepath()`,
  `getExampleDocumentJob()` and `waitUntilExampleDocumentJobDone()`, with the
  new classes `ExampleDocumentInfo`, `ExampleDocumentImport`,
  `ExampleDocumentJob`, `ExampleDocumentJobResult`, `ExampleDocumentJobStatus`,
  `ExampleDocumentJobException`, `CreateExampleDocumentImportOptions` and
  `ImportExampleDocumentOptions`. `TranslationCustomizations::$exampleDocumentIds`
  also takes `ExampleDocumentInfo` objects.
- Added `TextResult::$customizations`, a `TextResultCustomizations` with the
  applied glossary IDs, the skipped translation memories
  (`SkippedTranslationMemory`) and whether the translation memory search was
  capped.
- Added `DeepLAdminClient::getLanguagePairUsageAnalytics()` to retrieve usage
  statistics per source and target language pair, with the new classes
  `LanguagePairUsageReport`, `LanguagePairUsage` and `LanguagePairUsageGroupBy`.

### Deprecated
- `TranslateTextOptions::GLOSSARY`, `GLOSSARY_IDS`, `STYLE_RULE`,
  `TRANSLATION_MEMORY`, `TRANSLATION_MEMORY_THRESHOLD` and
  `CUSTOM_INSTRUCTIONS` are deprecated, use
  `TranslateTextOptions::CUSTOMIZATIONS` instead. They will be removed in the
  next major version. Using one raises an `E_USER_DEPRECATED` notice once per
  process. `TranslateDocumentOptions` is unchanged.

## [2.1.0] - 2026-12-07
### Changed
- The package is published on Packagist as `deepl/deepl-php`.
  `deeplcom/deepl-php` receives no new versions; replace it in `composer.json`.
  The `DeepL\` namespace and the API are unchanged.

### Fixed
- The README links to the DeepL GitHub organization,
  `github.com/DeepL`, instead of the former `github.com/DeepLcom`.

## [2.0.0] - 2026-11-24
See [Upgrading to 2.0.0](upgrading_to_v2.md) for a guide to the breaking changes since 1.21.0.

### Added
- Added a trailing options array with
  `MultilingualGlossaryOptions::EXTRA_BODY_PARAMETERS` to
  `createMultilingualGlossary()`, `createMultilingualGlossaryFromCsv()`,
  `updateMultilingualGlossary()` and `replaceMultilingualGlossaryDictionary()`.
- Added a trailing options array to `createStyleRule()`
  (`CreateStyleRuleOptions`), `updateStyleRuleName()`
  (`UpdateStyleRuleNameOptions`), `updateStyleRuleConfiguredRules()`
  (`UpdateStyleRuleConfiguredRulesOptions`, as further keys of the configured
  rules), `createStyleRuleCustomInstruction()`
  (`CreateStyleRuleCustomInstructionOptions`) and
  `updateStyleRuleCustomInstruction()`
  (`UpdateStyleRuleCustomInstructionOptions`), each with `EXTRA_BODY_PARAMETERS`.
- `getStyleRuleCustomInstruction()`, `updateStyleRuleCustomInstruction()` and
  `deleteStyleRuleCustomInstruction()` accept a `CustomInstruction` as well as
  its ID.
- Added `CreateTranslationMemoryImportOptions`, `ImportTranslationMemoryOptions`
  and `WaitOptions`. `createTranslationMemoryImport()` accepts a
  `CreateTranslationMemoryImportOptions` array (`CONTENT_TYPE`, `DISPLAY_NAME`,
  `EXTRA_BODY_PARAMETERS`) as its third argument; the positional form remains.
  `importTranslationMemoryFromFilepath()` accepts an
  `ImportTranslationMemoryOptions` array (`CONTENT_TYPE`, `DISPLAY_NAME`,
  `TIMEOUT`, `EXTRA_BODY_PARAMETERS`) as its second; a string there is still the
  display name. `CONTENT_TYPE` is used for both the import job and the upload.
  `waitUntilTranslationMemoryJobDone()` and `exportTranslationMemoryToFilepath()`
  accept `[WaitOptions::TIMEOUT => seconds]` in place of the timeout.
- The `MultilingualGlossaryDictionaryEntries` constructor accepts
  `GlossaryEntries` as well as an array.

### Changed
- **Breaking:** `updateMultilingualGlossary($glossary, $name, $dictionaries)` takes
  `($glossary, array $options = [])`. Replace
  `updateMultilingualGlossary($g, $name, $dicts)` with
  `updateMultilingualGlossary($g, [MultilingualGlossaryOptions::NAME => $name, MultilingualGlossaryOptions::DICTIONARIES => $dicts])`.
- **Breaking:** `deleteMultilingualGlossaryDictionary()` takes
  `($glossary, $sourceLang, $targetLang)`, or
  `($glossary, MultilingualGlossaryDictionaryInfo $dictionary)`. Replace
  `deleteMultilingualGlossaryDictionary($g, null, 'en', 'de')` with
  `deleteMultilingualGlossaryDictionary($g, 'en', 'de')`.
- **Breaking:** `MultilingualGlossaryDictionaryEntries::$entries` is a `GlossaryEntries`
  instead of an array. Replace `$dictionary->entries` with
  `$dictionary->entries->getEntries()`.
- **Breaking:** `RephraseTextOptions` no longer extends `TranslateTextOptions`; it only
  defines `WRITING_STYLE`, `TONE` and `EXTRA_BODY_PARAMETERS`, the options
  `rephraseText()` reads. Use `TranslateTextOptions` for the translate option
  constants.
- **Breaking:** `Usage::anyLimitReached()` is replaced by `Usage::anyCharacterLimitReached()`:
  true if the account's character limit (`character`) or this API key's
  character limit (`apiKeyCharacter`) is reached. The speech minutes are not
  checked. Replace `$usage->anyLimitReached()` with
  `$usage->anyCharacterLimitReached()`.
- **Breaking:** The `formality` and `split_sentences` values are sent as given instead of
  lower-cased; the API rejects upper-case values. Pass them in lower case, for
  example with the `Formality` and `SentenceSplittingMode` constants.
- **Breaking:** Subclasses of `DeepLClient` that override `createMultilingualGlossary()`,
  `createMultilingualGlossaryFromCsv()`, `updateMultilingualGlossary()`,
  `replaceMultilingualGlossaryDictionary()`,
  `deleteMultilingualGlossaryDictionary()`, the style rule methods above,
  `getStyleRuleCustomInstruction()`, `deleteStyleRuleCustomInstruction()`, or
  `createTranslationMemoryImport()`, `importTranslationMemoryFromFilepath()`,
  `waitUntilTranslationMemoryJobDone()` and
  `exportTranslationMemoryToFilepath()` must update their signatures.
- **Breaking:** PHP 8.0 or later is required; support for PHP 7.3 and 7.4 is dropped.
  Users on PHP 7 must upgrade PHP before updating, or stay on the 1.x
  releases.
- `composer.json` requires `psr/http-client-implementation` and
  `psr/http-factory-implementation` `^1.0` instead of `*`. Both PSR interfaces
  only have a 1.x major, so every implementation that 1.21.0 accepted still
  satisfies it.
- **Breaking:** An HTTP 404 response on the v2 and v3 glossary endpoints throws
  `NotFoundException` with the message `Not found, ...` instead of
  `GlossaryNotFoundException` with `Glossary not found, ...`. So does
  `getMultilingualGlossaryDictionaryEntries()` when the glossary has no
  dictionary for the language pair. Code that catches `NotFoundException` or
  `DeepLException` is unaffected.
- **Breaking:** The `split_sentences` values `'on'`, `'default'` and `'off'` are no longer
  translated to `'1'` and `'0'`; they are sent as given, and the API rejects
  `'on'` and `'default'`. Use `SentenceSplittingMode::ALL` (`'1'`) or
  `SentenceSplittingMode::OFF` (`'0'`).
- **Breaking:** `DeepLClient::buildRephraseBodyParams()` is private. It was an internal
  request builder; call `rephraseText()`.
- `GlossaryUtils` is marked `@internal` and is not part of the public API. Use
  `GlossaryEntries::fromTsv()`, `GlossaryEntries::fromEntries()` and
  `GlossaryEntries::convertToTsv()`.
- **Breaking:** The protected `DeepLClient::checkStatusCode()` no longer has the third
  parameter `$usingGlossary`. A third argument is ignored. Overrides no longer
  receive `$usingGlossary`; the SDK calls it with two arguments.
  Remove the third parameter from overrides.
- **Breaking:** `ClientUtils::checkStatusCode()` no longer has the third parameter
  `$usingGlossary`.
- **Breaking:** `StyleRuleInfo::$configuredRules` is the `configured_rules` array as the
  API returns it (category => rule => value, snake_case keys) instead of a
  `ConfiguredRules` object; categories the SDK did not know are no longer
  dropped. Replace `$info->configuredRules->datesAndTimes` with
  `$info->configuredRules['dates_and_times']`, and likewise for the other
  categories. The `StyleRuleInfo` constructor takes this array.
- **Breaking:** `translateDocument()`, `translateDocumentUpload()` and
  `importTranslationMemoryFromFilepath()` throw `\InvalidArgumentException`
  when no file exists at the input file path, before any request is sent.
  Previously `translateDocument()` threw `DocumentTranslationException`,
  `importTranslationMemoryFromFilepath()` threw `DeepLException`, and
  `translateDocumentUpload()` did not check and failed in the transport. Catch
  `\InvalidArgumentException` for a missing input file.
- **Breaking:** `TranslationMemoryJob::done()` and `TranslationMemoryJobResult::done()` return
  true only for the status `completed`, as `DocumentStatus::done()` does;
  `failed` and `expired` jobs return false. Code that used `done()` to detect
  any finished job must check `done() || !ok()`.
- **Breaking:** every function that creates a resource is retried only when the
  request was not processed, as `createDeveloperKey()` already was: after HTTP
  429, or a failure while connecting, before any byte of the request was written
  (a DNS failure of the host or proxy, a refused connection, a reset by the
  proxy before it answered, a timeout while connecting, in the TLS handshake or
  in the proxy tunnel). A 5xx response, a read timeout or a reset connection is
  no longer retried, so the resource is not created twice. This applies to
  `translateDocumentUpload()` (the upload of `translateDocument()`),
  `createGlossary()`, `createGlossaryFromCsv()`, `createMultilingualGlossary()`,
  `createMultilingualGlossaryFromCsv()`, `createSpokenTerms()`,
  `createStyleRule()`, `createStyleRuleCustomInstruction()`,
  `createStyleProfile()`, `createTranslationMemoryImport()` and
  `createTranslationMemoryExport()`. With a custom HTTP client only HTTP 429 is
  retried for them. Catch the exception and check whether the resource exists
  before creating it again.
- **Breaking:** a response body cut off mid-read (cURL errors 18 and 92, for
  example a short body or an HTTP/2 stream reset) is retried like a reset
  connection, except by the functions that create a resource. If no attempt
  succeeds, the `ConnectionException` has `shouldRetry` set to `true` instead
  of `false`. A download to a file rewrites the file from the start on each
  attempt.
  Check `shouldRetry` before retrying such a failure yourself.
- **Breaking:** when a function that creates a resource fails, the exception's
  `shouldRetry` is `true` only if the request was not processed (HTTP 429, or a
  failure while connecting, before the request was written) or the response body
  was cut off mid-read. After a 5xx status, a timeout after the request was
  written, an empty reply, a reset connection or a broken pipe it is `false`
  instead of `true`, as repeating the request may create a duplicate. This
  applies to the functions listed above and to `createDeveloperKey()`, and to
  the `DocumentTranslationException` of a failed `translateDocument()` upload.
  Check whether the resource exists before creating it again when `shouldRetry` is `false`.
- **Breaking:** a failure on the way to a proxy is retried like one on a direct
  connection, and an error answer from the proxy is not. A proxy whose name
  cannot be resolved (`CURLE_COULDNT_RESOLVE_PROXY`) is now retried; 1.21.0 did
  not retry it. A non-2xx answer to `CONNECT`, 407 included, is no longer
  retried, and its `ConnectionException` has `shouldRetry` `false`.
  `createDeveloperKey()` is now also retried after a timeout in the TLS
  handshake or the proxy tunnel, and after a proxy that reset or closed the
  connection before answering, because the request was not sent. Before, it
  threw the `ConnectionException` at once, without retrying (for a timeout,
  depending on the libcurl version). A reset or other socket failure
  during the TLS handshake (`CURLE_SSL_CONNECT_ERROR` with an OS error) is now
  retried like other connection failures; a TLS error (alert, wrong version,
  certificate) is still not retried.
  Fix the proxy setting instead of retrying an error answer from the proxy.
- **Breaking:** every argument check throws PHP's `\InvalidArgumentException`
  instead of `DeepLException`, before any request is sent: an empty auth or
  admin key, an invalid `server_url` or negative `max_retries` option, an empty
  language code, text, name, label, prompt or resource ID, `glossary` together
  with `glossary_ids`, more than 5 glossary IDs, an invalid
  `translation_memory_threshold`, an invalid glossary or spoken terms term,
  empty glossary entries, a `contentLength` that is not positive, an invalid
  admin date, an `EXTRA_BODY_PARAMETERS` value of a document translation that
  cannot be JSON-encoded, and an unknown option key. `InvalidArgumentException` is not a
  `DeepLException`: to keep handling these errors, also catch
  `\InvalidArgumentException`. API, I/O and wait failures, and an export job
  without a download URL passed to `downloadTranslationMemoryExport()`, still
  throw `DeepLException`;
  `translateDocument()` still wraps the argument errors of its upload in a
  `DocumentTranslationException`.
- **Breaking:** `translateText()`, `rephraseText()` and `correctText()` throw an
  `\InvalidArgumentException` for an empty text, alone or in the array, before
  any request is sent. `translateText()` and `rephraseText()` sent it, and
  `correctText()` only rejected a single empty string.
  Remove empty texts before the call.
- **Breaking:** The multilingual glossary functions that take a glossary
  (`getMultilingualGlossary()`, `updateMultilingualGlossary()`,
  `updateMultilingualGlossaryName()`, the dictionary update, replace, entries
  and delete functions, and `deleteMultilingualGlossary()`) and the spoken
  terms functions that take a spoken terms collection (`getSpokenTerms()`,
  `updateSpokenTerms()`, `deleteSpokenTerms()`, `getSpokenTermsEntries()`,
  `replaceSpokenTermsList()`, `deleteSpokenTermsList()`) throw an
  `\InvalidArgumentException` for an empty ID, or an object with an empty ID,
  before any request is sent. `MultilingualGlossaryInfo::getGlossaryId()` and
  `SpokenTerms::getSpokenTermsId()` throw it too.
  Catch `\InvalidArgumentException` for these.
- **Breaking:** `updateMultilingualGlossaryName()` throws an `\InvalidArgumentException` for
  an empty name, `createMultilingualGlossary()` for an empty dictionary list,
  and `deleteMultilingualGlossaryDictionary()` for an empty source or target
  language, also from a `MultilingualGlossaryDictionaryInfo`, before any
  request is sent.
  Catch `\InvalidArgumentException` for these.
- **Breaking:** `translateDocument()` throws a `DocumentTranslationException` with
  a `null` handle before uploading if the output file's directory does not
  exist or is not writable. Before, the document was uploaded and translated
  and the download failed, with the handle set.
  Create the output directory before the call.
- **Breaking:** `translateDocumentUpload()` throws a `DeepLException` before any
  request is sent if the input path is a directory or the file cannot be read.
  Before, the built-in cURL transport sent the request and failed with a
  `ConnectionException`.
  Catch `DeepLException` for an unreadable input file.
- **Breaking:** `translateText()`, `translateDocumentUpload()`,
  `translateDocumentWaitUntilDone()`, `rephraseText()`, `correctText()`,
  `getLanguagesForResource()` (options array form) and
  `listTranslationMemorySegments()` throw an `\InvalidArgumentException` for an
  option key that is not a constant of their options class
  (`TranslateTextOptions`, `TranslateDocumentOptions`, `RephraseTextOptions`,
  `CorrectTextOptions`, `GetLanguagesForResourceOptions`,
  `TranslationMemorySegmentsOptions`), before any request is sent; unknown
  keys were ignored. `translateDocument()` wraps it in a
  `DocumentTranslationException`. Pass extra request fields with
  `EXTRA_BODY_PARAMETERS`.
- **Breaking:** the `DeepLClient` and `DeepLAdminClient` constructors throw an
  `\InvalidArgumentException` for a `proxy` option that cURL cannot use: a
  value that is not a string, an empty string, a value with whitespace, a
  scheme other than `http`, `https`, `socks4`, `socks4a`, `socks5` and
  `socks5h`, or a URL without a host. Before, an empty string meant no proxy,
  a non-string value raised a `TypeError`, and other such values were passed
  to cURL so that every request failed with a `ConnectionException`. A
  `host:port` without a scheme is still accepted and used as `http`.
  Remove an empty `proxy` option or pass a valid proxy URL.
- **Breaking:** added `TranslationMemoryJobException`, a `DeepLException` with an
  optional `jobId` and `job`. `importTranslationMemoryFromFilepath()` and
  `exportTranslationMemoryToFilepath()` wrap every failure in it, except a
  missing input file, which still throws `\InvalidArgumentException`
  unwrapped. Wrapped failures include invalid options, an empty or unreadable
  input file, an existing or unwritable output path, a failed job creation,
  upload or download, and a job that fails, expires or times out. `jobId` is
  set as soon as the job was created; `job` is the last `TranslationMemoryJob`
  status the helper fetched, `null` before the first status check; both are
  `null` for a failure before the job was created. `httpStatusCode` and
  `shouldRetry` are copied from a `DeepLException` cause, which `getPrevious()`
  returns. Code that catches `DeepLException` still catches it; code that
  catches a subclass such as `NotFoundException` or `\InvalidArgumentException`
  from these two functions must catch `TranslationMemoryJobException` and check `getPrevious()`.
- `rephraseText()` and `correctText()` throw an `InvalidContentException`
  (a `DeepLException`) if an improvement in the response lacks
  `detected_source_language` or `target_language`, instead of a plain
  `DeepLException`.
- **Breaking:** the `DeepLClient` and `DeepLAdminClient` constructors throw an
  `\InvalidArgumentException` (`Unknown client option: <key>`) for an option
  key that is not a `TranslatorOptions` constant, instead of logging a warning
  and ignoring it.
  Remove option keys that are not `TranslatorOptions` constants.
- **Breaking:** `DeepLAdminClient::setDeveloperKeyUsageLimits()` throws an
  `\InvalidArgumentException` (`Unknown developer key usage limit: <key>`)
  before the request for a key of the limits array other than the
  `DeveloperKeyUsageLimitsOptions` constants, `'key_id'` included, instead of
  sending it as given (or dropping `'key_id'`). Send other fields with
  `DeveloperKeyOptions::EXTRA_BODY_PARAMETERS`.
- **Breaking:** `translateDocumentWaitUntilDone()` accepts only
  `TranslateDocumentOptions::TIMEOUT` and throws an `\InvalidArgumentException`
  (`Unknown translate document wait option: <key>`) for any other key, such as
  `FORMALITY`, instead of accepting and ignoring every
  `TranslateDocumentOptions` key.
  Pass only `TIMEOUT`.
- **Breaking:** `translateDocumentWaitUntilDone()` treats a negative `timeout` as
  expired: it requests the status once and throws the timeout `DeepLException`
  if the translation is not done, instead of throwing a `DeepLException`
  (`timeout must be a non-negative number of seconds`) before any request. Through `translateDocument()`
  this is a `DocumentTranslationException` with the handle set.
  Pass a timeout of 0 or more.
- **Breaking:** the second parameter of `waitUntilTranslationMemoryJobDone()` and
  the third parameter of `exportTranslationMemoryToFilepath()` are named
  `$options` instead of `$timeout`. They still take the timeout in seconds or
  `[WaitOptions::TIMEOUT => seconds]`. Replace the PHP 8 named argument
  `timeout: 300` with `options: 300`, or pass it positionally.
- **Breaking:** the second parameter of `importTranslationMemoryFromFilepath()` and
  the third parameter of `createTranslationMemoryImport()` are named
  `$options` instead of `$displayName` and `$contentType`; replace the named
  arguments `displayName:` and `contentType:` with `options:`, or pass the
  value positionally.
- **Breaking:** `importTranslationMemoryFromFilepath()` no longer has the third
  parameter `$timeout`. Replace
  `importTranslationMemoryFromFilepath($file, 'Legal TM', 300)` with
  `importTranslationMemoryFromFilepath($file, [ImportTranslationMemoryOptions::DISPLAY_NAME => 'Legal TM', ImportTranslationMemoryOptions::TIMEOUT => 300])`.
  A third argument throws a `TranslationMemoryJobException` whose previous
  exception is an `\InvalidArgumentException`, before any request.
- **Breaking:** the style rule functions that take a `StyleRuleInfo`, the
  translation memory functions that take a `TranslationMemoryInfo` or
  `TranslationMemoryJob`, throw an `\InvalidArgumentException` for an object,
  or `null`, without an ID, before any request is sent. They threw a
  `\TypeError` before. The `GLOSSARY`, `GLOSSARY_IDS`, `STYLE_RULE`,
  `STYLE_PROFILE` and `TRANSLATION_MEMORY` options of the translate and
  document functions throw it for an empty ID or an object without an ID
  instead of sending it. `getGlossaryId()`, `getSpokenTermsId()` and
  `getStyleProfileId()` no longer raise a PHP warning for `null`.
  `exportTranslationMemoryToFilepath()` throws a
  `TranslationMemoryJobException` whose previous exception is the
  `\InvalidArgumentException`. Catch `\InvalidArgumentException` instead of
  `\TypeError`.
- **Breaking:** an empty language code throws an `\InvalidArgumentException` before
  any request is sent, instead of being sent to the API: the `sourceLang` and
  `targetLang` of `MultilingualGlossaryDictionaryEntries` (when it is created
  and when it is sent), `createMultilingualGlossaryFromCsv()`,
  `updateMultilingualGlossaryDictionaryFromCsv()`,
  `replaceMultilingualGlossaryDictionaryFromCsv()` and
  `getMultilingualGlossaryDictionaryEntries()`; the `lang` of
  `SpokenTermsEntries`, `getSpokenTermsEntries()` and `deleteSpokenTermsList()`;
  the `source_language` of the custom instructions passed to
  `createStyleRule()`, and the `$sourceLanguage` of
  `createStyleRuleCustomInstruction()` and `updateStyleRuleCustomInstruction()`
  (`null` still means not set). A spoken terms response without `lang` throws an
  `InvalidContentException`. Catch `\InvalidArgumentException` where you handled
  the API's error for an empty language code.
- **Breaking:** `translateText()`, `rephraseText()` and `correctText()` send a text
  that is not a string as given; only an empty string is rejected.
  `translation_memory_threshold` is only checked to be between 0 and 100, so
  `'80'` is sent. A `glossary_ids` entry, `style_rule`, `style_profile` or
  `translation_memory` that is neither an ID nor its object throws the empty-ID
  `\InvalidArgumentException`. `translateDocumentWaitUntilDone()` and
  `translateDocument()` no longer reject a `timeout` that is not a number before
  the request; PHP raises its own error when it is used.
  Pass texts as strings and option IDs as strings or their objects.
- **Breaking:** `getLanguagesForResource()` no longer checks that the `INCLUDE`
  option is an array before the request; pass an array of include values. The
  style profile ID lists convert an entry that is not an ID or one of the
  expected objects to a string instead of throwing (PHP raises an `Error` if it
  cannot be converted). `getUsageAnalytics()` and `getCustomTagUsageAnalytics()`
  raise PHP's `TypeError` for a date that is neither a `DateTimeInterface` nor a
  string.
  Pass `INCLUDE` as an array.
- **Breaking:** every optional `$options` parameter of `DeepLClient` and
  `DeepLAdminClient`, the constructors' included, and the `$contentType` of
  `uploadTranslationMemoryFile()` accept `null`, meaning not given, instead of
  raising a `TypeError`. Subclasses that override these methods must declare
  `?array $options = null` (`?string $contentType = null`). A `null` `timeout`
  or `proxy` client option with `http_client` no longer logs the 'is ignored'
  warning.
- **Breaking:** `TranslatorOptions::isValid()` no longer returns `false` or logs a
  warning for an unknown option key, because the constructors throw for it
  first, and `HttpClientWrapper` no longer has a destructor.
- The Composer package no longer contains `renovate.json5`.

### Removed
- **Breaking:** Removed `Usage::$document` and `Usage::$teamDocument`, and their lines in
  the string form of `Usage`; the API no longer returns them. `document_*`
  and `team_document_*` fields in a response are ignored.
  Remove code that reads them.
- **Breaking:** Removed `DeepLClient::getMultilingualGlossaryEntries()`. Call
  `getMultilingualGlossaryDictionaryEntries()` with the same arguments; it
  returns the `MultilingualGlossaryDictionaryEntries` instead of a one-element
  array.
- **Breaking:** Removed `TranslateTextOptions::STYLE_ID` and
  `TranslateTextOptions::TRANSLATION_MEMORY_ID` (`style_id`,
  `translation_memory_id`). Use `STYLE_RULE` and `TRANSLATION_MEMORY`, which
  take the same values.
- **Breaking:** Removed `TranslateDocumentOptions::STYLE_ID` and
  `TranslateDocumentOptions::TRANSLATION_MEMORY_ID`. Use `STYLE_RULE` and
  `TRANSLATION_MEMORY`.
- **Breaking:** Removed the document translation step methods `uploadDocument()`,
  `getDocumentStatus()`, `downloadDocument()` and
  `waitUntilDocumentTranslationComplete()`. Use `translateDocumentUpload()`,
  `translateDocumentGetStatus()`, `translateDocumentDownload()` and
  `translateDocumentWaitUntilDone()`. `translateDocument()` no longer calls
  subclass overrides of the removed methods; override the new ones instead.
- **Breaking:** Removed document minification: the `enable_document_minification` option
  (`TranslateDocumentOptions::ENABLE_DOCUMENT_MINIFICATION`) and the classes
  `DocumentMinifier`, `DocumentMinificationException` and
  `DocumentDeminificationException`. The DeepL API accepts larger documents;
  drop the option and upload the document unchanged.
- **Breaking:** Removed `GlossaryNotFoundException`. Catch `NotFoundException`.
- **Breaking:** Removed `TranslationMemoryJobResult::STATUS_DOWNLOADED`. `'downloaded'` is
  not a job status the API reports; `waitUntilTranslationMemoryJobDone()` no
  longer counts it as finished and keeps polling, like any unknown status. Use
  `TranslationMemoryJobStatus::COMPLETED`.
- **Breaking:** Removed the `Translator` class. Its methods, the `VERSION` constant and
  the constructor moved into `DeepLClient`, which no longer extends it.
  Replace `new Translator(...)` with `new DeepLClient(...)` (same arguments),
  and `Translator` type hints, `instanceof` checks, `Translator::VERSION` and
  `Translator::isFreeAccountAuthKey()` with `DeepLClient`. Subclasses of
  `Translator` extend `DeepLClient` instead. `TranslatorOptions` remains.
- **Breaking:** Removed the `ConfiguredRules` class. `StyleRuleInfo::$configuredRules` is
  a plain array; see Changed.
- **Breaking:** Removed `Translator::isAuthKeyFreeAccount()`. Use `isFreeAccountAuthKey()`,
  which also trims whitespace around the key.
- **Breaking:** Removed the constants `LanguageResource::RESOURCE_*` and
  `LanguageSupport::INCLUDE_BETA` / `INCLUDE_EXTERNAL`. Use the
  `LanguageResourceName` and `LanguageInclude` constants of the same names
  without the prefix, for example `LanguageResourceName::TRANSLATE_TEXT`.
- **Breaking:** Removed the language code constants of `LanguageCode`, for example
  `LanguageCode::GERMAN`. Pass the language code string, for example `'de'`,
  and use `getLanguagesForResource()`, `getSourceLanguages()` or
  `getTargetLanguages()` to list the supported languages.
  `LanguageCode::standardizeLanguageCode()` and `removeRegionalVariant()`
  remain.

### Fixed
- Every function that sends a JSON request body, such as `translateText()`,
  throws an `\InvalidArgumentException` (`Failed to JSON-encode the request
  body: ...`) before any request when a value cannot be JSON-encoded (invalid
  UTF-8, INF/NAN), instead of sending an empty body that the API rejects.
- The `DeepLClient` and `DeepLAdminClient` constructors throw an
  `\InvalidArgumentException` for a `server_url` option that is not an absolute
  `http` or `https` URL with a host, such as `api.deepl.com` without a scheme,
  instead of failing on the first request.
- `translateDocumentUpload()` and `translateDocument()` remove the field for a
  `null` value in `extra_body_parameters`, including a field of the same name
  the library sets, instead of sending it as an empty string.
- `updateMultilingualGlossaryDictionaryFromCsv()` and
  `replaceMultilingualGlossaryDictionaryFromCsv()` throw an
  `\InvalidArgumentException` (`csvContent must be a non-empty string`) before
  any request for empty or whitespace-only CSV content, instead of sending it.
- `translateText()`, `rephraseText()` and `correctText()` send an array of texts
  whose keys are not `0..n-1` (e.g. an `array_filter()` result) as a JSON list
  instead of a JSON object.
- The `splitting_tags`, `non_splitting_tags`, `ignore_tags` and
  `custom_instructions` options of `translateText()` and the custom
  instructions of `createStyleRule()` are sent as JSON lists when the array
  keys are not `0..n-1`.
- `createTranslationMemoryExport()` (and `exportTranslationMemoryToFilepath()`)
  send the export request with an empty body and no `Content-Type` over the
  built-in cURL transport, instead of an empty chunked body with
  `Content-Type: application/x-www-form-urlencoded` and `Expect: 100-continue`.

## [1.21.0] - 2026-11-02
TL;DR: new APIs in this release: the Admin API, spoken terms, style profiles and text correction.
Translation memories, style rules and multilingual glossaries gained many options and fixes.
Read Changed and Deprecated before upgrading; no public API is removed in this release.

### Added
- Added the document translation step methods `translateDocumentUpload()`,
  `translateDocumentGetStatus()`, `translateDocumentWaitUntilDone()` and
  `translateDocumentDownload()`, replacing `uploadDocument()`,
  `getDocumentStatus()`, `waitUntilDocumentTranslationComplete()` and
  `downloadDocument()`.
- Added the `timeout` option (`TranslateDocumentOptions::TIMEOUT`, seconds) to
  `translateDocument()` and `translateDocumentWaitUntilDone()`. When it
  expires, `translateDocumentWaitUntilDone()` throws a `DeepLException` and
  `translateDocument()` a `DocumentTranslationException` with the document
  handle. Without it, both wait without limit as before.
- Added the `filename` document translation option
  (`TranslateDocumentOptions::FILENAME`), the file name sent with the upload.
  It defaults to the base name of the input file path.
- Added the `style_rule` (`TranslateDocumentOptions::STYLE_RULE`) and
  `translation_memory` (`TranslateDocumentOptions::TRANSLATION_MEMORY`)
  document translation options, replacing `style_id` and
  `translation_memory_id`.
- Added the `DocumentStatusCode` constants class for the values of
  `DocumentStatus::$status`, and `DocumentStatus::$documentId`, the
  `document_id` returned by the API, or `null` if the response does not
  include it.
- Added the `httpStatusCode` and `shouldRetry` properties to `DeepLException`.
  `httpStatusCode` is the HTTP status of the failed response, or `null` if
  there was none. `shouldRetry` is `true` for HTTP 429, any 5xx status and
  transient connection failures; it was previously only set on
  `ConnectionException`.
- Added `Translator::isFreeAccountAuthKey()` (also available on `DeepLClient`),
  replacing `isAuthKeyFreeAccount()`.
- Added the `style_profile` option (`TranslateTextOptions::STYLE_PROFILE`
  and `TranslateDocumentOptions::STYLE_PROFILE`) to translate text and
  documents with a style profile, given as an ID string or a `StyleProfile`.
- Added the `style_rule` (`TranslateTextOptions::STYLE_RULE`) and
  `translation_memory` (`TranslateTextOptions::TRANSLATION_MEMORY`) text
  translation options, taking an ID string or a `StyleRuleInfo` /
  `TranslationMemoryInfo`. They replace `style_id` and `translation_memory_id`.
- Added the constants classes `Formality`, `SentenceSplittingMode`,
  `TagHandlingMode`, `TagHandlingVersion` and `ModelType` for the values of the
  `formality`, `split_sentences`, `tag_handling`, `tag_handling_version` and
  `model_type` options. The options still accept any string.
- Added `TextResult::$tagHandlingVersion`, the `tag_handling_version` returned
  by the API, or `null` if the response does not include it.
- Added the `DeepLAdminClient` class for the Admin API. It must be created with
  an admin API key and supports managing developer keys
  (`createDeveloperKey()`, `listDeveloperKeys()`, `deactivateDeveloperKey()`,
  `renameDeveloperKey()`, `setDeveloperKeyUsageLimits()`) and retrieving usage
  analytics (`getUsageAnalytics()`, `getCustomTagUsageAnalytics()`).
  `createDeveloperKey()` takes the label as an option
  (`CreateDeveloperKeyOptions::LABEL`). All four developer key changes accept
  an `extra_body_parameters` option (`CreateDeveloperKeyOptions` and
  `DeveloperKeyOptions::EXTRA_BODY_PARAMETERS`), added last to the JSON body.
  `setDeveloperKeyUsageLimits()` changes only the limits given with the
  `DeveloperKeyUsageLimitsOptions` keys, including speech-to-speech.
  `DeveloperKey::$label`, `DeveloperKey::$usageLimits`,
  `KeyUsage::$apiKeyLabel`, `AdminUsageReport::$totalUsage`,
  `AdminUsageBreakdown::$speechToSpeechMinutes` and
  `CustomTagUsageBreakdown::$speechToSpeechMinutes` are `null` when the
  response omits them. `createDeveloperKey()` is retried only when the request was not
  sent: after HTTP 429, a DNS failure, a refused connection or a timeout
  before the connection was established.
  New public types: `DeveloperKey`, `DeveloperKeyUsageLimits`,
  `DeveloperKeyUsageLimitsOptions`, `CreateDeveloperKeyOptions`,
  `DeveloperKeyOptions`, `AdminUsageReport`, `AdminUsageBreakdown`,
  `AdminUsageGroupBy`, `KeyUsage`, `CustomTagUsageReport`, `CustomTagUsage`,
  `CustomTagUsageBreakdown` and `CustomTagUsageAggregateBy`.
- Added language code constants for the target variants `de-CH`, `de-DE`,
  `es-ES`, `fr-CA` and `fr-FR` to `LanguageCode`.
- Added support for the `/v2/write/correct` endpoint in the `DeepLClient` class:
  `correctText()`. This applies a minimal-change spelling and grammar
  correction pass without rewriting the text for style or tone. It takes an
  optional options array; `CorrectTextOptions::EXTRA_BODY_PARAMETERS` adds
  parameters last to the request body, replacing fields with the same key.
- Added the `extra_body_parameters` option
  (`RephraseTextOptions::EXTRA_BODY_PARAMETERS`) to `rephraseText()`, added
  last to the request body and replacing fields with the same key.
- Added the `WritingStyle` and `WritingTone` constants classes for the values
  of the `writing_style` and `tone` rephrase options. Other strings are still
  accepted.
- Added the `TranslateDocumentOptions::OUTPUT_FORMAT` option to request the
  file format of the translated document, for example `docx`. When it differs
  from the input file's format, `ENABLE_DOCUMENT_MINIFICATION` is ignored.
- Added the `TranslateDocumentOptions::ENABLE_WATERMARK` option to add a
  "Translated by DeepL" watermark to translated `docx` and `pdf` documents.
- Added the API Pro fields of `getUsage()` to `Usage`: `apiKeyCharacter`,
  `speechToTextMinutes`, `speechToSpeechMinutes`, `startTime`, `endTime` and
  `products` (an array of the new `UsageProduct` class). They are `null` when
  the response does not include them, for example for API Free accounts. The
  same holds for the fields of each `UsageProduct`.
- Added support for the Spoken Terms API (`/v3/spoken-terms`) in the
  `DeepLClient` class: `createSpokenTerms()`, `listSpokenTerms()`,
  `getSpokenTerms()`, `updateSpokenTerms()`, `getSpokenTermsEntries()`,
  `replaceSpokenTermsList()`, `deleteSpokenTerms()` and
  `deleteSpokenTermsList()`, with the new classes `SpokenTerms`,
  `SpokenTermsList`, `SpokenTermsEntries` and `SpokenTermsOptions`.
  `updateSpokenTerms()` takes the new name and the term lists to merge as the
  options `SpokenTermsOptions::NAME` and `SpokenTermsOptions::TERM_LISTS`.
  `createSpokenTerms()`, `updateSpokenTerms()` and `replaceSpokenTermsList()`
  accept `SpokenTermsOptions::EXTRA_BODY_PARAMETERS`. Terms are trimmed before
  they are checked and sent, and spoken terms IDs are URL-encoded in request
  paths.
- Added support for the style profile management API (`/v3/style_profiles`) in
  the `DeepLClient` class: `listStyleProfiles()`, `createStyleProfile()`,
  `getStyleProfile()`, `updateStyleProfile()` and `deleteStyleProfile()`, with
  the new classes `StyleProfile`, `CreateStyleProfileOptions` and
  `UpdateStyleProfileOptions` (which adds `NAME`). The options of
  `updateStyleProfile()` are optional; without them an empty update is sent.
  The glossary, style rule and translation memory ID lists take IDs or
  `GlossaryInfo` / `MultilingualGlossaryInfo`, `StyleRuleInfo` and
  `TranslationMemoryInfo` objects. Both options classes accept
  `EXTRA_BODY_PARAMETERS`. `StyleProfile::$creationTime` and `$updatedTime`
  are required: a response without a valid timestamp throws an
  `InvalidContentException`.
- Added the `LanguageResourceName` constants class for the resource values of
  `getLanguagesForResource()` and `LanguageResource::$resource`, and the
  `LanguageInclude` constants class for its include values.
- `getLanguagesForResource()` also accepts an options array as its second
  parameter, with the `include` option
  (`GetLanguagesForResourceOptions::INCLUDE`). The plain list of include values
  keeps working.
- Added `updateMultilingualGlossaryName()`,
  `updateMultilingualGlossaryDictionary()`,
  `updateMultilingualGlossaryDictionaryFromCsv()` and
  `replaceMultilingualGlossaryDictionaryFromCsv()`. They take an optional
  options array, see `MultilingualGlossaryOptions`: `EXTRA_BODY_PARAMETERS`
  adds parameters to the JSON request body.
- Added `getMultilingualGlossaryDictionaryEntries()`, returning the
  `MultilingualGlossaryDictionaryEntries` of one dictionary, or throwing
  `GlossaryNotFoundException` if the glossary has no such dictionary.
- Added the `TranslationMemoryJobStatus` constants class for the values of
  `TranslationMemoryJobResult::$status`; the `TranslationMemoryJobResult::STATUS_*`
  constants refer to it.

### Changed
- `Content-Type`, `Content-Length`, `Transfer-Encoding` and `Host` in the
  `headers` option are now ignored; previously they were sent and could break
  the request.
- HTTP 401 now raises `AuthorizationException`, like 403; previously a generic
  `DeepLException`.
- 3xx responses now raise a `DeepLException`; previously they were parsed as
  successful results.
- The authentication key is now trimmed, and a key that is empty after trimming
  throws a `DeepLException`; previously surrounding whitespace was sent and hid
  the `:fx` suffix of free keys.
- Deprecated methods, options and option values now raise a silenced
  `E_USER_DEPRECATED` notice once per process (see Deprecated); previously
  none. Error handlers that report silenced deprecations now see them.
- `rephraseText()` now sends the `extra_body_parameters` option; previously it
  was ignored.
- `MultilingualGlossaryDictionaryEntries` terms are now trimmed, then
  validated, when sent, and a source term that is a duplicate after trimming
  is rejected; previously they were sent untrimmed.
- Malformed API responses (a required field missing or of the wrong type) now
  raise `InvalidContentException`; previously some calls returned `null`,
  empty or partial results or raised PHP warnings. The affected methods are
  listed under Fixed.
- `ResourceFeature::$needsSourceSupport` and `$needsTargetSupport` are now
  `false` when the API omits them, as the API spec defines; previously `null`.
- Removed the internal `TranslationMemoryUtils` class (marked `@private`); code
  using it must stop.
- Connection resets (`CURLE_RECV_ERROR`) and broken pipes (`CURLE_SEND_ERROR`)
  are now retried like other transient network failures. Proxy failures,
  such as a proxy that cannot be resolved (`CURLE_COULDNT_RESOLVE_PROXY`), are
  not retried.
- `translateDocument()` now checks that the input file exists before sending
  any request and throws a `DocumentTranslationException` if it does not;
  previously the upload request failed.
- `translateDocumentWaitUntilDone()` and `translateDocument()` cut the last
  sleep of the wait to the `timeout`, so the wait no longer runs past it.
- `translateText()` accepts the `glossary` and `glossary_ids` options without a
  source language; the API detects the source language. Document translation
  still requires `sourceLang` with a glossary.
- The `max_retries` option now counts retries after the first attempt, as
  documented: `max_retries => 5` (the default) sends a request at most 6
  times, and `0` disables retries. Previously it counted attempts, so the
  default made only 4 retries and `max_retries => 1` made none.
- DNS resolution failures (`CURLE_COULDNT_RESOLVE_HOST`) are now retried like
  other transient network failures. `createDeveloperKey()` retries them too, as such a request was not
  sent.
- The User-Agent platform information no longer includes the cURL version, and
  has a space between the OS version and the machine type:
  `deepl-php/<version> (<os>) php/<version>`.
- `extra_body_parameters` values are sent as given in JSON request bodies
  (text translation): booleans, numbers, arrays and objects keep their JSON
  type. Previously every value was converted to a string, so `true` was sent as
  `"1"` and arrays failed. In document uploads (a multipart form), booleans are
  now sent as `true`/`false` and arrays and objects as JSON. Objects with
  `__toString()` that are not `JsonSerializable` are still sent as their
  string, and a value that cannot be JSON-encoded throws a `DeepLException`.
- Target languages `en` and `pt` are no longer rejected client-side; the API
  translates them to `en-US` and `pt-PT` respectively.
- `getSourceLanguages()`, `getTargetLanguages()`, and `getGlossaryLanguages()`
  now call `/v3/languages` internally instead of the deprecated
  `/v2/languages` and `/v2/glossary-language-pairs` endpoints. The returned
  lists may include additional languages. No change to public method
  signatures or return types.

### Deprecated
- Deprecated `Translator`; construct a `DeepLClient` instead, which extends
  it. The methods of `Translator` move into `DeepLClient` in the next major
  version.
- Deprecated `GlossaryNotFoundException`; catch its parent
  `NotFoundException` instead. Glossary requests still throw it until the next
  major version.
- Deprecated `Translator::uploadDocument()`, `getDocumentStatus()`,
  `waitUntilDocumentTranslationComplete()` and `downloadDocument()`; use
  `translateDocumentUpload()`, `translateDocumentGetStatus()`,
  `translateDocumentWaitUntilDone()` and `translateDocumentDownload()`. They
  keep working, raise a silenced `E_USER_DEPRECATED` notice once per process,
  and will be removed in the next major version.
- Deprecated the document translation options
  `TranslateDocumentOptions::STYLE_ID` and
  `TranslateDocumentOptions::TRANSLATION_MEMORY_ID`; use `STYLE_RULE` and
  `TRANSLATION_MEMORY` instead. They keep working, raise a silenced
  `E_USER_DEPRECATED` notice once per process, and will be removed in the
  next major version.
- Deprecated the text translation options `TranslateTextOptions::STYLE_ID`
  (`style_id`) and `TranslateTextOptions::TRANSLATION_MEMORY_ID`
  (`translation_memory_id`); use `STYLE_RULE` and `TRANSLATION_MEMORY` instead.
  They keep working, raise a silenced `E_USER_DEPRECATED` notice once per
  process, and will be removed in the next major version.
- Deprecated the `split_sentences` aliases `'on'`, `'default'` and `'off'`;
  use the `SentenceSplittingMode` values `'1'`, `'0'` and `'nonewlines'`. The
  aliases keep working and raise a silenced `E_USER_DEPRECATED` notice once per
  process.
- Deprecated `Translator::isAuthKeyFreeAccount()`; use
  `isFreeAccountAuthKey()` instead. It keeps working and raises a silenced
  `E_USER_DEPRECATED` notice once per process.
- Deprecated the `LanguageCode` constants (for example `LanguageCode::GERMAN`).
  Pass the language code string instead, for example `'de'`, or use
  `getSourceLanguages()` / `getTargetLanguages()`. The constants keep working
  and will be removed in the next major version.
- Deprecated document minification: the
  `TranslateDocumentOptions::ENABLE_DOCUMENT_MINIFICATION` option and the
  `DocumentMinifier`, `DocumentMinificationException` and
  `DocumentDeminificationException` classes. They keep working and will be
  removed in the next major version; the DeepL API accepts larger documents
  (see https://developers.deepl.com/docs/resources/usage-limits).
  `translateDocument()` raises a silenced `E_USER_DEPRECATED` notice, once per
  process, when the option is set.
- Deprecated `DeepLClient::buildRephraseBodyParams()` and the `GlossaryUtils`
  class, which are internal. They keep working; in the next major version
  `buildRephraseBodyParams()` becomes private and `GlossaryUtils` is removed
  from the public API. Use `GlossaryEntries::fromTsv()`,
  `GlossaryEntries::fromEntries()` and `GlossaryEntries::convertToTsv()`
  instead of `GlossaryUtils`.
- Deprecated the `LanguageResource::RESOURCE_*` constants; use the
  `LanguageResourceName` constants instead. Deprecated
  `LanguageSupport::INCLUDE_BETA` and `INCLUDE_EXTERNAL`; use
  `LanguageInclude::BETA` and `EXTERNAL` instead. They keep working and will be
  removed in the next major version.
- Deprecated `getMultilingualGlossaryEntries()`, which returns the dictionary
  in a one-element array; use `getMultilingualGlossaryDictionaryEntries()`. It
  keeps working and raises a silenced `E_USER_DEPRECATED` notice once per
  process.

### Fixed
- `exportTranslationMemoryToFilepath()` now throws a `DeepLException` before
  creating the export job if a file already exists at the output path or its
  directory does not exist or is not writable. Previously it failed only after
  the export job had run.
- Fixed a `User-Agent` header spelled in another case in the `headers` option,
  such as `user-agent`, raising an undefined-key warning on construction and
  failing translation memory uploads and export downloads. The custom
  User-Agent is now sent to the storage URLs as well.
- A negative `max_retries` option now throws a `DeepLException` on construction.
  Previously no request was sent and the call failed with a `TypeError`.
- Query string values encode a space as `%20` instead of `+`, for example the
  `lang` of `getSpokenTermsEntries()` and the `group_by` of
  `getUsageAnalytics()`.
- `translateDocument()` wraps every failure in a `DocumentTranslationException`,
  including an unreadable input file and exceptions that are not a
  `DeepLException`, and copies `httpStatusCode` and `shouldRetry` from a
  `DeepLException` cause.
- `translateDocumentDownload()` throws the API's error message on a failed
  download with the built-in cURL transport, instead of `content: 1`.
- `translateDocumentDownload()` and `downloadTranslationMemoryExport()` throw a
  `DeepLException` with a custom HTTP client when the output file cannot be
  fully written, instead of leaving a truncated file and returning.
- Fixed `waitUntilTranslationMemoryJobDone()` running up to 5 seconds past its
  timeout; the last sleep is now shortened to the deadline.
- Fixed `importTranslationMemoryFromFilepath()` emitting a PHP warning for an
  input file that exists but cannot be read, which error handlers that turn
  warnings into exceptions (Laravel, Symfony) raised as `ErrorException`. It
  now raises only a `DeepLException`, before any request.
- `translateDocument()` calls `uploadDocument()`, `getDocumentStatus()`,
  `waitUntilDocumentTranslationComplete()` and `downloadDocument()` again when
  a subclass overrides them.
- Fixed `getUsage()` raising a raw `TypeError` for a malformed response. A
  response body that is not a JSON object now raises
  `InvalidContentException`, and a usage type whose `*_count` or `*_limit` is
  missing, `null` or not numeric is left `null` instead.
- Fixed `translateDocumentUpload()` (and the deprecated `uploadDocument()`)
  accepting a non-string `document_id` or `document_key` in the response, for
  example a number; it now raises `InvalidContentException`.
- Fixed the document ID not being URL-encoded in the request paths of
  `translateDocumentGetStatus()` and `translateDocumentDownload()` (and the
  deprecated `getDocumentStatus()` and `downloadDocument()`).
- Fixed `translateText()` raising `InvalidContentException` when a translation
  has no `billed_characters`; `TextResult::$billedCharacters` is now `null` in
  that case.
- Fixed custom `headers` with a different letter case (for example
  `user-agent`) being sent in addition to the default header instead of
  replacing it.
- Fixed malformed API responses raising PHP warnings, a `TypeError` or a raw
  `\Exception` (for example a missing field or an invalid timestamp) in
  `translateText()`, `uploadDocument()`, `getDocumentStatus()`, the glossary,
  multilingual glossary, spoken terms and style rule methods. They now raise
  `InvalidContentException`. `translateText()` with a single text no longer
  returns `null` when the response has no translations.
- Fixed `translateText()` changing the process-wide
  `mb_substitute_character()` setting; the caller's value is now restored.
- Fixed the README entry of the document minification option: it is named
  `enable_document_minification` and supports `docx` as well as `pptx`. The
  README no longer states a 30 MB document size limit.
- Fixed `downloadDocument()` and `downloadTranslationMemoryExport()` returning
  without an error and without writing a file when the directory of the output
  file does not exist. They now throw a `DeepLException` before sending a
  request.
- Fixed `rephraseText()` throwing a `TypeError` when called without a target
  language and without options.
- Fixed `rephraseText()` and `correctText()` accepting malformed responses: a
  response without an `improvements` list returned `null` for a single text,
  fewer improvements than texts returned a short array, and an improvement
  without `text` returned an empty text. These now throw an
  `InvalidContentException`.
- Fixed malformed responses of `getSourceLanguages()`, `getTargetLanguages()`,
  `getGlossaryLanguages()`, `getLanguagesForResource()` and
  `getLanguageResources()` raising PHP warnings or a `TypeError` (for example a
  missing `lang`, `name` or `status`, a feature that is not an object, or a
  body that is not a list), or silently treating a missing `usable_as_source`
  or `usable_as_target` as `false`. They now raise `InvalidContentException`.
- Fixed the `LanguageCode::ENGLISH` and `LanguageCode::PORTUGUESE` doc comments,
  which said these codes may only be used as source languages.
- Fixed the glossary ID not being URL-encoded in the request paths of the
  multilingual glossary methods, and the source and target language not being
  URL-encoded in the query of `getMultilingualGlossaryEntries()` and
  `deleteMultilingualGlossaryDictionary()`.
- Fixed `updateMultilingualGlossary()` sending `[]` instead of `{}` as the
  request body when neither a name nor dictionaries are given.
- Fixed `getMultilingualGlossaryEntries()` failing on a dictionary without
  entries, and on returned terms that do not pass the validation applied to
  entries sent to the API. Returned entries are now read as they are.
- Fixed the style rule and custom instruction methods raising a `TypeError`
  when the response body is valid JSON but not an object (for example a string
  or `null`). They now raise `InvalidContentException`.
- Fixed `CustomInstruction::$id` being `null` when a returned custom instruction
  has no `id`, both from the custom instruction methods and in
  `StyleRuleInfo::$customInstructions`. A missing or non-string `id` now raises
  `InvalidContentException`.
- Fixed the translation memory methods raising an undefined-key warning and a
  `TypeError` when a response lacks a required field (`translation_memory_id`,
  `name` or `source_language` of a translation memory; `job_id` of a job,
  import or export; `upload_url` of an import; the IDs, language and text of a
  segment or target segment). They now raise `InvalidContentException`.

## [1.20.0] - 2026-08-11
### Added
- Added support for using multiple glossaries in text and document translation
  via the `TranslateTextOptions::GLOSSARY_IDS` and
  `TranslateDocumentOptions::GLOSSARY_IDS` options (up to 5 glossary IDs).
- Added support for style rules in document translation via the
  `TranslateDocumentOptions::STYLE_ID` option.
- Added support for translation memories in document translation via the
  `TranslateDocumentOptions::TRANSLATION_MEMORY_ID` and
  `TranslateDocumentOptions::TRANSLATION_MEMORY_THRESHOLD` options.
- Added support for the translation memory management endpoints in the
  `DeepLClient` class: `getTranslationMemory()`,
  `listTranslationMemorySegments()`, `deleteTranslationMemory()`,
  `createTranslationMemoryImport()`, `uploadTranslationMemoryFile()`,
  `createTranslationMemoryExport()`, `getTranslationMemoryJob()`,
  `waitUntilTranslationMemoryJobDone()`, `downloadTranslationMemoryExport()`,
  `importTranslationMemoryFromFilepath()` and
  `exportTranslationMemoryToFilepath()`.
  `waitUntilTranslationMemoryJobDone()` polls through the `'awaiting_input'`
  status, which an import job keeps reporting for a while after its file has
  been uploaded, and accepts an optional timeout in seconds, as do
  `importTranslationMemoryFromFilepath()` and
  `exportTranslationMemoryToFilepath()`.
- Added new model classes `TranslationMemorySegment`,
  `TranslationMemoryTargetSegment`, `TranslationMemorySegments`,
  `TranslationMemorySegmentsOptions`, `TranslationMemoryImport`,
  `TranslationMemoryExport`, `TranslationMemoryJob` and
  `TranslationMemoryJobResult`.
- Added the `creationTime` and `updatedTime` properties to
  `TranslationMemoryInfo`.

### Changed
- Requests to the pre-signed storage URLs used for translation memory import and export now
  go through a separate HTTP client that is constructed without the DeepL `Authorization`
  header, instead of stripping it per request. Headers supplied via `TranslatorOptions::HEADERS`
  are no longer sent to those URLs either — only the `User-Agent` and the per-request
  `Content-Type`. Proxy settings are unaffected.

## [1.19.0] - 2026-06-24
### Added
- Added support for the `/v3/languages` and `/v3/languages/resources` endpoints
  in the `DeepLClient` class: `getLanguagesForResource()` and `getLanguageResources()`.
  These return richer per-resource, per-feature language support than the v2
  language endpoint, including newer languages and features.
- Added new model classes `LanguageSupport`, `LanguageResource`, `LanguageFeature`,
  and `ResourceFeature` to represent the v3 language response shape.

### Changed
- Migrated request bodies for `/v2/translate`, `/v2/glossaries`, and
  `/v2/write/rephrase` to `application/json` with correctly-typed fields
  (e.g. `text` is sent as an array, `show_billed_characters` as a boolean,
  tag lists as arrays, `translation_memory_threshold` as an integer).
- Send `type` as a query parameter on `GET /v2/languages` instead of in the
  request body.
- Enabled OpenAPI request and response validation for the mock-server CI jobs.
- As a consequence of the above, values passed via `extraBodyParameters` are sent with
  their JSON type rather than always as strings. The API does not coerce, so a string
  given for a field it types as a boolean, number or array (for example `'0'` for
  `outline_detection`) is rejected; pass the matching type instead.

## [1.18.0] - 2026-04-09
### Added
- Added support for translation memories in text translation via
  `TranslateTextOptions::TRANSLATION_MEMORY_ID` and
  `TranslateTextOptions::TRANSLATION_MEMORY_THRESHOLD`.
- Added `listTranslationMemories()` method to the `DeepLClient` class for
  listing available translation memories.
- Added new model class `TranslationMemoryInfo` to represent translation memory data.

### Fixed
- Set explicit image for `gitlab release` CI job to avoid missing `$HOME` issues.

## [1.17.0] - 2026-03-26
### Added
- Added new language constants from January 2026 API release of 81 new languages.
- Added PHP 8.4 and 8.5 to CI test matrix.
- Added support for style rules CRUD endpoints in the `DeepLClient` class:
  `createStyleRule()`, `getStyleRule()`, `updateStyleRuleName()`,
  `updateStyleRuleConfiguredRules()`, and `deleteStyleRule()`.
- Added support for style rule custom instruction CRUD endpoints in the
  `DeepLClient` class: `createStyleRuleCustomInstruction()`,
  `getStyleRuleCustomInstruction()`, `updateStyleRuleCustomInstruction()`,
  and `deleteStyleRuleCustomInstruction()`.
  Please refer to the README for usage instructions.

### Changed
- Updated formality tests to accept either formal or informal output when using default formality,
  since the default formality is automatic.
- Updated `testModelType()` to just check if the `model_type_used` is populated if the `model_type` is specified in the request
- Updated `testMixedDirectionText()` to add a missing `</p>` tag
- Improved `NotFoundException` error message by removing the misleading "check server_url" suggestion.

### Fixed
- Skip `curl_close` call for PHP 8+.

## [1.16.0] - 2025-12-10
### Added
- Added `tag_handling_version` parameter to `translateText()` specify which version of the tag handling algorithm to use. Options are `v1` and `v2`.

## [1.15.0] - 2025-12-03
### Added
- Added `custom_instructions` parameter to `translateText()` to customize translation
  behavior with up to 10 instructions (max 300 characters each). Only supported for
  target languages: `de`, `en`, `es`, `fr`, `it`, `ja`, `ko`, `zh` and their variants.
  Note: using the `custom_instructions` parameter will use the `quality_optimized`
  model type as the default. Requests combining `custom_instructions` and the
  `latency_optimized` model type will be rejected.

## [1.14.0] - 2025-11-12
### Added
- Added support for the `GET /v3/style_rules` endpoint in the client library, the
  implementation can be found in the `DeepLClient` class. Please refer to the
  README for usage instructions
- Added `style_id` option to `translateText()` which allows text translation with
  style rules.
- Added new model classes: `StyleRuleInfo`, `ConfiguredRules`, and `CustomInstruction`
  to support style rules functionality.

## [1.13.0] - 2025-04-25
### Added
- Added `extraRequestParameters` option to text and document translation methods to pass arbitrary parameters in the request body. This can be used to access beta features or override built-in parameters (such as `target_lang`, `source_lang`, etc.).

## [1.12.0] - 2025-04-25
### Added
- Added support for the /v3 Multilingual Glossary APIs in the client library
  while providing backwards compatability for the previous /v2 Glossary
  endpoints. Please refer to the README or
  [upgrading_to_multilingual_glossaries.md](upgrading_to_multilingual_glossaries.md)
  for usage instructions.

## [1.11.1] - 2025-01-17
### Fixed
- Fixed `DeepLClientOptions` wrongly inheriting from `TranslateTextOptions`,
  when it should be `TranslatorOptions`.
  * Thanks to [VincentLanglet](https://github.com/VincentLanglet) for the
    [report](https://github.com/DeepL/deepl-php/issues/59)

## [1.11.0] - 2025-01-16
### Added
- Added support for the Write API in the client library, the implementation
  can be found in the `DeepLClient` class. Please refer to the README for usage
  instructions.

### Changed
- The main functionality of the library is now also exposed via the `DeepLClient`
  class. Please change your code to use this over the `Translator` class whenever
  convenient.

## [1.10.1] - 2024-11-29
### Fixed
- Fixed the `TextResult` constructor to be compatible with pre-1.10 versions, to
  facilitate mocking
  * Thanks to [VincentLanglet](https://github.com/VincentLanglet) for
    [#56](https://github.com/DeepL/deepl-php/pull/56)
- Fixed a bug when generating the platform information with `php_uname`.
  * Thanks to [jochensengier](https://github.com/jochensengier) for
    [#57](https://github.com/DeepL/deepl-php/pull/57) and
    [that-guy-iain](https://github.com/that-guy-iain) +
    [jimwins](https://github.com/jimwins) for the
    [report](https://github.com/DeepL/deepl-php/issues/54).

## [1.10.0] - 2024-11-15
### Added
- Added `MODEL_TYPE` option to `translateText()` to use models with higher
  translation quality (available for some language pairs), or better latency.
  Options are `'quality_optimized'`, `'latency_optimized'`, and  `'prefer_quality_optimized'`
- Added the `$modelTypeUsed` field to `translateText()` response, that
  indicates the translation model used when the `MODEL_TYPE` option is
  specified.

## [1.9.0] - 2024-09-17
### Added
- Added `$billedCharacters` to the translate text response.

## [1.8.0] - 2024-06-24
### Added
- Added document minification as a feature before document translation, to allow
  translation of large `docx` or `pptx` files. For more info check the README.

## [1.7.2] - 2024-04-24
### Fixed
- Added a workaround for rare cases that the DeepL API responds with invalid
  UTF-8 sequences. In these cases the
  [replacement character](https://en.wikipedia.org/wiki/Replacement_character)
  "�" (U+FFFD) will replace invalid sequences.
  * Thanks to [VincentLanglet](https://github.com/VincentLanglet) for
    [#43](https://github.com/DeepL/deepl-php/pull/43)

## [1.7.1] - 2024-02-28
### Fixed
- Update `VERSION` values to 1.7.1

## [1.7.0] - 2024-02-27
### Added
- New language available: Arabic (`'ar'`). Add language code constants and tests.
  Arabic is currently supported only for text translation; document translation
  support for Arabic is coming soon.

  Note: older library versions also support the new language, this update only adds new code constants.

### Fixed
- Improve type of `translateText` function in `Translator`
  * Thanks to [VincentLanglet](https://github.com/VincentLanglet) for [#41](https://github.com/DeepL/deepl-php/pull/41)

## [1.6.0] - 2023-11-03
### Added
- Add optional `context` parameter for text translation, that specifies
  additional context to influence translations, that is not translated itself.

### Changed
- Added notice in Readme that starting in 2024 the library will drop support for PHP versions that are officially end-of-life.

## [1.5.1] - 2023-09-11
### Fixed
- Add `.gitattributes` file to exclude irrelevant files from package download.
  * Thanks to [VincentLanglet](https://github.com/VincentLanglet) for [#30](https://github.com/DeepL/deepl-php/pull/30)
- Internal CI improvements.

## [1.5.0] - 2023-06-26
### Added
- Allow users to supply their own custom HTTP client to the `Translator` object, in order to configure timeouts, security features etc more granularly.
  * Thanks to [VincentLanglet](https://github.com/VincentLanglet) for the good input and work in [#22](https://github.com/DeepL/deepl-php/pull/22)
- Add curl version to the platform info in the user-agent header (will not be added if the user opts out).

### Fixed
- Allow users to translate empty strings without throwing an error.
  * Thanks to [VincentLanglet](https://github.com/VincentLanglet) for the work in [#24](https://github.com/DeepL/deepl-php/pull/24)
- Catch any exception thrown when computing the user-agent header and continue without failing the request.

## [1.4.0] - 2023-05-24
### Added
- Script to check our source code for license headers and a step for them in the CI.
- Added platform and node version information to the user-agent string that is sent with API calls, along with an opt-out.
- Add method for applications that use this library to identify themselves in API requests they make.

### Fixed
- Fix getUsage request to be a HTTP GET request, not POST.
- Changed document translation to poll the server every 5 seconds. This should greatly reduce observed document translation processing time.

## [1.3.0] - 2023-01-26
### Added
- New languages available: Korean (`'ko'`) and Norwegian (bokmål) (`'nb'`). Add language code constants and tests.

  Note: older library versions also support the new languages, this update only adds new code constants.

## [1.2.1] - 2023-01-25
### Fixed
- Also send options in API requests even if they are default values.

## [1.2.0] - 2022-11-11
### Changed
- Added dependency on `psr/log`. As this package forms a PHP Standard
  Recommendation, we don't consider it to break backward-compatibility.

### Fixed
- Change the type of the `TranslatorOptions::LOGGER` option to
  `Psr\Log\LoggerInterface`, to correctly support PSR-3 loggers.
  * Pull request [#12](https://github.com/DeepL/deepl-php/pull/12)
    thanks to [Schleuse](https://github.com/Schleuse).

## [1.1.0] - 2022-09-28
### Added
- Add new formality options: `'prefer_less'` and `'prefer_more'`.

### Changed
- Requests resulting in `503 Service Unavailable` errors are now retried.
  Attempting to download a document before translation is completed will now
  wait and retry (up to 5 times by default), rather than throwing an exception.

## [1.0.0] - 2022-09-08
Stable release.

### Added
- Add glossary management support.
- New language available: Ukrainian (`'uk'`). Add language code constant and tests.

  Note: older library versions also support new languages, this update only adds new code constant.
- Add proxy support.

## [0.4.1] - 2022-08-12
### Changed
- Update contributing guidelines, we can now accept Pull Requests.

### Fixed
- Fix GitLab CI config.
- Fix a typo in the readme.
  * Pull request [#5](https://github.com/DeepL/deepl-php/pull/5)
    thanks to [MartkCz](https://github.com/MartkCz).

## [0.4.0] - 2022-05-24
### Added
- Add support for document translation.

## [0.3.0] - 2022-05-18
### Added
- New languages available: Indonesian (`'id'`) and Turkish (`'tr'`). Add language code constants and tests.

  Note: older library versions also support the new languages, this update only adds new code constants.

## [0.2.0] - 2022-05-02
### Changed
- Remove `final` keyword from class declarations to facilitate testing.

## [0.1.1] - 2022-04-28
### Fixed
- Added minimum supported PHP version to composer.json.
- Fix cURL client issue: do not round timeouts to whole seconds.
- Fix cURL client issue: consider empty response a retryable-error.
- Check for and reject invalid `server_url` option.

## [0.1.0] - 2022-04-22
Initial version.

[Unreleased]: https://github.com/DeepL/deepl-php/compare/v2.3.0...HEAD
[2.3.0]: https://github.com/DeepL/deepl-php/compare/v2.2.0...v2.3.0
[2.2.0]: https://github.com/DeepL/deepl-php/compare/v2.1.0...v2.2.0
[2.1.0]: https://github.com/DeepL/deepl-php/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/DeepL/deepl-php/compare/v1.21.0...v2.0.0
[1.21.0]: https://github.com/DeepL/deepl-php/compare/v1.20.0...v1.21.0
[1.20.0]: https://github.com/DeepL/deepl-php/compare/v1.19.0...v1.20.0
[1.19.0]: https://github.com/DeepL/deepl-php/compare/v1.18.0...v1.19.0
[1.18.0]: https://github.com/DeepL/deepl-php/compare/v1.17.0...v1.18.0
[1.17.0]: https://github.com/DeepL/deepl-php/compare/v1.16.0...v1.17.0
[1.16.0]: https://github.com/DeepL/deepl-php/compare/v1.15.0...v1.16.0
[1.15.0]: https://github.com/DeepL/deepl-php/compare/v1.14.0...v1.15.0
[1.14.0]: https://github.com/DeepL/deepl-php/compare/v1.13.0...v1.14.0
[1.13.0]: https://github.com/DeepL/deepl-php/compare/v1.12.0...v1.13.0
[1.12.0]: https://github.com/DeepL/deepl-php/compare/v1.11.1...v1.12.0
[1.11.1]: https://github.com/DeepL/deepl-php/compare/v1.11.0...v1.11.1
[1.11.0]: https://github.com/DeepL/deepl-php/compare/v1.10.1...v1.11.0
[1.10.1]: https://github.com/DeepL/deepl-php/compare/v1.10.0...v1.10.1
[1.10.0]: https://github.com/DeepL/deepl-php/compare/v1.9.0...v1.10.0
[1.9.0]: https://github.com/DeepL/deepl-php/compare/v1.8.0...v1.9.0
[1.8.0]: https://github.com/DeepL/deepl-php/compare/v1.7.2...v1.8.0
[1.7.2]: https://github.com/DeepL/deepl-php/compare/v1.7.1...v1.7.2
[1.7.1]: https://github.com/DeepL/deepl-php/compare/v1.7.0...v1.7.1
[1.7.0]: https://github.com/DeepL/deepl-php/compare/v1.6.0...v1.7.0
[1.6.0]: https://github.com/DeepL/deepl-php/compare/v1.5.1...v1.6.0
[1.5.1]: https://github.com/DeepL/deepl-php/compare/v1.5.0...v1.5.1
[1.5.0]: https://github.com/DeepL/deepl-php/compare/v1.4.0...v1.5.0
[1.4.0]: https://github.com/DeepL/deepl-php/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/DeepL/deepl-php/compare/v1.2.1...v1.3.0
[1.2.1]: https://github.com/DeepL/deepl-php/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/DeepL/deepl-php/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/DeepL/deepl-php/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/DeepL/deepl-php/compare/v0.4.1...v1.0.0
[0.4.1]: https://github.com/DeepL/deepl-php/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/DeepL/deepl-php/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/DeepL/deepl-php/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/DeepL/deepl-php/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/DeepL/deepl-php/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/DeepL/deepl-php/releases/tag/v0.1.0
