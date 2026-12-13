---
max_turns: 50
timeout_seconds: 1200
allowed_tools: [Read, Glob, Grep, Bash, Write, Edit, Skill]
---

I want CI to catch modules reaching into each other's internals from now on. We already have a couple of violations we can't fix this sprint, so don't turn the build red today, but anything new should be held to the rules.
