
# WordPress, Elementor & WooCommerce — Home & Lifestyle Store

A portfolio e-commerce application demonstrating WordPress development, Elementor page design, WooCommerce configuration, custom PHP enhancements, and professional website maintenance workflows.

> **Project status:** In development. This repository is a portfolio demonstration for a fictional retailer. Planned features are not represented as implemented or verified until supporting evidence exists.

## Project Overview

Home & Lifestyle Essentials is a fictional single-retailer storefront featuring four related product collections:

- Home Decor
- Workspace Essentials
- Stationery
- Home Organization

The application is designed to demonstrate practical WordPress, Elementor, and WooCommerce skills relevant to freelance website development, customization, troubleshooting, and maintenance.

The project uses a free-first architecture. Mandatory functionality must not depend on Elementor Pro or other paid extensions.

## Technology Stack

| Technology | Responsibility |
|---|---|
| WordPress | Content management, users, and website administration |
| Elementor Free | Responsive editorial page layouts |
| WooCommerce | Products, variations, cart, checkout, and orders |
| PHP | Custom WordPress plugin functionality |
| JavaScript | Targeted frontend interactions |
| CSS | Responsive styling and design customization |
| MySQL / MariaDB | WordPress and WooCommerce data storage |
| AccuWeb Hosting | Planned website hosting |
| Git / GitHub | Version control and development history |

A compatible free WordPress theme, SEO solution, translation solution, and checkout testing method will be selected through documented feasibility checks.

## Planned Features

### Storefront and Design

- Responsive homepage and navigation
- Shop and product category pages
- Individual product and variation pages
- About, Contact, FAQ, and policy pages
- Elementor-based editorial layouts
- Accessible navigation and form interactions

### WooCommerce Functionality

- Synthetic product catalog with at least 16 products
- Simple and variable products
- Product inventory and stock states
- Coupons and shipping configuration
- Cart and checkout workflows
- Guest and account-based shopping scenarios
- Order administration and transactional email verification

Checkout and order testing will use approved, access-restricted environments with synthetic data. No real customer charging or live fulfillment is intended.

### Custom WordPress Development

A dedicated modular plugin, `home-lifestyle-tools`, will provide selected site-specific enhancements using supported WordPress and WooCommerce APIs.

The plugin will be designed around:

- Reversible feature modules
- Scoped PHP, JavaScript, and CSS
- Input validation and output escaping
- WordPress capabilities and authorization
- WooCommerce CRUD and HPOS compatibility
- Compatibility testing and rollback procedures

WordPress core, WooCommerce core, Elementor, and third-party vendor packages will not be modified directly.

### Content, SEO, and Localization

- Three original blog articles
- Product and category metadata
- SEO configuration and verification
- Structured-data and canonical URL checks
- Multilingual feasibility testing
- Representative translated shopping workflows

Translation and checkout capabilities remain subject to compatibility testing.

### Security, Performance, and Maintenance

- Role-based administrative access
- Secure configuration and credential handling
- Responsive and accessibility checks
- Performance measurement and optimization
- Backup and restore verification
- Staged updates and regression testing
- Documented troubleshooting and recovery exercises

## Repository Organization

```text
.github/                GitHub collaboration and workflow configuration
wordpress/              Custom WordPress plugin, theme, and configuration code
content/                Editorial content and content-related resources
design/                 Design system and Elementor-related resources
fixtures/               Synthetic development and testing data
tests/                  Automated and manual verification resources
scripts/                Development and operational scripts
docs/                   Engineering documentation and architecture diagrams
exports/                Approved, sanitized configuration and layout exports
operational-evidence/   Sanitized testing and maintenance evidence
```

The repository does not contain a complete WordPress installation. WordPress core, third-party plugins, database contents, secrets, and customer uploads are managed separately.

## Architecture Principles

1. WordPress owns CMS content, users, and core configuration.
2. WooCommerce owns commerce data and workflows.
3. Elementor Free provides selected presentation layouts.
4. Custom functionality belongs in the independent `home-lifestyle-tools` plugin.
5. Supported WordPress and WooCommerce APIs are preferred over direct database modifications.
6. Paid extensions must not be required for mandatory functionality.
7. Restricted testing environments must isolate synthetic orders, mail, and recovery exercises.

## Development Workflow

Development is organized using Git feature branches.

The permanent integration branch is `main`.

Feature branches follow the convention:

```text
feature/descriptive-feature-name
```

Typical workflow:

1. Create a feature branch from the latest `main`.
2. Implement a focused development milestone.
3. Validate the changes and document results.
4. Review the changes through a GitHub pull request.
5. Merge the reviewed branch into `main`.

Git tracks source files and approved exports, not live WordPress database state.

## Documentation and Verification

The project maintains engineering documentation covering:

- Architecture and technology decisions
- Business requirements
- System requirements
- Requirements traceability
- Verification and acceptance planning
- Verification test cases
- Test execution history

Requirements and specifications are maintained as working development references even when source documents carry draft or not-implemented status labels.

Implementation status, testing results, and deployment readiness are recorded separately. Unexecuted tests are not described as passed.

## Current Development Status

**Active milestone:** Repository foundation.

Current work includes:

- Initial repository directories
- Git ignore and file attribute configuration
- Project documentation and README
- GitHub collaboration templates

WordPress installation, storefront implementation, WooCommerce configuration, and custom plugin functionality are future development milestones.

## Portfolio Purpose

This project is intended to demonstrate transferable freelance development skills, including:

- WordPress website development
- Elementor customization
- WooCommerce storefront setup
- PHP plugin development
- Responsive CSS and JavaScript
- Website troubleshooting
- SEO configuration
- Security and performance maintenance
- Testing, documentation, and controlled deployment

The storefront is fictional and is not presented as a completed client engagement.

## Local development with Laragon

Keep WordPress core and the database outside this repository, under Laragon's `www/home-lifestyle-store` and database directories. Start Apache and MySQL, then open the local site. Install WP-CLI separately under `bin/wp-cli/wp-cli.phar`. The `.env.example` file is illustrative; WordPress uses its local `wp-config.php`.

From the repository root in PowerShell:

```powershell
. .\scripts\local-setup\Initialize-LocalEnvironment.ps1
.\scripts\local-setup\Test-LocalEnvironment.ps1
.\scripts\qa\Test-WordPressEnvironment.ps1
```

The sync script supports first deployment of explicitly named repository-owned packages, with `-WhatIf` for preview. It refuses existing destinations; updates require review. Keep credentials, local CA bundles and machine-specific configuration outside Git. Local HTTPS requires a trusted certificate; do not bypass certificate verification. The current baseline uses HTTP for local development only.

## Hosted deployment baseline

The provisional target is AccuWeb WordPress Startup Plus Plus with per-domain PHP 8.4 and MariaDB 10.11. Actual domain allowance, effective web PHP settings, extensions, backups and deployment access must be verified before release. Use a separate document root, database and database user; do not modify another hosted site or overwrite its database. Configure trusted HTTPS before public release. Keep credentials and database exports outside Git.

From the repository root, run `./scripts/deployment/New-DeploymentPackage.ps1` to archive committed custom plugin and child-theme source. The archive is not a full WordPress backup or an installable plugin ZIP. Review its contents for secrets and completeness before manually deploying packages. Generated archives default to the ignored `.local/deployment` directory. An empty source baseline produces no archive. Database migration, URL replacement and hosted acceptance are separate release steps.
