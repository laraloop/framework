# Laraloop Playground

The Laravel host consumes the local Laraloop PHP and compiled frontend packages. It contains
working examples and isolated browser fixtures; it is not a separate framework or prototype.

- [Panel map](docs/panels.md): eight demo Panels, fixture boundaries, URLs, source locations and walkthroughs.
- [Development](docs/development.md): installation, manual environment, server and build/watch commands.
- [Resource examples](docs/resources.md): Table, Action, Form, Detail and relation scenarios.
- [Tests and isolated demo](docs/testing.md): verification, reset safety and PlaygroundDemoSeeder.

## Review the integrated demo

Open [Posts](http://127.0.0.1:8011/admin/posts), sign in as `editor@example.test` with the synthetic
password `password`, and use the Panel menu in the TopNav. Dashboard, Search, Notifications,
Operations, Authentication and both Account examples use the same data. Admin's sidebar groups
lead to the Resource examples. See the [Panel map](docs/panels.md) for the complete tour.

The integrated seed is **only for the verified isolated browser database**. Resetting it
replaces review edits; follow [the safety checks](docs/testing.md). Do not seed or reset the
manual database to switch examples. `.env`, `database/manual.sqlite`, port 8000 and unrelated
processes must be preserved. The Operations demo needs the controlled
[queue worker](docs/panels.md#queued-actions-demo).

### HasMany associations

In Admin → Relation posts, open **G Associate review**, **H Association source** or
**I Empty associations**. Comments offers Associate (required `post_id`); Notes offers
Associate, Associate free notes, and row/bulk Dissociate (nullable `post_id`). Tags keeps
Attach/Detach. The integrated `PlaygroundDemoSeeder` includes 24 Notes and 24 Comments;
`HasManyAssociationsSeeder` is the independent browser fixture. Use only the verified
isolated database described in [testing](docs/testing.md), never the manual database.

### Adaptive controls

Use Admin → Posts for quick filters, PowerSearch and View Options; switch to advanced
search to try several draft changes before Done. Admin → Presentation posts → Create
shows local Tokenizers; Relation posts → Create → Tags and file shows remote selection.
Dialog posts → Create demonstrates a Form that keeps its opening surface during resize.
Astryx 0.7.11 selects native sheets for a coarse pointer below 768px wide or 500px high;
narrow mouse input keeps popovers. These examples share the existing isolated demo.
