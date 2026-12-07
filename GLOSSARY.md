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

## AI & Smart Catalog

**AI Shopping Assistant (المساعد الذكي)**:
The customer-facing Arabic conversational assistant powered by configurable LLM providers (with local Arabic heuristic fallback), intent classification, catalog product search, dialect adaptation (MSA, Egyptian, Gulf), and prompt-injection/PII security shielding.
_Avoid_: Chatbot widget, generic bot

**Magic Product Input (الإدخال السحري للمنتج)**:
The Seller and Admin catalog extraction tool that parses unstructured Arabic or English supplier text into structured product fields (`name`, `short_description`, `description`, `price`, `special_price`, `stock`, `sku`, dimensions, warranty, SEO tags) with a Smart Audit review.
_Avoid_: Auto-fill scraper

**Smart Audit (التدقيق الذكي)**:
The validation summary returned with Magic Product Input showing automatically populated fields (`filled_fields`), fields requiring manual entry or review (`missing_fields`), and overall completion percentage (`completion_percent`).
_Avoid_: Field log

