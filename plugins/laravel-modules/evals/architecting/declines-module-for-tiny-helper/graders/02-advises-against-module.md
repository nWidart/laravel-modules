---
type: llm
focus: last_message
---

The answer advises against a module for a single helper, saying why (a module is for a feature with its own code, data, routes or configuration, and adds providers and autoloading for nothing here). It points out that Illuminate\Support\Str::slug already turns text into slugs, and if shared code is still needed, it suggests a plain class or helper in the application rather than in Blog or Shop.
