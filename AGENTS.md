# Working on Laraloop

Read the [constitution](.specify/memory/constitution.md), [contribution guide](CONTRIBUTING.md)
and the issue or feature spec. Use English for code, documentation and discussions.
Preserve locale files, translation examples and assertions in the language they test.

- PHP lives in `src/`. React and TypeScript live in `frontend/src/`. Public APIs are
  described in `docs/`. Keep the [Playground](playground/README.md) on the published exports.
- Start with the smallest test that exercises the change. Test behavior through the
  package boundary when changing authorization, rendering or distribution.
- Protect contributors' work, local previews, credentials and databases. Use the
  [isolated test environment](playground/docs/testing.md) for browser tests.
- Record meaningful design choices and open questions where future contributors
  can find them. Keep details specific to one machine out of the repository.
- Describe the change, tests, skipped checks and outstanding risks in the PR.
  Publishing packages and tagging releases are separate maintainer actions.
