---
name: php-psr-http-workflow
description: Use when implementing or reviewing HTTP requests and responses in this PHP library, especially with PSR-7 messages, PSR-17 factories, or PSR-18 clients.
---

# PHP PSR HTTP workflow

Use the PHP-FIG specifications as the source of truth:

- [PSR-7: HTTP Message Interfaces](https://www.php-fig.org/psr/psr-7/)
- [PSR-17: HTTP Factories](https://www.php-fig.org/psr/psr-17/)
- [PSR-18: HTTP Client](https://www.php-fig.org/psr/psr-18/)

This project requires `psr/http-client` and `psr/http-factory`. PSR-18 works with PSR-7 request and response messages; PSR-17 provides standard factories for creating PSR-7 objects.

## Workflow

1. Inspect the existing HTTP-related code and dependencies before changing it. Preserve the project's abstractions and avoid coupling library code to a specific HTTP client or message implementation when the PSR interfaces suffice.
2. Use PSR-17 factories to create messages or streams when needed. Treat PSR-7 message `with*` methods as immutable: use their returned instances. Be mindful that message bodies are streams and may have mutable cursor/content state.
3. Use a PSR-18 client to send requests. A valid HTTP response with a 4xx or 5xx status is still a response, not a client exception; handle status codes and API-level errors in the calling library. Distinguish request and network failures through the PSR-18 exception interfaces.
4. Follow HTTP semantics from the relevant specifications: header names are case-insensitive, and headers can have multiple values. Avoid assuming that a response body can be read repeatedly without rewinding or replacing its stream.
5. Test using PSR interfaces and deterministic mock clients/responses. Cover successful responses, relevant HTTP error statuses, malformed or unexpected bodies, and client/network exceptions without making tests depend on a live service.
6. For Horizons-specific request parameters and response semantics, also follow the `horizons-api-workflow` skill and the official JPL documentation. For validation, use `make phpstan` for `src/` static analysis and `make test` for unit tests in the repository's Docker environment; do not run PHP, Composer, or tests directly on the host.
