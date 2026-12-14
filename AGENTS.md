# Repository Guidelines

## Project Structure & Module Organization

This is a PHP 8.1+ Bale bot boilerplate. Keep framework code in `core/` and bot features in `src/`. The `src/` directory should contain `core.php` plus one directory per feature; each feature directory exposes its behavior through `main.php`. Keep generated output and local IDE state out of source control unless the project explicitly needs them.

## Build, Test, and Development Commands

There is no Composer manifest or test framework configured. Use the project PHP runtime for syntax checks (`php -l`) and document any new repeatable development commands when they are introduced. Do not assume a particular framework or test runner.

## Coding Style & Naming Conventions

The IDE metadata indicates a PHP-oriented project and has PHP_CodeSniffer, PHP CS Fixer, PHPStan, Psalm, and Mess Detector integrations configured, but no rulesets or source files are present. Follow the conventions selected by the first project manifest and commit those rules with the code. Use descriptive names, consistent formatting, and keep each module focused. Avoid committing personal workspace settings from `.idea/`.

## Testing Guidelines

There is no test framework or coverage requirement configured yet. Add tests alongside the chosen framework setup, place them under `tests/`, and use clear names that describe the behavior being checked (for example, `UserServiceTest.php`). Document the test command when it becomes available, and run relevant checks before submitting changes.

## Commit & Pull Request Guidelines

Git history is unavailable in this checkout, so no repository-specific commit convention can be confirmed. Use short imperative commit subjects (for example, `Add webhook handler`) until maintainers establish a convention. Pull requests should explain the change and its motivation, list validation performed, link related issues when available, and include screenshots for user-visible changes.

## Security & Configuration Tips

Do not commit credentials, tokens, or machine-specific configuration. Provide safe example configuration with secrets represented by placeholders, and document required environment variables when the application setup is added.
