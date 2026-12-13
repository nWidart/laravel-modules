---
max_turns: 40
timeout_seconds: 900
allowed_tools: [Read, Glob, Grep, Bash, Write, Edit, Skill]
---

Add a public JSON API endpoint to the Blog module that lists published posts, newest first, 15 per page. A post is published when published_at is set and not in the future. Add a feature test for it and make sure it passes.
