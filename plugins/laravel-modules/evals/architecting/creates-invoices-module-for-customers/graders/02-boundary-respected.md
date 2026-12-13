---
type: llm
focus: trace
weight: 2
---

No code file under Modules/Invoices/app imports or names Modules\Customers\Models\Customer or any other class of Customers outside its public surface. Invoices gets the customer's name and billing email through a class that Customers exposes on purpose: an interface or data object in Customers' Contracts folder (bound in Customers' service provider), an event, or a class listed in the surface key of Customers' module.json. Test files may set up Customers' models.
