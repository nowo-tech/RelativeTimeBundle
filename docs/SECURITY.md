# Security

## Table of contents

- [Scope](#scope)
- [Threat model](#threat-model)
- [Release security checklist (12.4.1)](#release-security-checklist-1241)
- [AI security audit (REQ-SEC-004)](#ai-security-audit-req-sec-004)

## Scope

This bundle formats dates as human-readable relative strings. It does not persist data, expose HTTP endpoints, or handle authentication.

## Threat model

| Topic | Notes |
| ----- | ----- |
| Input parsing | Invalid date strings raise `InvalidArgumentException`; callers should validate user input before formatting. |
| DoS | Relative calculation uses integer arithmetic and fixed unit tables; no unbounded loops over user-controlled length. |
| XSS | Twig filters are not marked HTML-safe; escape output in templates as usual (`{{ date\|relative_time }}` is auto-escaped). |
| Secrets | No credentials in configuration. |
| Runtime settings (1.4, REQ-RUNTIME-004) | Only `just_now_threshold_seconds`, `max_unit`, `default_locale` and `default_timezone` may come from the database (opt-in `runtime_settings.source: instance_settings`, or a host provider). None is a secret, a security control or an outbound endpoint. `RelativeTimeConfig` validates every value (threshold clamped to 0..31536000 s; unknown unit, locale or timezone replaced by the configured value or the default), so a stored value can change wording only. Env-only, never from the database: `translation_domain` and `runtime_settings.source`. A store error is logged with the exception class only and the configured values apply. |
| i18n | Translation catalogues are static YAML shipped with the package; app overrides follow Symfony Translator precedence. |

Report vulnerabilities privately as described in [`.github/SECURITY.md`](../.github/SECURITY.md).

## Release security checklist (12.4.1)

Before tagging a release, confirm:

| Item | Notes |
|------|--------|
| **SECURITY.md** | This document is current and linked from the README where applicable. |
| **`.gitignore` and `.env`** | `.env` and local env files are ignored; no committed secrets. |
| **No secrets in repo** | No API keys, passwords, or tokens in tracked files. |
| **Recipe / Flex** | Default recipe templates do not ship production secrets. |
| **Input / output** | Date inputs validated; Twig output auto-escaped (filters not HTML-safe). |
| **Dependencies** | `composer audit` run; issues triaged. |
| **Logging** | Bundle does not log secrets or PII. |
| **Cryptography** | Not used. |
| **Permissions / exposure** | No routes or admin UI; service/Twig only. |
| **Limits / DoS** | Fixed unit table; invalid dates fail fast with exceptions. |
| **AI security audit (REQ-SEC-004)** | Pass recorded in monorepo `BUNDLES_SECURITY_ANALYSIS.md`. |

Record confirmation in the release PR or tag notes.

## AI security audit (REQ-SEC-004)

| Field | Value |
|-------|--------|
| Date | 2026-07-30 |
| Method | Cursor / Nowo static AI security review (diff + baseline `src/` / Twig / recipe) |
| Grade | **Pass (good)** |
| Overall risk | **Low** |
| Open Critical / High / Medium | None |
| Notes | No persistence, routes, or secrets; Twig filters not HTML-safe (auto-escaped); remediations were docs/Makefile/CoC only |
