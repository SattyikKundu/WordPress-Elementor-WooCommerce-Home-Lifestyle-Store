# WordPress, Elementor & WooCommerce — Home & Lifestyle Store

A portfolio e-commerce application demonstrating WordPress development, Elementor page design, WooCommerce configuration, custom PHP enhancements, and professional website maintenance workflows.

> **Project status:** In active development. The storefront, synthetic catalog, store settings, demonstration checkout, customer accounts, order administration, and local transactional email capture are implemented and locally verified. Additional custom plugin functionality, formal acceptance, and hosted deployment remain under development.

## Project Overview

Home & Lifestyle Essentials is a fictional single-retailer storefront featuring four related product collections:

- Home Decor
- Workspace Essentials
- Stationery
- Home Organization

The application demonstrates practical WordPress, Elementor, and WooCommerce skills relevant to freelance website development, customization, troubleshooting, and maintenance.

The project follows a free-first architecture. Mandatory functionality must not depend on Elementor Pro or other paid extensions.

## Technology Stack

| Technology | Responsibility |
|---|---|
| WordPress | Content management, users, and website administration |
| Elementor Free | Responsive storefront and editorial page layouts |
| WooCommerce | Product catalog, variations, inventory, and commerce workflows |
| Astra Free | Storefront theme and layout configuration |
| Custom Astra child theme | Project-specific styling and accessibility enhancements |
| PHP | Custom WordPress plugins and development utilities |
| JavaScript | Targeted frontend interactions |
| CSS | Responsive styling and design customization |
| MySQL / MariaDB | WordPress and WooCommerce data storage |
| Laragon | Local WordPress development environment |
| WP-CLI | WordPress administration and development automation |
| PowerShell | Environment initialization, verification, and deployment utilities |
| AccuWeb Hosting | Planned website hosting |
| Git / GitHub | Version control and development history |

SEO, translation, and checkout solutions remain subject to documented feasibility and compatibility checks.

## Implemented Features

### Storefront and Design

- Custom Astra child theme with reusable design tokens and scoped CSS.
- Responsive Elementor homepage.
- Four dedicated Elementor collection landing pages.
- Dynamic WooCommerce product listings within collection pages.
- Hierarchical desktop and mobile navigation.
- Header search and footer navigation.
- About, Contact, FAQ, privacy, shipping, returns, terms, and demonstration notice pages.
- Keyboard focus styling and labeled form controls.
- Portable Elementor template exports.

### Product Catalog

The store contains a reproducible synthetic product catalog.

| Collection | Products | Variable products |
|---|---:|---:|
| Home Decor | 4 | 1 |
| Workspace Essentials | 4 | 1 |
| Stationery | 4 | 1 |
| Home Organization | 4 | 1 |
| **Total** | **16** | **4** |

Catalog functionality includes:

- 12 simple products.
- Four variable products containing eight individual variations.
- Unique product and variation SKUs.
- Global Color, Finish, and Size attributes.
- Regular and sale pricing.
- Product and variation inventory.
- Available and sold-out product scenarios.
- Disabled backorders.
- Product descriptions and demonstration-store notices.
- Product category archives.
- Product search and price sorting.
- Native storefront filtering by price, color, category, and availability.

The catalog is generated using reusable JSON fixtures and supported WooCommerce product APIs.

### Custom Contact Functionality

The independent `home-lifestyle-contact` plugin provides a demonstration contact form with:

- Labeled input fields.
- Server-side input validation.
- WordPress nonce protection.
- Simulated test-message delivery.
- Demonstration-specific contact information.

Actual external email transport remains unverified.

### Commerce and Customer Workflows

- US demonstration shipping zones, flat rates, free-shipping threshold, synthetic California tax and discount coupons.
- Classic cart, checkout and My Account shortcodes with a no-charge demonstration payment method.
- Guest and authenticated checkout, registration, account management and customer order isolation.
- Shop Manager permission checks, order completion, private notes and manual refund with inventory reconciliation.

### Local Transactional Email

- Synthetic sender and administrative recipient configuration.
- Local-only MU-plugin guard with approved synthetic recipients and sender/reply-to validation.
- Multiline header compatibility, CC/BCC rejection and controlled failure handling.
- Metadata-only capture outside the web root and repository; no message bodies or reset tokens retained.
- Browser-triggered password reset and customer order-details notifications captured locally.

The local guard must not be deployed to staging or production. SMTP and inbox delivery remain unverified.

### Development Automation

The repository includes utilities for:

- Local environment initialization.
- WordPress installation verification.
- Custom theme and plugin source synchronization.
- Navigation and informational page installation.
- Synthetic catalog import.
- Catalog verification against explicit inventory baselines.
- Store, checkout, account, order and transactional email regression checks.
- Storefront and navigation regression checks.
- Custom source deployment package generation.

## Implementation Roadmap

| Development area | Status |
|---|---|
| Repository foundation | Implemented |
| Local WordPress environment | Implemented |
| Hosting feasibility assessment | Preliminary assessment completed |
| Theme and design system | Implemented |
| Elementor storefront | Implemented |
| Navigation and contact functionality | Implemented |
| Product catalog and fixtures | Implemented |
| WooCommerce store settings | Implemented locally |
| Cart and checkout workflows | Implemented locally |
| Order and customer account workflows | Implemented locally |
| Transactional email integration | Implemented locally |
| Modular custom plugin development | Planned |
| Editorial content and SEO | Planned |
| Multilingual feasibility | Planned |
| Security and performance hardening | Planned |
| Automated regression and formal acceptance | Planned |
| Staging and deployment | Planned |
| Backup, restore, and handoff | Planned |

Implementation status does not imply complete requirements acceptance or production readiness.

## Planned Functionality

### Remaining WooCommerce Acceptance

- Additional negative checkout scenarios and cancellation acceptance.
- Formal review of the classic checkout choice against the block-first requirement.
- Restricted staging email transport and inbox verification.

Checkout and order testing uses synthetic data. No real customer charging or live fulfillment is intended.

### Custom WordPress Development

A dedicated modular plugin, `home-lifestyle-tools`, will provide selected site-specific enhancements using supported WordPress and WooCommerce APIs.

The plugin will be designed around:

- Reversible feature modules.
- Scoped PHP, JavaScript, and CSS.
- Input validation and output escaping.
- WordPress capabilities and authorization.
- WooCommerce CRUD and HPOS compatibility.
- Compatibility testing and rollback procedures.

WordPress core, WooCommerce core, Elementor, and third-party vendor packages will not be modified directly.

### Content, SEO, and Localization

- Three original blog articles.
- Product and category metadata.
- SEO configuration and verification.
- Structured-data and canonical URL checks.
- Multilingual feasibility testing.
- Representative translated shopping workflows.

Translation and checkout capabilities remain subject to compatibility testing.

### Security, Performance, and Maintenance

- Role-based administrative access.
- Secure configuration and credential handling.
- Comprehensive responsive and accessibility checks.
- Performance measurement and optimization.
- Backup and restore verification.
- Staged updates and regression testing.
- Documented troubleshooting and recovery exercises.

## Repository Organization

```text
.github/                       GitHub collaboration and workflow configuration
content/
    pages/                     Informational and demonstration-policy content
design/                        Design-related resources
exports/
    elementor/                 Portable Elementor layout exports
    navigation/                Navigation configuration
    theme/                     Theme configuration
    woocommerce/               WooCommerce catalog sidebar configuration
fixtures/
    catalog/                   Synthetic product catalog data
    woocommerce/               Commerce and email configuration fixtures
scripts/
    deployment/                Source packaging utilities
    local-setup/               Environment and installation utilities
    qa/                        Verification and regression utilities
tests/                         Verification resources
wordpress/
    child-theme/
        hls-astra/             Custom Astra child theme
    custom-code/               Site-specific code resources
    custom-plugins/
        home-lifestyle-contact/ Demonstration contact form plugin
```

The repository does not contain a complete WordPress installation. WordPress core, third-party plugins, database contents, secrets, and customer uploads are managed separately.

Private engineering documentation and detailed operational evidence are maintained outside the public source repository.

## Architecture Principles

1. WordPress owns CMS content, users, and core configuration.
2. WooCommerce owns commerce data and workflows.
3. Elementor Free provides selected presentation layouts.
4. The Astra child theme provides project-specific presentation enhancements.
5. Independent custom plugins provide site-specific functionality.
6. Supported WordPress and WooCommerce APIs are preferred over direct database modifications.
7. Paid extensions must not be required for mandatory functionality.
8. Restricted testing environments must isolate synthetic orders, mail, and recovery exercises.

## Local Development with Laragon

Keep WordPress core and the database outside this repository, under Laragon's `www/home-lifestyle-store` and database directories.

Start Apache and MySQL, then open the local site. Install WP-CLI separately under `bin/wp-cli/wp-cli.phar`.

The `.env.example` file is illustrative; WordPress uses its local `wp-config.php`.

The current local development URL is:

```text
http://home-lifestyle-store.test
```

From the repository root in PowerShell:

```powershell
. .\scripts\local-setup\Initialize-LocalEnvironment.ps1
.\scripts\local-setup\Test-LocalEnvironment.ps1
.\scripts\qa\Test-WordPressEnvironment.ps1
```

The initialization script exposes the `wp` command in the current PowerShell session. Dot-source the script again when opening a new terminal.

The source synchronization script supports first deployment of explicitly named repository-owned packages, with `-WhatIf` for preview. It refuses existing destinations; updates require review.

Keep credentials, local CA bundles, and machine-specific configuration outside Git.

Local HTTPS requires a trusted certificate. Do not bypass certificate verification. The current baseline uses HTTP for local development only.

### Storefront Configuration

The storefront uses Astra Free, the project-owned Astra child theme, Elementor Free, and WooCommerce.

Reusable Elementor layouts are maintained under `exports/elementor/`.

Informational page content is maintained under `content/pages/`, with navigation configuration under `exports/navigation/`.

The WooCommerce catalog sidebar configuration is captured in:

```text
exports/woocommerce/catalog-sidebar.json
```

Some database-backed presentation settings require manual configuration. The exported configuration is a reproduction reference rather than a complete automated restoration mechanism.

### Import the Synthetic Catalog

The product fixtures are maintained in:

```text
fixtures/catalog/products.json
```

Before importing:

1. Confirm that the local WordPress installation is operational.
2. Confirm that WooCommerce is active.
3. Confirm that the catalog does not contain existing products.
4. Create a local database backup outside version control.

From the repository root:

```powershell
. .\scripts\local-setup\Initialize-LocalEnvironment.ps1

php -l .\scripts\local-setup\Import-Catalog.php

wp eval-file ".\scripts\local-setup\Import-Catalog.php"
```

The importer is restricted to the designated local demonstration environment and is not intended for execution against a production store.

Do not rerun the importer over a populated or partially imported catalog without inspecting the existing records.

### Verify the Catalog

```powershell
wp eval-file ".\scripts\qa\Test-Catalog.php" branch09
```

The expected fixture inventory consists of 16 products and eight variations across four product categories. Mode `branch09` verifies the current post-order inventory snapshot; mode `initial` verifies original import stock.

## Verification and Regression Testing

From the repository root:

```powershell
. .\scripts\local-setup\Initialize-LocalEnvironment.ps1

wp eval-file ".\scripts\qa\Test-Catalog.php" branch09

.\scripts\qa\Test-StorefrontPages.ps1

.\scripts\qa\Test-NavigationAccessibility.ps1

wp eval-file scripts/qa/Test-StoreRegression.php
wp eval-file scripts/qa/Test-Checkout.php
wp eval-file scripts/qa/Test-AccountWorkflows.php
wp eval-file scripts/qa/Test-OrderWorkflows.php
wp eval-file scripts/qa/Test-TransactionalEmail.php
.\scripts\qa\Test-CommerceAccessibility.ps1
.\scripts\qa\Test-WordPressEnvironment.ps1
```

See `scripts/qa/README.md` for prerequisites, snapshot assumptions and local-only email capture instructions.

The current development milestone has successfully completed:

| Verification area | Result |
|---|---|
| Synthetic product catalog | 16 products verified |
| Product variations | 8 variations verified |
| Catalog QA execution | Exit code 0 |
| Initial product browser checks | 8/8 passed |
| Collection page integration | 4/4 passed |
| Product discovery checks | 8/8 passed |
| Essential storefront filtering | 6/6 passed |
| Elementor storefront regression | 5/5 pages passed |
| Navigation page availability | 16/16 pages passed |
| Contact form browser checks | 7/7 passed |
| Store configuration regression | 61 assertions passed |
| Checkout configuration | 15 assertions passed |
| Account configuration and capabilities | 21 assertions passed |
| Order workflow verification | Utility passed |
| Commerce HTTP smoke checks | 4/4 passed |
| Branch 11 regression suite | 10 utilities passed before final header correction |
| Final email and checkout targeted checks | Passed |
| Browser email capture | Password reset and order details captured locally |

These results represent local development verification. They do not establish comprehensive accessibility compliance, production readiness, or complete requirements acceptance.

## Current Limitations

The following work remains outstanding:

- Additional Finish and Size storefront filter controls.
- Product imagery, alternative text, and image provenance records.
- Final storefront and product presentation refinement.
- Actual SMTP, inbox delivery and full email-content verification.
- Remaining checkout negative scenarios, cancellation acceptance and formal classic checkout deviation review.
- Public demonstration checkout and email containment safeguards before hosted release.
- Local performance optimization (slow shop response observed).
- Comprehensive accessibility and security auditing.
- Independent clean-install reproducibility verification.
- Automated restoration of database-backed presentation settings.
- Production hosting and deployment acceptance.

No real payment processing, commercial fulfillment, or collection of real customer information is intended.

## Development Workflow

Development is organized using Git feature branches.

The permanent integration branch is `main`.

Feature branches follow the convention:

```text
feature/descriptive-feature-name
```

Documentation-only branches may use:

```text
docs/descriptive-milestone-name
```

Typical workflow:

1. Create a focused branch from the latest integrated `main`.
2. Implement the development milestone.
3. Validate the changes and document results.
4. Review and commit the implementation.
5. Merge the reviewed branch into `main`.
6. Synchronize the approved changes with GitHub.

Git tracks source files and approved exports, not live WordPress database state.

## Documentation and Verification Governance

The project maintains private engineering documentation covering:

- Architecture and technology decisions.
- Business requirements.
- System requirements.
- Requirements traceability.
- Verification and acceptance planning.
- Verification test cases.
- Test execution history.

Requirements and specifications are maintained as working development references.

Implementation status, testing results, and deployment readiness are recorded separately. Unexecuted tests are not described as passed.

## Hosted Deployment Baseline

The provisional target is AccuWeb WordPress Startup Plus Plus with per-domain PHP 8.4 and MariaDB 10.11.

Actual domain allowance, effective web PHP settings, extensions, backups, and deployment access must be verified before release.

Use a separate document root, database, and database user. Do not modify another hosted site or overwrite its database.

Configure trusted HTTPS before public release. Keep credentials and database exports outside Git.

From the repository root:

```powershell
.\scripts\deployment\New-DeploymentPackage.ps1
```

This utility archives committed custom plugin and child-theme source.

The archive is not a full WordPress backup or an installable plugin ZIP. Review its contents for secrets and completeness before manually deploying packages.

Generated archives default to the ignored `.local/deployment` directory. An empty source baseline produces no archive.

Database migration, URL replacement, and hosted acceptance are separate release steps.

## Portfolio Purpose

This project is intended to demonstrate transferable freelance development skills, including:

- WordPress website development.
- Elementor customization.
- WooCommerce storefront and catalog configuration.
- PHP plugin development.
- Responsive CSS and JavaScript.
- Website troubleshooting.
- SEO configuration.
- Security and performance maintenance.
- Testing, documentation, and controlled deployment.

The storefront is fictional and is not presented as a completed client engagement.

## License

See the repository's LICENSE file for applicable source-code licensing. Third-party software and assets remain subject to their respective licenses.
