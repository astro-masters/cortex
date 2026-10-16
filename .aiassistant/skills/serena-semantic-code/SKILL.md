---
name: serena-semantic-code
description: Use Serena MCP for semantic code navigation, symbol analysis, reference discovery, architecture exploration, and safe multi-file refactoring. Invoke for classes, methods, functions, interfaces, implementations, usages, inheritance, rename, moving code, or understanding large and unfamiliar codebases. Do not invoke for simple text edits, configuration files, logs, documentation, or shell-only tasks.
---

# Serena Semantic Code Workflow

Use Serena MCP as the primary tool whenever the task depends on the semantic structure of source code rather than plain text matching.

## Goals

- Minimize unnecessary file reads and token usage.
- Work with symbols instead of line ranges whenever possible.
- Find real references and implementations rather than textual matches.
- Make multi-file refactors safer and more complete.
- Preserve existing architecture and project conventions.
- Verify every modification with diff, diagnostics, and tests.

## Mandatory Serena-First Scenarios

Use Serena before broad file reads, grep, or manual multi-file edits when the request involves any of the following:

1. Finding a class, interface, trait, enum, method, function, constant, property, component, composable, store, handler, DTO, entity, repository, service, command, event, listener, or other named symbol.
2. Finding references, usages, callers, implementations, overrides, inherited members, or related symbols.
3. Understanding the structure or responsibility of a large file, class, module, package, or unfamiliar subsystem.
4. Tracing a call path or dependency path across multiple files.
5. Renaming a symbol and updating its references.
6. Replacing or extending the body of a method, function, class, or other symbol.
7. Inserting code before or after a known symbol.
8. Performing a refactor that affects multiple source files.
9. Determining whether a symbol can be safely removed.
10. Investigating duplicate names where text search may produce ambiguous results.
11. Working in a large monorepo or polyglot repository where reading complete files would create excessive context.
12. Reviewing a proposed code change for architectural impact.

Typical user phrases that should trigger this skill include:

- "Find all usages/references/callers of..."
- "Where is this method/class/interface used?"
- "Find every implementation of..."
- "Show the structure of this class/module."
- "Trace how this request/message/event is handled."
- "Rename this class/method/service everywhere."
- "Move this class or method."
- "Refactor this service/module."
- "Which code depends on this?"
- "Can this symbol be safely deleted?"
- "Understand this subsystem before changing it."
- "Change this behavior across the project."

## Do Not Use Serena as the Primary Tool For

Prefer the agent's native file, patch, search, terminal, or browser tools when the task is primarily:

- Editing Docker Compose, YAML, JSON, TOML, XML, `.env`, Markdown, documentation, or plain text.
- Changing one known literal, label, CSS value, timeout, version, or configuration property.
- Reading logs or command output.
- Running Git, tests, linters, formatters, builds, migrations, or shell commands.
- Creating a small new file from a complete specification.
- Searching for arbitrary text, URLs, error messages, translations, or comments.
- Editing generated code or build artifacts.
- Working in a language or file type unsupported by the active Serena backend.

Serena may still be used later if the task expands into semantic source-code analysis.

## Required Workflow

### 1. Confirm the project

Before semantic work:

- Confirm that Serena MCP is available.
- Confirm or activate the correct project root.
- Do not analyze the home directory, IDE directory, or an unrelated workspace.
- Respect `.serena/project.yml`, ignored paths, repository boundaries, and generated-code exclusions.

If the wrong project is active, correct it before continuing.

### 2. Build a compact semantic map

Start with the smallest useful semantic query:

1. Use a symbols overview for the relevant file, class, or module.
2. Use symbol search to locate exact declarations.
3. Read only the bodies needed for the current decision.
4. Use references or implementation search to understand impact.
5. Expand to neighboring symbols only when evidence requires it.

Do not read an entire large file when a symbol overview or targeted symbol body is sufficient.

### 3. Plan from semantic evidence

Before modifying code:

- Identify the exact target symbols.
- Identify callers, references, implementations, tests, and contracts affected.
- Distinguish direct references from textual coincidences.
- Note public API, inheritance, framework wiring, dependency injection, serialization, routing, ORM metadata, templates, and configuration that may not be covered by a rename.
- Preserve existing naming, layering, and architectural patterns.

For framework-driven or dynamic references, supplement Serena with targeted text search where appropriate.

### 4. Apply the smallest safe modification

Prefer Serena semantic editing operations when changing whole symbols or performing structural refactors:

- Rename a symbol through Serena rather than global text replacement.
- Replace a symbol body rather than patching fragile line ranges.
- Insert code relative to a symbol rather than a line number.
- Use reference information before deleting or changing visibility.
- Avoid unrelated formatting or opportunistic cleanup.

For a tiny one-line change inside a known method, a native patch may be more efficient after Serena has identified the correct target.

### 5. Verify independently

After changes:

1. Inspect `git diff` and `git status`.
2. Search for stale names or missed dynamic references.
3. Run relevant diagnostics, type checks, linters, and tests.
4. Check imports, namespaces, dependency injection configuration, routes, templates, serialization names, ORM mappings, event registrations, and generated artifacts when relevant.
5. Confirm that no unintended files were changed.

A successful Serena operation is not proof that the application still works.

## Preferred Serena Tool Order

Use the closest available Serena tools in this order:

1. Project activation or project check.
2. Symbol overview.
3. Symbol lookup.
4. Reference, implementation, caller, or hierarchy lookup.
5. Targeted symbol-body read.
6. Semantic edit such as rename, body replacement, or insertion relative to a symbol.
7. Diagnostics where available.
8. Native `git diff`, tests, and static analysis.

Exact tool names may vary by Serena version and language backend. Select the semantically equivalent available tool.

Common tools include:

- `get_symbols_overview`
- `find_symbol`
- `find_referencing_symbols`
- `rename_symbol`
- `replace_symbol_body`
- `insert_before_symbol`
- `insert_after_symbol`

Do not call tools merely to demonstrate that Serena is connected. Every call must advance the task.

## Hybrid Search Rules

Serena semantic search is authoritative for code symbols, but it may not detect all dynamic or string-based references.

Combine Serena with targeted text search for:

- Symfony service IDs, YAML/XML configuration, routes, Messenger routing, event names, serializer groups, Twig templates, Doctrine metadata, environment variables, and attributes interpreted dynamically.
- JavaScript/Vue component names referenced through strings, dynamic imports, route names, store IDs, emitted event names, template refs, and plugin registration.
- Reflection, dependency injection aliases, class names stored as strings, factories, registries, annotations, generated proxies, and runtime discovery.
- SQL identifiers, migration names, table names, queue names, cache keys, feature flags, and external API field names.

Do not replace semantic analysis with broad grep. Use text search only for references that are plausibly non-semantic.

## Large Repository Strategy

For a large project or monorepo:

- Restrict searches to the relevant module or directory when possible.
- Use overview first, body second.
- Avoid reading `vendor`, `node_modules`, build output, cache, coverage, logs, and generated files unless specifically required.
- Do not start multiple Serena projects or language servers without a clear need.
- Keep findings concise and store only durable project knowledge.

## Failure and Fallback

If Serena is unavailable, the project cannot be activated, the language server fails, or the file type is unsupported:

1. State the limitation briefly.
2. Fall back to targeted native search and file reads.
3. Narrow by directory, namespace, symbol name, and file type.
4. Validate references manually.
5. Do not claim semantic completeness.

If Serena returns incomplete or suspicious results, verify with targeted text search and project diagnostics.

## Completion Standard

Before marking a task complete, report:

- Which symbols or architectural areas were inspected.
- Which semantic references or implementations influenced the change.
- What files were modified.
- Which checks and tests were run.
- Any dynamic references or unverified areas that remain.

Do not claim that all usages were updated unless references, dynamic string usages, and tests were checked.
