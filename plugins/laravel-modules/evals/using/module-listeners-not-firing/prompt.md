---
max_turns: 30
timeout_seconds: 600
allowed_tools: [Read, Glob, Grep, Bash, Write, Edit, Skill]
---

The SendOrderConfirmation listener in our Orders module never runs when OrderPlaced is dispatched, but our listeners in app/Listeners work fine. Fix it so listeners in modules get picked up, including ones we add to other modules later.
