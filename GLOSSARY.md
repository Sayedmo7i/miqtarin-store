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

## Payments & Checkout

**BNPL (Buy Now Pay Later)**:
Interest-free 4-installment payment gateways (**Tabby** and **Tamara**) supporting server-side checkout session initiation, in-app WebView/redirect completion, fail-closed HMAC/JWT webhook verification, and gateway refunds.
_Avoid_: Deferred COD, post-paid invoice

**Manual Payment Method**:
An admin-configured offline/transfer payment channel (`PaymentMethod` model, e.g., InstaPay, Vodafone Cash, Orange Cash, Bank Transfer, QR wallets) with bilingual labels, transfer instructions, QR code image, and configurable reference number or receipt proof requirements.
_Avoid_: Unstructured bank transfer note

**Product Payment Policy**:
Per-product payment restrictions (`allowed_payment_methods`, `online_only`, and `cod_allowed`) enforced across storefront, API, and checkout to restrict or permit COD, BNPL, card, wallet, or manual transfer channels per item.
_Avoid_: Global-only gateway toggle

**Deposit Policy (عربون)**:
A per-product partial prepayment rule (`requires_deposit`, `deposit_type` [`fixed`/`percentage`], `deposit_amount`) requiring customers choosing COD to prepay the deposit online (leaving `remaining_cod_amount` to be collected on delivery).
_Avoid_: Partial refund, Split card charge

**Smart Cart Splitting**:
Automatic partitioning of a cart by `CartSplitterService` into compatible shipment groups when products have incompatible payment policies (disjoint `allowed_payment_methods` or mixed online+deposit vs normal rules), creating linked orders under one `split_group_id` inside an atomic database transaction with per-shipment payment selectors.
_Avoid_: Multi-cart checkout

**Payment Webhook Event**:
An idempotency and audit record (`PaymentWebhookEvent`) keyed by `(gateway, event_id)` ensuring duplicate gateway callbacks never double-mark orders paid or re-credit transactions.
_Avoid_: Unlogged callback

## Shipping & Fulfillment (Egypt)

**Bosta Shipment**:
An Egyptian last-mile courier delivery record (`BostaShipment`) linked to an order via a unique `tracking_number` and `bosta_shipment_id`, tracking lifecycle transitions (`pending`, `picked_up`, `in_transit`, `delivered`, `returned`, `cancelled`) and webhook events.
_Avoid_: Generic courier log

**Waybill**:
A printable PDF shipping label (`waybill_url`) generated by Bosta containing the shipment barcode, recipient address, and Cash on Delivery amount.
_Avoid_: Shipping slip

**COD Collection**:
Cash on Delivery reconciliation for Bosta shipments (`cod_amount`, `cod_collected_at`), automatically or manually recording a `bosta_cod` `Transaction` once courier cash collection is confirmed.
_Avoid_: Cash settlement

**Flextock Fulfillment**:
Third-party Egyptian warehouse fulfillment (`FlextockOrder`) that manages pick, pack, inventory sync (`fulfilled_by_flextock`, `flextock_warehouse_stock`), low-stock depletion alerts, and automatic Bosta waybill generation upon warehouse dispatch.
_Avoid_: External dropship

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
