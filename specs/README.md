# Feature specs

Use a short, unique directory such as `specs/001-saved-filters/`. Choose the next
available number after checking open pull requests. This repository starts its own
sequence. Copy the [templates](../.specify/templates) into that directory.

| File       | Purpose                                                          |
| ---------- | ---------------------------------------------------------------- |
| `spec.md`  | User need, acceptance scenarios and decisions from clarification |
| `plan.md`  | Approach, public contracts, migration and verification           |
| `tasks.md` | Small verifiable steps, including tests and documentation        |

With an existing Spec Kit integration, use its specify, clarify, plan, tasks and
implement commands in that order. Keep agent configuration local. In a manual
workflow use the same files and discuss unresolved choices on the issue.
Capture the review outcome in the pull request. See [Contributing](../CONTRIBUTING.md).
