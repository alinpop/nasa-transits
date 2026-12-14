---
name: horizons-api-workflow
description: Use when adding, changing, debugging, or testing this PHP library's NASA JPL Horizons API requests, ephemeris handling, or transit-related behavior.
---

# NASA JPL Horizons API workflow

Use the official JPL documentation as the source of truth:

- [Horizons API documentation](https://ssd-api.jpl.nasa.gov/doc/horizons.html)
- [Horizons system manual](https://ssd.jpl.nasa.gov/horizons/manual.html)

## Workflow

1. Inspect the relevant source, tests, Composer autoload mappings, and Docker/Makefile setup before making changes. Follow the existing project structure and conventions; do not assume files or behavior that are not present.
2. Check the current JPL documentation for the endpoint, request parameters, supported values, response format, units, and time conventions relevant to the change. Do not infer API behavior from old examples or undocumented defaults.
3. Keep request construction and response handling consistent with the library's existing design. Handle API errors and unexpected responses explicitly; do not silently substitute plausible-looking data.
4. Prefer deterministic tests using fixtures or mocked HTTP responses. Cover the changed behavior and relevant invalid, empty, or error responses without relying on a live Horizons request, unless live verification is specifically requested.
5. Validate the change using the repository's Docker environment. Before a common task, check for a suitable Makefile target. Use it if it runs inside the repository's Docker container; otherwise run the equivalent command through the `app` service defined in `docker-compose.yaml`, for example `docker compose run --rm app <command>`. Do not run PHP, Composer, or PHP tests directly on the host or in a different image.
6. Follow the repository's PSR-12 style and Composer PSR-4 autoload mappings. Keep changes focused and update user-facing documentation when behavior or usage changes.
