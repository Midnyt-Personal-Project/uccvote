# UCC Voting System — Claude Code Guide

## Project Overview
A voting application for UCC (University of Cape Coast). Currently focused on building out user management features.

## Current Development Focus
- **Users page**: Single user creation and bulk user upload
- Recently added: BulkImportController, UserController, UserImportController
- Building UI views and backend logic to handle both individual user creation and CSV/file-based bulk imports

## Tech Stack
- **Framework**: Laravel (PHP)
- **Frontend**: Blade templates (with Vue/JS in public/build/)
- **Testing**: PHPUnit (Feature tests)
- **Database**: MySQL (or similar, configured in .env)

## Project Structure
- `app/Http/Controllers/` — Application logic (UserController, BulkImportController, etc.)
- `resources/views/` — Blade templates for UI
- `routes/web.php` — Route definitions
- `tests/Feature/` — Feature tests (UserManagementTest, VoterUploadTest)

## Development Setup
- Uses Laravel's standard Artisan CLI (`php artisan` commands)
- Tests run via PHPUnit: `./vendor/bin/phpunit`
- Build assets in `public/build/` (managed by Vite or similar)
- `.env` file configured for local development

## Code Conventions
Learn from existing code patterns in the codebase.

## Notes for Claude
- When adding features, prioritize the users page functionality (single + bulk creation)
- Test new functionality with feature tests when possible
- The project already has testing infrastructure; check existing tests for patterns
