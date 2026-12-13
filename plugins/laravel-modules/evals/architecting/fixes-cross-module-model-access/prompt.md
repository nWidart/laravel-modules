---
max_turns: 50
timeout_seconds: 1200
allowed_tools: [Read, Glob, Grep, Bash, Write, Edit, Skill]
---

The Orders module reaches straight into Billing's Invoice model to work out an order's outstanding balance. Fix the boundary between the two modules without changing behaviour. The existing OrderBalance test has to keep passing.
