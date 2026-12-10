# Architecture and boundaries

The Laravel application separates HTTP controllers, Blade views, route middleware, schema migrations and domain/transaction services. It is a single-business workspace, not a multi-tenant SaaS platform.

- `Rules` uses integer cents for monetary calculation and enforces quantity and payment bounds. `Operations` runs invoices and payments in database transactions, locking products in numeric ID order and locking the invoice before recording payments. The design assumes InnoDB and every writer using the same locking protocol.
- Invoice line items snapshot names and prices. Inventory decrement, invoice creation and activity entries are atomic. Partial payments are recorded individually; overpayment is rejected. No payment gateway integration is included.
- Owner and staff can access operational records. Only owners can access expenses, reports, export and activity history. Accounts are provisioned interactively through the Artisan CLI. This is coarse-grained, single-workspace access control.
- Laravel session authentication, CSRF middleware, validation, bound query parameters and escaped Blade output are used. CSV text cells are guarded against common spreadsheet formula prefixes. Configure HTTPS, secure cookies, production secrets, backups and deployment hardening before real use.
- Reporting separates invoiced sales from payments and expenses. Cash receipts minus recorded expenses is not accounting profit; tax, refunds, cancellations, double-entry bookkeeping and reconciliation are outside scope. Invoice balances are current, not historical as-of balances.
- All monetary values are USD. UI sample data is synthetic. Activity entries are operational logs, not tamper-proof audit trails.

## Test scope

`php tests/domain.php` is standalone. `tests/mysql-integration.php` requires a dedicated migrated MySQL database named `business_test` with `APP_ENV=testing` and `DB_CONNECTION=mysql`; the script rolls back its fixture transaction. Never run migrations or seeding on production data. MySQL integration and concurrent-write behavior have not been executed in the authoring environment.
