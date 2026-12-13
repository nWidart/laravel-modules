# Evals for the laravel-modules skills

Each case is a folder in the layout that `claude plugin eval` reads: `prompt.md` (run settings and
the user's prompt), `case.yaml` (name, tags, what success looks like, the scaffold script),
`graders/` (one checked statement per file) and `place-files.sh` (builds the case's app).
Cases are grouped by the skill they test: `using/`, `architecting/` and `upgrading/`, tagged the same.

## Prepare once

The scaffold of a case has 120 seconds and no network cache, so the Laravel apps are built
beforehand, into `.cache/` (ignored by git):

```bash
plugins/laravel-modules/evals/support/prepare.sh          # --force rebuilds
```

The apps install `nwidart/laravel-modules` from Packagist, as a user would. A case starts from a
copy, adds its modules with the package's own `module:make`, then copies its hand-written files.

The architecting cases also need [Mortise](https://github.com/mortise-dev/mortise) on `PATH`
(`mortise --version`).

## Run

From `plugins/laravel-modules`:

```bash
claude plugin eval . --scaffold --trust-plugin --allow-tools Bash Write Edit \
  --model sonnet --runs 3 -j 4
claude plugin eval . --scaffold --trust-plugin --allow-tools Bash Write Edit \
  --tag architecting --model haiku
```

Each run is a real, billed model run. The command runs every case with the plugin and without
it, and reports the difference. Test each skill change with Haiku, Sonnet and Opus.

Graders can only read the transcript and the files of the workspace: no grader runs a command.
So checks that need PHP, such as "the tests pass" or "`mortise check` reports no problem", are
judged by an `llm` grader from the commands and output in the transcript.
