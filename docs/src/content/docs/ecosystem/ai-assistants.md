---
title: Use the package with AI coding assistants
description: The agent skills plugin of laravel-modules, how to install it in Claude Code and other agents, and the llms.txt files of this site.
---

The repository is a Claude Code plugin marketplace with one plugin, `laravel-modules`. The plugin gives your coding agent three skills, so it builds modules the way the package expects and keeps them apart. This site also publishes plain-text `llms.txt` files for language models.

## The skills

| Skill | The agent uses it when | It teaches |
| --- | --- | --- |
| `using-laravel-modules` | A task touches a `Modules/<Name>` folder or a `module:*` command | Where module code goes, the generators, and the rules agents get wrong: module routes and `auth:sanctum`, running module tests, migrating one module, module config keys, listener discovery |
| `architecting-laravel-modules` | A module depends on another, modules depend on each other, or you ask about structure or boundaries | What becomes a module, contracts and events between modules, the public surface (`Contracts`, `Events`, `module:surface`), breaking cycles, data ownership, and checking all of it with `mortise check` |
| `upgrading-laravel-modules` | You upgrade the package or Laravel, or an error starts after an update | The 12 to 13 steps, the `modules_statuses.json` format, published config and stubs, deprecated `Module::boot()` code, and what to check afterwards |

Each skill keeps its details in reference files that the agent reads only when the task needs them.

For sample prompts for each skill, see [Work with a coding agent](/laravel-modules/start-here/work-with-an-agent/).

## Install in Claude Code

```text
/plugin install laravel-modules --marketplace nWidart/laravel-modules
```

This needs Claude Code 2.1.275 or later. On older versions, add the marketplace first:

```text
/plugin marketplace add nWidart/laravel-modules
/plugin install laravel-modules@laravel-modules
```

Run `/plugin marketplace update laravel-modules` to get new versions of the skills. The plugin's version follows the package major: its skills describe 13.x, and each one checks the installed version first.

The architecture skill checks boundaries with the [Mortise](https://github.com/mortise-dev/mortise) command line tool. Install it from the release archives, or with `cargo install --locked mortise-cli`. Without Mortise, the agent follows the same rules and checks the imports by hand.

## Use the skills in other agents

The skills are plain `SKILL.md` files in the [Agent Skills](https://agentskills.io) format, with only the standard frontmatter fields. Agents that read that format, such as Codex, Cursor and GitHub Copilot, can use them. Copy the three folders of [`plugins/laravel-modules/skills`](https://github.com/nWidart/laravel-modules/tree/master/plugins/laravel-modules/skills) into the skills folder your agent reads.

## Laravel Boost

Earlier 13.x releases shipped a Laravel Boost guideline and skill under `resources/boost/`. They are removed: install the plugin instead. If `boost.json` lists `nwidart/laravel-modules` under `packages`, remove that entry and run `php artisan boost:update`.

## Site files for language models

This site publishes plain-text versions of the documentation at the site root:

| File | URL |
| --- | --- |
| `llms.txt` | https://nwidart.github.io/laravel-modules/llms.txt |
| `llms-full.txt` | https://nwidart.github.io/laravel-modules/llms-full.txt |
| `llms-small.txt` | https://nwidart.github.io/laravel-modules/llms-small.txt |

Point your assistant at one of these files when it needs full documentation context. `llms-small.txt` is the compact version. The site build generates all three from these pages.

When an assistant disagrees with [Artisan commands](/laravel-modules/reference/commands/) or [Configuration](/laravel-modules/reference/configuration/), trust those reference pages: they are verified against the source code.
