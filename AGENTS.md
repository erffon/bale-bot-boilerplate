# Repository Guidelines

## Project Structure & Module Organization

This checkout currently contains only `.idea/` project metadata. No application source, tests, assets, or dependency manifests are present yet. As the project grows, keep runtime code in a clearly named source directory (for example, `src/`), tests in `tests/`, and static files in `assets/`. Keep generated output and local IDE state out of source control unless the project explicitly needs them.

## Build, Test, and Development Commands

No build or test commands are defined in this checkout. Before adding commands, add the appropriate project manifest or task file and document the canonical workflows here. For PHP contributions, use the project’s configured PHP runtime and add reproducible Composer scripts for common tasks when Composer is introduced; do not assume a particular framework or test runner.

## Coding Style & Naming Conventions

The IDE metadata indicates a PHP-oriented project and has PHP_CodeSniffer, PHP CS Fixer, PHPStan, Psalm, and Mess Detector integrations configured, but no rulesets or source files are present. Follow the conventions selected by the first project manifest and commit those rules with the code. Use descriptive names, consistent formatting, and keep each module focused. Avoid committing personal workspace settings from `.idea/`.

## Testing Guidelines

There is no test framework or coverage requirement configured yet. Add tests alongside the chosen framework setup, place them under `tests/`, and use clear names that describe the behavior being checked (for example, `UserServiceTest.php`). Document the test command when it becomes available, and run relevant checks before submitting changes.

## Commit & Pull Request Guidelines

Git history is unavailable in this checkout, so no repository-specific commit convention can be confirmed. Use short imperative commit subjects (for example, `Add webhook handler`) until maintainers establish a convention. Pull requests should explain the change and its motivation, list validation performed, link related issues when available, and include screenshots for user-visible changes.

## Security & Configuration Tips

Do not commit credentials, tokens, or machine-specific configuration. Provide safe example configuration with secrets represented by placeholders, and document required environment variables when the application setup is added.
