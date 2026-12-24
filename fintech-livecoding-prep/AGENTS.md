# Project conventions for AI agents

## Fintech Livecoding Prep

- **Task directories**: `fintech-livecoding-prep/task-XX/` each contains `TASK.md`, `tests/TaskXXTest.php`, and a skeleton `solution.php`.
- The **developer** writes code in `solution.php`. The AI agent never edits solution files.
- The **AI agent** may edit `TASK.md` and test files (`tests/*Test.php`) to refine specs, add test coverage, enforce constraints, and provide feedback.
- Tests are written upfront for TDD (red phase). The developer makes them green.
- `composer t <num>` runs `phpunit --filter "Task<num>Test"`.
- `composer test` runs `phpunit --testdox` (all tasks).
