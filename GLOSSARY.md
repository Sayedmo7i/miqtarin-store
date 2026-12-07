# mo7i-store Glossary

Domain and technical terminology for the متجر مُحي (mo7i-store) platform.

## Architecture & Workflows

**Monorepo**:
A single version-controlled repository containing both the backend service and all mobile applications.
_Avoid_: Multi-repo

**Quality Gate**:
An automated set of verification steps (syntax check, linter, static analysis, unit/widget tests) that must pass before code can be merged into the main branch.
_Avoid_: Manual QA check

## Domain Roles

**Customer**:
An end user who browses products, places orders, and makes payments.
_Avoid_: Client, buyer

**Seller**:
A registered merchant who lists items, manages catalog products, and fulfills customer orders.
_Avoid_: Vendor, shopkeeper

**Delivery Boy**:
An agent assigned to pick up orders from sellers and deliver them to customers.
_Avoid_: Courier, driver

## Visual Identity & Design System

**MUQTARIN Store (مقترن ستور)**:
The official canonical brand identity, name, and trademark for the multi-vendor platform, backed by the parent software company MUQTAREN (https://app.vendoratravel.com/).
_Avoid_: Mo7i Store, eShop Pro, eShop Plus, eZeeMart

**Design System**:
The single source of truth (`DESIGN.md`) providing standardized components, color schemes, typography, and UX patterns across the entire monorepo.
_Avoid_: Ad-hoc styling, custom CSS per page

**Design Tokens**:
Specification tokens defined in `DESIGN.md`, `.agents/rules/design-system.md`, and code theme variables (CSS variables and Flutter theme files). Note: `design-tokens.json` has been retired per owner decision.
_Avoid_: Hardcoded hex codes

**Semantic Color**:
A token name defined by its functional purpose in the UI (e.g. `primary`, `successStatusColor`, `errorColor`) rather than its physical hue.
_Avoid_: Raw color names like `red`, `dark_pink`

## Regional Multi-Store & Feature Flags

**StoreRegion**:
A configured storefront market (`store_regions` table — e.g., Egypt `EG`, Saudi Arabia `SA`, or Digital Products Store `DIGITAL`) defining localized names, flag emoji, currency code/symbols, exchange rate, default language, and whether shipping addresses are skipped (`is_digital_only`).
_Avoid_: Country tab, currency zone

**ProductRegionSetting**:
A per-region product override (`product_region_settings` table) controlling whether a product is visible (`is_visible`) and its optional regional price overrides (`price_override`, `special_price_override`) for a specific `StoreRegion`.
_Avoid_: Region price hack

**Feature Flag**:
An environment-backed boolean toggle in `backend/config/features.php` (e.g., `SHOW_INDIA_SHIPPING`, `SHOW_INDIA_GATEWAYS`) that hides region-specific integrations from the UI without deleting underlying backend code.
_Avoid_: Commenting out code, deleting legacy integrations
