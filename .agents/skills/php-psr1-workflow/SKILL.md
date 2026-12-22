---
name: php-psr1-workflow
description: Use when writing or reviewing PHP code for PSR-1 compliance, especially file structure, namespaces, class names, constants, and method names.
---

# PHP PSR-1 workflow

Use the [official PHP-FIG PSR-1 specification](https://www.php-fig.org/psr/psr-1/) as the source of truth. This repository also requires PSR-12, which includes PSR-1 requirements; follow PSR-12 for style details.

For PHP code changes in this repository, also apply the `recursive-code-review` skill. The PHP standards workflow supplements that review workflow; it does not replace it.

## Checklist

- Use only `<?php` and `<?=` PHP tags, and save PHP source as UTF-8 without a BOM.
- Put `declare(strict_types=1);` on the first line as `<?php declare(strict_types=1);`, with no second declaration line or trailing space.
- Keep declaration files free of execution side effects where practical. Do not mix declarations with output, file or network operations, configuration changes, or other work performed merely by including the file.
- Use formal namespaces and follow the repository's Composer PSR-4 mappings. Keep each class in its matching file and namespace.
- Name classes in `StudlyCaps`, class constants in `UPPER_SNAKE_CASE`, and methods in `camelCase`.
- PSR-1 does not prescribe property naming. Follow the established project convention consistently instead of imposing a new one.

## Workflow

1. Inspect the target file and nearby code before changing names or structure. Preserve public APIs unless the request explicitly calls for a breaking change.
2. Follow PSR-1/PSR-12 and existing repository standards rather than inventing ad-hoc style changes.
3. Check Composer's PSR-4 mapping when adding or moving classes, and keep file paths and namespaces aligned.
4. Before running a common validation task, check the Makefile for a suitable target. Use `make phpstan` for `src/` static analysis and `make test` for unit tests, and run PHP commands and tests in the repository's Docker container, following the repository instructions.
