# Changelog

All notable changes to this package are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and [Semantic Versioning](https://semver.org/).

## [0.1.0] - 2026-12-13

### Added

- Laravel service provider, facade and configuration.
- Buffered `track()` API with automatic user ID.
- Batch ingest after the response, with a bounded in-memory retry buffer.
- Feature and unit tests (payload, client, manager, middleware, provider).
