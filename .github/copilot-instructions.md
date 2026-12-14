# PHP coding standards

- Follow PSR-12 for PHP code style.
- Follow the repository's Composer PSR-4 autoload mappings for namespaces and class locations.
- Run PHP code, Composer commands, and PHP tests inside the repository's Docker image/container; do not run them directly on the host.
- Before running a common development task, check the Makefile for an existing target. Prefer it when it runs the task inside the repository's Docker container; otherwise run the equivalent command in that container.
- Keep changes consistent with nearby code, and do not reformat unrelated code.
