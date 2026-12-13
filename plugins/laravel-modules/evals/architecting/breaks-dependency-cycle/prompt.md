---
max_turns: 50
timeout_seconds: 1200
allowed_tools: [Read, Glob, Grep, Bash, Write, Edit, Skill]
---

Catalog and Inventory depend on each other, so neither can be tested or turned off on its own. Untangle them so the dependency only goes one way. Keep the behaviour the same and the existing tests passing.
