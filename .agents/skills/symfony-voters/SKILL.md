---
name: symfony-voters
description: Use only when changing Symfony application code. Implement granular authorization with Symfony Voters; decouple permission logic from controllers; test authorization separately. Do not use for non-Symfony code, backend-independent work, or general questions without code changes.
capabilities: [read, search, edit, shell]
tags: [security]
# projected by `bun run build` — do not edit by hand
allowed-tools:
  - Read
  - Glob
  - Grep
  - Write
  - Edit
  - Bash
---

# Symfony Voters (Symfony)

## Scope
Apply this skill only to Symfony application code in a project that uses the relevant component. Check installed package and PHP versions before applying examples, and follow the project AGENTS.md and existing architecture.

## Use when
- Hardening access-control or validation boundaries.
- Aligning voters/security expressions with domain rules.

## Default workflow
1. Map actor/resource/action decision matrix.
2. Implement voter/constraint logic at the right boundary.
3. Wire checks at controllers and API operations.
4. Test allowed/forbidden/invalid paths comprehensively.

## Guardrails
- Avoid policy logic duplication across layers.
- Do not leak privileged state via error detail.
- Preserve explicit deny behavior for sensitive actions.

## Progressive disclosure
- Use this file for execution posture and risk controls.
- Open references when deep implementation details are needed.

## Output contract
- Security boundary updates.
- Integration points enforcing decisions.
- Negative-path test results.

## References
- `reference.md`
