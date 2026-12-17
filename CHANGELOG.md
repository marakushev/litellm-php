# Changelog

## 0.1.0 — Unreleased

- Standalone PHP 8.2+ client for LiteLLM Proxy using Symfony HttpClient.
- Typed chat completions and unbuffered single-use SSE streams, with tool deltas and usage.
- Tool calling, JSON mode/JSON Schema and image input parameters.
- Embeddings and model listing.
- Request metadata, per-call options, request IDs, typed exceptions and optional PSR-3 logging.
- Symfony Bundle with default/named clients, environment configuration and custom HTTP services.
- Protocol/container tests, opt-in Proxy integration, static analysis and GitHub Actions.

Publication to GitHub/Packagist is a separate release step. See `docs/releasing.md`.
