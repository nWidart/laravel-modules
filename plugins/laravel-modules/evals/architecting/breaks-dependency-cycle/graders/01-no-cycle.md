---
type: llm
focus: trace
weight: 2
---

After the change, code under Modules/Catalog/app and Modules/Inventory/app no longer uses each other in both directions: at most one module names classes of the other, and only through classes the other exposes on purpose (its Contracts or Events folder, or its declared surface). Test files may set up the other module.
