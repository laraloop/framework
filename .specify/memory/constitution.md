# Laraloop constitution

These principles apply to changes proposed by people and coding agents. We use them to
review designs and contributions against the same public API.

## I. Keep the core modular

The host owns its Eloquent models, domain rules and custom components. Every new
dependency or abstraction should remove a concrete obstacle. Show a small example
before adding a new extension point. Built-in components and extensions use the
same public contracts.

## II. Design for PHP and typed extensions

A developer can build an ordinary Panel and Resource in PHP. Keep public PHP methods,
TypeScript contracts and registration keys explicit. Document and test any additional
React code required by a custom renderer using the distributed packages.

## III. Authorize every operation on the server

Check identity, Panel access, query scope and policy permissions independently.
Apply the host's tenant boundaries to relationships, bulk commands and queued work.
A hidden control or client-supplied identifier cannot authorize a request.

## IV. Protect data integrity

Validate writes on the server. Define what happens on retries, partial failure and
concurrent edits. Use atomic changes or duplicate protection where required. Test the
result a user can observe after a failed or repeated operation.

## V. Build accessible interfaces with Astryx

Use official components, themes and supported APIs. Compose components when needed.
Do not patch, fork or ship modified dependencies. Document missing APIs and discuss
the trade-off with maintainers. Check keyboard access, focus and compact layouts.
Target WCAG 2.2 AA.

## VI. Keep PHP and React compatible

Keep Inertia page names, payloads, errors, redirects and JSON responses in sync
with the TypeScript runtime. Treat renderer contracts and documented exports as
public API. Communicate breaking changes and provide migration guidance.

## VII. Respect privacy and traceability

Keep credentials, private infrastructure and real customer data out of examples,
logs, commits and release archives. Use synthetic fixtures and isolated databases.
Sensitive actions should have a traceable outcome without leaking private payloads.

## VIII. Verify what users install

Write tests proportionate to the change. Cover denial and failure paths. A maintainer
or independent reviewer checks the candidate and any fixes before merge. For packaging
changes, install the artifacts in a clean external app and verify an upgrade. Report
coverage, limitations and any tests that were skipped.

## Governance

Discuss changes to these principles in a pull request with an example and a migration
plan when needed. Maintainers decide on changes to scope, public APIs and releases.
Use semantic versioning for public packages. See [Contributing](../../CONTRIBUTING.md)
for the recommended workflow.

**Version** 1.0.0 · **Adopted** 2027-01-01
