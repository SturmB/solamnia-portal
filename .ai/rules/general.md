---
paths:
  - '**/*.php'
  - .lerd.yaml
---

# General

## Rector enforces these, so let it fix them instead of hand-replicating
`composer rector:check` runs in `composer test`, the pre-push hook, and the `linter` workflow. Run `composer rector` then `composer lint` (Rector first; repeat until `rector:check` is clean, since one pass can expose work for the next). Rector owns: return types on closures and arrow functions (`function (): void`, `fn (): array`), single-return closures becoming arrow functions, no inline FQCNs (names are imported, unused imports removed), no redundant `new` parentheses (`new Foo($x)->bar()`), and `to_route()` over `redirect()->route()`. Deliberately NOT enforced (skipped in `rector.php`, do not apply by hand either): `declare(strict_types=1)`, renaming `$e` in catch blocks, `resolve()` over `app()`, `dispatch(new Job)` over `Job::dispatch()`, the `Date` facade over `Carbon`, `instanceof` in place of null checks, and `#[Override]` on properties.

## PhpStorm Debug button needs XDEBUG_CONFIG passthrough under lerd
PHP runs inside lerd's container, which breaks PhpStorm's Debug button in two ways: (1) PhpStorm forces `-dxdebug.client_host=127.0.0.1`, which inside the container is the container itself; the Lerd PHP CLI interpreter's Configuration options override it with `xdebug.client_host=host.containers.internal` (a later `-d` wins). (2) PhpStorm matches a session by the per-run `XDEBUG_CONFIG=idekey=N` env var, which lerd drops unless `.lerd.yaml` lists it under `env_passthrough`. Without both you get "Connection was not established". Keep the `env_passthrough: [XDEBUG_CONFIG]` entry.
