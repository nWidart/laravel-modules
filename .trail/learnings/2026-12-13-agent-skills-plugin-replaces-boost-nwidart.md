---
title: "Agent skills ship as a Claude Code plugin in plugins/laravel-modules, written against evals; Boost assets removed"
author: Nwidart
date: 2026-12-13
branch: feat/agent-skills
id: l-agent-skills-plugin
scope: repo
status: active
src: agent
touches:
  - .claude-plugin/marketplace.json
  - plugins/laravel-modules/skills/using-laravel-modules/SKILL.md
  - plugins/laravel-modules/skills/architecting-laravel-modules/SKILL.md
  - plugins/laravel-modules/skills/upgrading-laravel-modules/SKILL.md
  - plugins/laravel-modules/evals/README.md
  - tests/Skills/SkillCommandsTest.php
---

## Decided
- The skills follow Anthropic's skill-authoring guidance, not Laravel Boost: spec-only frontmatter (name, description, license, compatibility), SKILL.md bodies well under 500 lines, details in references/ linked one level deep. `resources/boost/` is deleted.
- The repository root is a marketplace (`.claude-plugin/marketplace.json`) whose one plugin is `plugins/laravel-modules`. Both paths are export-ignored, so Composer installs never get them.
- Three skills: using (package mechanics and the gotchas the evals found), architecting (boundaries: Contracts and Events folders or the module.json surface, one-way dependencies, own tables; checked with Mortise), upgrading (12 to 13 and within 13.x).
- Boundary checks use Mortise (`mortise check`). No PHP checker is bundled: it would duplicate Mortise's rules.
- Existing violations are recorded narrowly in the owner's surface with `module:surface` as named debt; the skill forbids turning rules off, `ci.fail: false` and `continue-on-error`.
- `tests/Skills/SkillCommandsTest.php` fails when a skill names a `module:*` command or an option that the package does not register.

## Tried and ruled out
- A first description of the architecting skill did not trigger on Haiku for "create an Invoices module; an invoice belongs to a customer": Haiku built the module by hand and added a cross-module belongsTo. Descriptions that say "load before creating a module that needs another module's data" and name "belongs to" fixed it (2 of 2 runs).
- Unquoted YAML descriptions break as soon as they hold ": ". Descriptions are JSON-quoted strings.

## Watch out
- Evals are billed model runs and do not run in CI. Run the cases a skill change touches on Haiku, Sonnet and Opus (`plugins/laravel-modules/evals/README.md`).
- `claude plugin eval` deletes transcripts unless `--keep-temp` is given, and `--case` keeps only the last glob.
- The Laravel 13 skeleton's AGENTS.md and CLAUDE.md push agents to install Boost; `evals/support/prepare.sh` removes them from the base app.
