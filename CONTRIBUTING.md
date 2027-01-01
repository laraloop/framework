# Contributing to Laraloop

Start with the [Playground](playground/README.md) to reproduce a problem. For security
reports use the [private reporting process](SECURITY.md). Write in English, except for
translations and the tests that exercise them.

## Set up a development checkout

Use PHP 8.3+ with intl, SQLite, PDO SQLite and zip, Composer 2, Node 24.22.3 or a later
24.x release and pnpm 12.15.0. From a clean clone run

```sh
composer install
composer --working-dir=playground install
pnpm install --frozen-lockfile
pnpm build
```

[Run the Playground](playground/docs/development.md) to explore the UI. Keep manual
data separate from the [disposable browser database](playground/docs/testing.md).

## Choose the right process

A small fix or documentation improvement can go directly to a focused pull request.
Include a regression test for a bug. For substantial changes, start an issue and
agree on the user problem with a maintainer before coding. We recommend
[Spec Kit](https://github.com/github/spec-kit) for this work. You can follow the
same steps manually. A particular editor, assistant or subscription is never required.

1. **Specify.** Describe an observable user outcome, acceptance scenarios and what stays out of scope.
2. **Clarify.** Resolve questions about behavior, compatibility, permissions and edge cases with maintainers. Update the spec.
3. **Plan.** Map the public API, affected packages, risks, migration and tests. Check the [constitution](.specify/memory/constitution.md).
4. **Tasks.** Break the plan into independently verifiable steps.
5. **Implement.** Keep changes scoped. Update examples, tests and the relevant guide.
6. **Review.** Open a pull request. Ask an independent reviewer to verify the behavior, address findings and repeat affected checks.
7. **Merge.** A maintainer confirms acceptance and merges the contribution. Releases are handled separately.

See [Feature specs](specs/README.md) for the directory layout and templates.

## Test a change

Run the smallest relevant checks first. For example, run `vendor/bin/phpunit --filter AccountPasswordTest`
for account behavior, or `pnpm test:browser foundation.spec.ts` for the core browser journey.
Install Chromium once with `pnpm exec playwright install chromium`. Run only one browser
suite per checkout. It starts its own server on port 8011 and resets its dedicated database.

| Area                                     | Command                                                      |
| ---------------------------------------- | ------------------------------------------------------------ |
| Framework and host                       | `composer test` and `composer --working-dir=playground test` |
| React                                    | `pnpm test:ts`                                               |
| Static checks                            | `pnpm quality:check`                                         |
| Browser integration                      | `pnpm test:browser`                                          |
| Packed frontend and themes               | `pnpm test:consumer`                                         |
| External Laravel host and plugin upgrade | `pnpm test:plugin-consumer`                                  |

Build first. The plugin test uses `git archive HEAD` for PHP and the local frontend build.
Run it on a clean committed candidate with Git, unzip, network access and Chromium.
It uses temporary directories and installs dependencies from the public registries.

Pull requests run static checks, unit tests and a short Chromium journey. Maintainers
can run the entire browser suite and external consumer checks from GitHub Actions
by selecting **Framework checks** and enabling the full run.

## Submit a pull request

Explain the user impact and include the checks you ran. For UI changes show the affected
states, including a compact layout and keyboard behavior where relevant. Do not include
private data, credentials or build output. Contributions are licensed under [MIT](LICENSE).
