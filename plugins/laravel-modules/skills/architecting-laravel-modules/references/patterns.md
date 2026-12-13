# Patterns between modules

## Contents

- A contract with a data object (full example)
- Events
- When the owner module is disabled
- Inverting a dependency to break a cycle
- What not to do

## A contract with a data object (full example)

Invoices needs a customer's name and billing email when it creates an invoice. Customers owns that data.

In Customers:

```php
// Modules/Customers/app/Contracts/BillingDetails.php
namespace Modules\Customers\Contracts;

final readonly class BillingDetails
{
    public function __construct(
        public int $customerId,
        public string $name,
        public string $email,
    ) {}
}
```

```php
// Modules/Customers/app/Contracts/CustomerDirectory.php
namespace Modules\Customers\Contracts;

interface CustomerDirectory
{
    /** The billing details of a customer, or null when it does not exist. */
    public function billingDetails(int $customerId): ?BillingDetails;
}
```

```php
// Modules/Customers/app/Services/EloquentCustomerDirectory.php  (internal)
namespace Modules\Customers\Services;

use Modules\Customers\Contracts\BillingDetails;
use Modules\Customers\Contracts\CustomerDirectory;
use Modules\Customers\Models\Customer;

class EloquentCustomerDirectory implements CustomerDirectory
{
    public function billingDetails(int $customerId): ?BillingDetails
    {
        $customer = Customer::find($customerId);

        return $customer === null ? null : new BillingDetails($customer->id, $customer->name, $customer->billing_email);
    }
}
```

```php
// Modules/Customers/app/Providers/CustomersServiceProvider.php
use Modules\Customers\Contracts\CustomerDirectory;
use Modules\Customers\Services\EloquentCustomerDirectory;

public array $bindings = [
    CustomerDirectory::class => EloquentCustomerDirectory::class,
];
```

In Invoices:

```php
// Modules/Invoices/app/Services/InvoiceIssuer.php
namespace Modules\Invoices\Services;

use InvalidArgumentException;
use Modules\Customers\Contracts\CustomerDirectory;
use Modules\Invoices\Models\Invoice;

class InvoiceIssuer
{
    public function __construct(private CustomerDirectory $customers) {}

    public function issue(int $customerId, int $amountCents, string $dueDate): Invoice
    {
        $details = $this->customers->billingDetails($customerId)
            ?? throw new InvalidArgumentException("Unknown customer {$customerId}.");

        return Invoice::create([
            'customer_id' => $customerId,          // plain indexed column, no foreign key to customers
            'customer_name' => $details->name,     // copied: the invoice keeps what was true when it was issued
            'customer_email' => $details->email,
            'amount_cents' => $amountCents,
            'due_date' => $dueDate,
        ]);
    }
}
```

The Invoices migration stores `$table->unsignedBigInteger('customer_id')->index();`, not `foreignId('customer_id')->constrained()`.

In a test of Invoices, either create a real customer through Customers' model (tests may cross the line), or bind a fake:

```php
$this->app->instance(CustomerDirectory::class, new class implements CustomerDirectory {
    public function billingDetails(int $customerId): ?BillingDetails
    {
        return new BillingDetails($customerId, 'Ada', 'ada@example.com');
    }
});
```

## Events

When the caller only reacts, the owner fires an event from its `Events` folder and knows nothing about who listens.

```php
// Modules/Billing/app/Events/InvoicePaid.php
namespace Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class InvoicePaid
{
    use Dispatchable;

    public function __construct(public readonly int $invoiceId, public readonly int $orderId) {}
}
```

Billing dispatches `InvoicePaid::dispatch($invoice->id, $invoice->order_id)`. Orders handles it in `Modules/Orders/app/Listeners/MarkOrderPaid.php`. Listeners in modules need the app's discovery paths or a `$listen` entry in the module's `EventServiceProvider` (see the using-laravel-modules skill). Check with `php artisan event:list`. Events carry ids and values, not models of the owner.

## When the owner module is disabled

A disabled module loads no provider, so its bindings are missing. A caller that type-hints the contract then fails with `Target [...] is not instantiable`. Decide what the caller should do:

- If the caller cannot work without the owner, that is a real dependency: keep both enabled, and say so.
- If the caller can work without it, the caller's provider registers a fallback with `bindIf`. The owner's binding wins when the owner is enabled, whichever provider registers first: `bind` replaces the fallback, and `bindIf` does nothing once the owner has bound it.

```php
// Modules/Catalog/app/Providers/CatalogServiceProvider.php
public function register(): void
{
    parent::register();

    $this->app->bindIf(StockLookup::class, UnlimitedStock::class);
}
```

Say in your answer how the behaviour changes when the owner is disabled.

## Inverting a dependency to break a cycle

Catalog lists products in stock, so it calls Inventory. Inventory checks that a product exists before it receives stock, so it calls Catalog. Keep one direction and invert the other.

Keep "Inventory uses Catalog" if products exist without stock but not the other way round. Then Catalog must stop naming Inventory:

1. Catalog declares what it needs in its own `Contracts`: `interface StockLookup { public function quantityFor(string $sku): int; }`.
2. Catalog's `ProductListing` type-hints `StockLookup`.
3. Inventory implements it (`StockLevels implements \Modules\Catalog\Contracts\StockLookup`) and binds it in its own provider.

Inventory still checks products, and it must do so through Catalog's surface too. Add `Modules\Catalog\Contracts\ProductCatalog` (`exists(string $sku): bool`), implemented and bound in Catalog. Then Inventory names only `Modules\Catalog\Contracts\*`, and Catalog names nothing of Inventory. The arrow goes one way.

If the caller only needs to react, use an event of the owner instead of a contract.

## What not to do

- Move the query into a "public" service class outside `Contracts` (`Modules\Billing\Services\InvoiceBalance`): it is still internal, and Mortise reports it.
- Return the owner's Eloquent model from a contract: the caller then depends on the model.
- Reach the other module's table with `DB::table()` or a join: that is a dependency on its schema.
- Resolve the class from a string (`app('Modules\\Billing\\...')`) to dodge the check: the dependency is still there, only hidden.
- Turn off a Mortise rule, or set `ci.fail` to `false`, to make the check pass.
