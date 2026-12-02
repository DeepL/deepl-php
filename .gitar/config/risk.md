## Jira projects

- AX

## 1. Risk assessment

### High risk

An MR is **High** risk when it does any of the following:

- Breaks the public API of the `DeepL\` namespace in `src/**`: it removes or renames a public class,
  method, parameter, constant, option key or exception type, changes a signature, a return or
  property type or a default value, or changes the behavior of an existing public method.
  Example: `src/DeepLClient.php`, `src/DeepLAdminClient.php`, `src/TranslatorOptions.php`,
  `src/*Options.php`, `src/*Exception.php`.
- Changes how an HTTP status code or API error maps to an exception type (`src/ClientUtils.php`).
- Raises the minimum supported PHP version (`require.php` in `composer.json`) or removes a PHP
  version from the test matrix in `.gitlab-ci.yml`.
- Changes how the library builds or sends requests: the server URL selection and the Free/Pro
  endpoint detection (`src/DeepLClient.php`, `src/ClientUtils.php`, `src/TranslatorOptions.php`),
  the `Authorization` or `User-Agent` header, the client without the auth key for pre-signed
  storage URLs, retries and backoff, timeouts, proxy handling or the cURL fallback
  (`src/HttpClientWrapper.php`, `src/BackoffTimer.php`).
- Changes the creation or management of API keys (`src/DeepLAdminClient.php`,
  `src/DeveloperKey*.php`).
- Adds, removes or changes a runtime dependency or a PHP extension in `require` of `composer.json`.
- Changes the package metadata or the published file set: `name` (`deepl/deepl-php`), `type`,
  `license` or `autoload` in `composer.json`, or the `export-ignore` lines in `.gitattributes`.
- Cuts a release or changes how one is made: it updates the version numbers in the files that
  `.bumpversion.toml` lists (`VERSION`, `src/DeepLClient.php`), moves the `[Unreleased]` section of
  `CHANGELOG.md`, or changes `.releaserc.mjs`, `.bumpversion.toml` or
  `.github/workflows/release.yml`.
- Changes `.auto-approve.yaml` or `renovate.json5`. They decide which merge requests
  bots approve or merge without a review.
- Changes a released section of `CHANGELOG.md` (any section below `## [Unreleased]`).
- Adds an internal DeepL hostname, URL, chat channel or person's name to any file. The whole
  repository is mirrored to public GitHub.

### Medium risk

An MR is **Medium** risk when it does any of the following and nothing in the High list:

- Changes other logic in library source under `src/**`.
- Adds or changes a dev dependency in `require-dev` of `composer.json`.
- Changes the test or lint setup: `.gitlab-ci.yml`, `.github/workflows/**` other than
  `release.yml`, `Dockerfile`, `phpunit.xml`, `phpcs.xml` or `license_checker.sh`, including a
  removed, skipped or weakened check.
- Removes or weakens existing tests under `tests/**`.
- Changes AI agent instructions (`AGENTS.md`, `CLAUDE.md`, `.claude/**`).
- Changes more than 15 files or 500 lines outside `tests/**` and Markdown files.

## 2. Auto-approval criteria

None beyond the central policy.

## 3. Auto-apply criteria

Gitar must **not** apply changes on its own when:

- The change touches the public API in `src/**` or the request handling listed under High risk.
- The change touches `composer.json`, `.gitattributes`, `VERSION`, `.bumpversion.toml` or
  `.releaserc.mjs`.
- The change touches a released section of `CHANGELOG.md`.
