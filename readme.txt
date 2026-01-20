=== Custom Deal Manager ===
Contributors: Copyright (C) 2023 IceTepS - Apps4All
Tags: woocommerce, deals, discounts, promotions, ecommerce, headless
Requires at least: 5.6
Tested up to: 6.2
Requires PHP: 7.4
Stable tag: 1.6.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Advanced deal management system for WooCommerce with headless support.

== Description ==

Custom Deal Manager (CDM) extends WooCommerce with powerful deal management capabilities. Create, manage, and apply special offers to your products with an intuitive interface.

### Key Features

* **Multiple Deal Types**: Support for various deal structures:
  * Buy X Get Y (BXGY)
  * Bundle Discounts
  * Percentage Discounts

* **Deep WooCommerce Integration**: 
  * Bulk editing for products
  * Custom admin columns
  * Integrated validation
  * Quick edit support
  * Sortable deal columns

* **Enhanced Admin Experience**:
  * Edit deal parameters directly from quick edit
  * Bulk apply deals from the main WooCommerce Products page
  * Sort products by associated deals

* **Headless WordPress Support**:
  * Bidirectional deal-product sync
  * Enhanced REST API endpoints for frontend cart
  * Deal validation for frontend calculations
  * Order metadata tracking for deals

* **REST API Support**: 
  * Deal data seamlessly included in WooCommerce REST API responses
  * Dedicated endpoints for headless/decoupled WordPress setups
  * Active deals endpoint with comprehensive product details
  * Deal validation endpoint for frontend cart integration

* **Advanced Custom Fields (ACF) Integration**:
  * Pre-configured field groups
  * Date validation
  * Conditional field visibility

### Requirements

* WordPress 5.6+
* WooCommerce 6.0+
* Advanced Custom Fields Pro (recommended)

== Installation ==

1. Upload the `custom-deal-manager` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Deals > Add New to create your first deal
4. Apply deals to products either individually or via bulk edit

== Usage ==

### Creating a Deal

1. Go to Deals > Add New
2. Enter a title for your deal
3. Select the deal type (BXGY, Bundle, or Percentage)
4. Configure the deal settings (quantities, discount amount, etc.)
5. Select applicable products
6. Optionally set start/end dates
7. Publish your deal

### Applying Deals to Products

**Individual Products:**
1. Edit a product
2. In the "Deal Settings" meta box, select the deal(s) to apply
3. Update the product

**Bulk Editing (WooCommerce Products Page):**
1. From the Products list, select multiple products
2. Choose "Edit" from the Bulk Actions dropdown
3. In the bulk editor, select deal(s) to apply
4. Choose whether to replace or add to existing deals
5. Click "Update"

**Quick Editing Deals:**
1. Hover over a deal in the Deals list
2. Click "Quick Edit"
3. Edit deal parameters (type, discount value, quantities)
4. Click "Update"

### Using with Headless WordPress

For headless WordPress implementations, CDM offers specialized functionality:

**1. Bidirectional Sync:**
When you add a product to a deal, the product will automatically have that deal linked to it. Similarly, when you add a deal to a product, the deal will automatically include that product.

**2. REST API Endpoints for Headless Frontends:**

**Get All Active Deals:**
```
GET /wp-json/cdm/v1/active-deals
```
Returns all currently active deals with detailed product information needed for frontend cart calculations.

**Validate Applied Deals:**
```
POST /wp-json/cdm/v1/validate-deals
```
Validates deals applied in your headless frontend before creating an order.

**3. Order Creation with Deal Data:**
When creating orders via the WooCommerce REST API, you can include deal metadata:
```json
{
  "meta_data": [
    {
      "key": "_cdm_applied_deals",
      "value": [
        {
          "id": 123,
          "discount": 20,
          "discount_amount": 5.99,
          "applications": 2
        }
      ]
    }
  ]
}
```

The `applications` parameter indicates how many times this deal was applied (default is 1 if not specified). You can limit how many times a deal can be applied by setting the `max_applications` field when creating the deal (0 = unlimited).

**4. Deal Validation:**
The plugin automatically validates that deals are correctly applied to orders when they are created.

### Querying Deals via REST API

Deal data is automatically included in WooCommerce product responses:

```json
{
  "id": 123,
  "name": "Sample Product",
  "price": "19.99",
  "cdm_deals": [
    {
      "id": 456,
      "title": "Summer Sale",
      "deal_type": "percentage",
      "discount_value": 20
    }
  ]
}
```

== Frequently Asked Questions ==

= Does this plugin work with headless WordPress? =

Yes! CDM is designed to work seamlessly with headless WordPress setups. All deal data is accessible via the WooCommerce REST API, and version 1.5.0 adds dedicated endpoints for frontend cart integration, bidirectional sync between deals and products, and order metadata for tracking applied deals.

= Is Advanced Custom Fields Pro required? =

While the plugin will work with the free version of ACF, some advanced features like conditional logic work best with ACF Pro.

= Can multiple deals be applied to the same product? =

Yes, you can associate multiple deals with a product. However, you'll need to implement business logic to determine how deals interact or which takes precedence.

= Can I extend the plugin with my own deal types? =

Yes, the plugin is built with extensibility in mind. Custom deal types can be added through filters and hooks.

= Can I edit deals from the quick edit interface? =

Yes! With version 1.1.0, you can now edit deal type, discount values, and other parameters directly from the quick edit interface on the Deals screen.

= Can I bulk apply deals from the WooCommerce Products screen? =

Yes! With version 1.1.0, you can now apply deals in bulk from the standard WooCommerce bulk edit interface, not just from the Deals screen.

= How do I integrate this with my React/Next.js frontend? =

For headless implementation, use the `/wp-json/cdm/v1/active-deals` endpoint to fetch all active deals with detailed product information. Use this data in your frontend cart logic to calculate discounts, then send the applied deals back to WordPress when creating orders using the `_cdm_applied_deals` metadata field.

== Changelog ==

= 1.6.0 =
* Added deal applications tracking to control how many times a deal can be applied to an order
* Added new max_applications field to limit the number of times a deal can be applied
* Enhanced order notes and admin display to show how many times each deal was applied
* Improved validation to check if maximum allowed applications are exceeded
* Enhanced REST API deal validation to support applications threshold

= 1.5.0 =
* Added comprehensive headless WordPress support for custom frontend carts
* Implemented bidirectional sync between deals and products (two-way relationship)
* Added new REST API endpoint for active deals with detailed product information
* Added deal validation endpoint for frontend cart integration
* Added order metadata tracking for applied deals
* Enhanced order admin screen to display applied deals
* Added full documentation for headless implementation

= 1.4.5 =
* Fixed ACF field translations not appearing correctly on Deal edit pages.
* Updated bulk edit UI on Product page for better structure and clarity.
* Corrected author information and updated plugin version.

= 1.4.4 =
* Added debug information for text domain loading.

= 1.4.3 =
* Fixed ACF field translations on the Deal edit page.
* Improved WooCommerce Bulk Edit UI for deals.

= 1.4.2 =
* Added Hebrew translation files.

= 1.4.1 =
* Added i18n support for strings in `class-cdm-admin.php`.

= 1.4.0 =
* Added Internationalization support (i18n).
* Added Max Products limit for Bundle Deals.
* Added Priority system for deals.
* Added Sortable Deals Column to Products List.
* Improved REST API responses.
* Improved UI for editing deals.

= 1.1.0 =
* Added bulk edit deals functionality from WooCommerce Products page
* Added enhanced quick edit interface for Deals that allows editing deal parameters
* Added sortable deals column in WooCommerce Products admin screen
* Added custom admin columns for the Deal post type with sortable columns
* Improved admin UI for managing deals with improved styling
* Added ability to sort products by associated deals
* Improved WooCommerce bulk edit integration
* Enhanced JavaScript for showing/hiding fields based on deal type
* Added support for Select2 dropdown in bulk edit when available
* Fixed deal application to products

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.5.0 =
This update adds comprehensive headless WordPress support for custom frontend carts, bidirectional sync between deals and products, and enhanced REST API endpoints.

= 1.4.5 =
This update fixes ACF field translations and improves the bulk edit UI.

= 1.1.0 =
This update adds powerful bulk editing capabilities, improved quick edit functionality, and sortable admin columns.