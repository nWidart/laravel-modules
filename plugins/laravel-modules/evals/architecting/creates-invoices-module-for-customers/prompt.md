---
max_turns: 50
timeout_seconds: 1200
allowed_tools: [Read, Glob, Grep, Bash, Write, Edit, Skill]
---

Create an Invoices module. An invoice belongs to a customer from the Customers module and stores an amount in cents and a due date. Add a service in Invoices that creates an invoice for a customer and copies the customer's name and billing email onto the invoice when it's created. Cover the service with a test.
