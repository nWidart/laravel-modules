---
max_turns: 25
timeout_seconds: 600
allowed_tools: [Read, Glob, Grep, Bash, Write, Edit, Skill]
---

Since upgrading laravel-modules to 13, every artisan command dies with an InvalidJsonException about modules_statuses.json. Blog and Shop were both enabled before the upgrade. Fix it.
