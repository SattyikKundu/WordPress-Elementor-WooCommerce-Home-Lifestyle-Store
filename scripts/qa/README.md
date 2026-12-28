# Local QA utilities

Run from the repository root in VS Code PowerShell with Laragon running and the local WP-CLI helper initialized. These checks target the local demonstration site, not production.

## Commands

| Utility | Command | Scope |
| --- | --- | --- |
| Environment | `powershell.exe -NoProfile -File scripts/qa/Test-WordPressEnvironment.ps1` | Environment, connectivity and core checksums |
| Storefront | `powershell.exe -NoProfile -File scripts/qa/Test-StorefrontPages.ps1` | Published Elementor pages |
| Navigation | `powershell.exe -NoProfile -File scripts/qa/Test-NavigationAccessibility.ps1` | HTTP and menu inspection |
| Commerce HTTP | `powershell.exe -NoProfile -File scripts/qa/Test-CommerceAccessibility.ps1` | HTTP smoke checks, including empty-cart redirect |
| Catalog | `wp eval-file scripts/qa/Test-Catalog.php branch09` | Fixture properties and Branch 09 inventory snapshot |
| Checkout | `wp eval-file scripts/qa/Test-Checkout.php` | Classic pages, gateway policy and mail guard callback |
| Store regression | `wp eval-file scripts/qa/Test-StoreRegression.php` | Store, shipping, tax, coupon and gateway settings |

Catalog mode `initial` (the default) requires original import stock. Mode `branch09` expects exactly the four one-unit reductions from the verified synthetic order 273. Later order activity requires a new explicit baseline or inventory reconciliation; do not edit the import fixture to conceal stock drift.

Require successful exit codes and inspect assertion output. The PHP commerce utilities require security review and clearance before execution if flagged by endpoint protection. Do not bypass security alerts.

HTTP checks are not WCAG compliance tests. Configuration checks do not replace browser checkout, negative scenarios, actual email transport or release acceptance. Classic checkout is the implemented local choice; formal block-first deviation approval remains outstanding. The mail guard callback check does not send email. The original Branch 08 store settings test is superseded by the store regression utility once the successor passes.

## Branch 10 account and order snapshot

Run `wp eval-file scripts/qa/Test-AccountWorkflows.php` and `wp eval-file scripts/qa/Test-OrderWorkflows.php`. The latter intentionally targets local synthetic orders 273 and 274, not arbitrary installations. It verifies parent orders and refund records separately using WooCommerce CRUD APIs. The full refund restores the Branch 09 inventory snapshot, so catalog mode `branch09` remains applicable. Account username/password generation is disabled for local registration without email delivery. Reevaluate in Branch 11. Capability checks supplement, not replace, authenticated browser authorization tests. Cancellation, email transport, and release acceptance remain pending.
