# Project context

- This PHP library reads data from the NASA JPL Horizons API. Use the official JPL documentation as the source of truth for API behavior.
- The public library namespace is `AlinPop\NasaTransits`; development tests use `AlinPop\NasaTransit\Tests`.
- `AlinPop\NasaTransits\TransitClient` depends on PSR-18 `ClientInterface` and PSR-17 `RequestFactoryInterface`, not on a concrete HTTP implementation.
- `TargetBody` is a string-backed enum in the public namespace. It provides the supported target body IDs and resolves names case-insensitively through `TargetBody::fromName()`.
- `TransitClient::getRawTransits()` accepts `DateTimeInterface` start/end values, converts them to UTC, and defaults to a `500@399` (Earth geocentric) observer ephemeris with quantity `31` (observer-centered ecliptic longitude and latitude). The optional `center` and `quantities` parameters override those defaults.
- `getRawTransits()` validates that the start time precedes the end time, normalizes supported target body names case-insensitively, and accepts only positive whole-number periods in minutes, hours, days, months, or years.
- The public method returns the string in the Horizons JSON payload's `result` field, not the entire JSON response or a parsed zodiac coordinate. It throws on HTTP/API failures and unexpected or invalid responses.
- Preserve the supported target body ID mapping: Sun `10`, Moon `301`, Mercury `199`, Venus `299`, Mars `499`, Jupiter `599`, Saturn `699`, Uranus `799`, Neptune `899`, and Pluto `999`.

# PHP coding standards

- Follow PSR-12 for PHP code style.
- Put `declare(strict_types=1);` on the first line as `<?php declare(strict_types=1);`, with no separate declaration line.
- Follow the repository's Composer PSR-4 autoload mappings for namespaces and class locations.
- Run PHP code, Composer commands, and PHP tests inside the repository's Docker image/container; do not run them directly on the host.
- Before running a common development task, check the Makefile for an existing target. Prefer it when it runs the task inside the repository's Docker container; otherwise run the equivalent command in that container.
- Keep changes consistent with nearby code, and do not reformat unrelated code.

# Testing

- Use deterministic mocked PSR-18 responses for unit tests. Cover successful responses, HTTP/API errors, invalid JSON, unexpected shapes, and invalid public parameters.
- Keep live NASA JPL Horizons tests separate under `tests/E2E/` and opt them in explicitly (for example, with `NASA_HORIZONS_E2E=1`). Do not require network access for the normal unit suite.
- Use `make test` for the unit suite, `make phpstan` for static analysis of `src/`, and `make e2e-test` only when explicitly running the live suite.
- Use `make composer-validate` for Composer metadata and `make run-checks` for the normal validation set.

# Code review

- Apply `recursive-code-review` skill to every code change. Obtain an independent review, resolve high- and medium-priority findings, and repeat review after fixes until only low-priority observations remain.


