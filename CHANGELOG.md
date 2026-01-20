# Changelog for Custom Deal Manager

## Version 1.6.2 - Released 2023-05-15
### Added
- Enhanced category-based deal support for max_applications feature
- Improved validation logic to properly handle max_applications limits for category-inherited deals
- Added enhanced frontend debugging tools to better visualize category-inherited deals
- Fixed potential issues with category deals validation during checkout

## Version 1.6.0 - Released 2023-05-15
### Added
- Deal applications tracking feature to control how many times a deal can be applied to an order
- New `max_applications` field to set a limit on the number of times a deal can be applied (0 = unlimited)
- Enhanced order notes and admin display to show application count for each deal
- Improved validation to detect if maximum allowed applications are exceeded
- Extended REST API deal validation to support applications threshold checks
- Updated ItemDiscount interface in frontend to include applications count

### Improved
- BOGO deal logic to better track and limit applications based on available quantities
- Bundle discount tracking with proper applications counting
- Percentage discount applications based on individual item quantities
- Better frontend representation of multiple deal applications

## Version 1.5.0 - Released 2025-04-24
### Added
- Comprehensive headless WordPress support for custom frontend cart integration
- Bidirectional sync between deals and products (when you update one, the other updates automatically)
- New REST API endpoint `/wp-json/cdm/v1/active-deals` to expose active deals with detailed product information
- Deal validation endpoint `/wp-json/cdm/v1/validate-deals` for frontend cart integration
- Order metadata tracking for applied deals with admin UI display
- Support for sending deal data when creating orders via WooCommerce REST API
- Enhanced documentation for headless implementation in readme

### Improved
- Better data consistency between deals and their associated products
- More detailed product information in REST API responses
- Order confirmation and validation for deals applied via the frontend

## Version 1.4.4 - Released 2023-12-xx
### Fixed
- Added Hebrew translations for all ACF field labels and instructions
- Properly internationalized all form field labels on the deal editing page
- Added missing translations for instructional text and field descriptions
- Ensured complete translation coverage across the entire plugin

## Version 1.4.3 - Released 2023-12-xx
### Fixed
- Addressed remaining translation issues in deal admin pages
- Fixed column header translations with dedicated filter hooks
- Completely overhauled RTL layout styles with stronger CSS rules
- Added additional Hebrew translations for admin table elements
- Improved debug information for easier translation troubleshooting
- Fixed vertical layout for RTL interfaces using CSS flexbox

## Version 1.4.2 - Released 2023-12-xx
### Fixed
- Completely restructured RTL layout for deal management interfaces
- Fixed stacking layout for Clear Deals and Apply Deals sections in Hebrew interface
- Added robust column header translations for Deal listings page
- Force vertical layout in RTL mode with stronger CSS specificity
- Added Hebrew translations for all admin table column headers
- Enhanced debug information display with more translation details
- Fixed persistent layout issues with deal management interface in RTL mode
- Improved UI structure with clearer visual separation in Hebrew interface

## Version 1.4.1 - Released 2023-12-xx
### Improved
- Enhanced RTL language support for Hebrew interface
- Improved layout for bulk edit and quick edit interfaces in RTL languages
- Reorganized "Apply Deals" section to display properly in RTL layout
- Added dedicated CSS styles for RTL language support
- Fixed stacking layout for Clear Deals and Apply Deals sections in Hebrew interface
- Added debug information to help diagnose translation loading issues
- Improved RTL styling with better separation between UI elements

## Version 1.4.0 - Released 2023-11-xx
### Added
- Added maximum products limit for bundle deals
- Added priority system (1-10) for handling multiple deals on a product
- Added category-based deals to apply deals to entire product categories
- Enhanced REST API with detailed deal information including dates and priorities
- Added "empty products" indicator in REST API response
- Added parent category information in REST API product response
- Added internationalization (i18n) support with Hebrew translation capability
- Added "applies_to" field in the API to indicate if deals apply to products, categories, both, or neither
- Added support for showing which categories triggered a category-based deal

### Improved
- Redesigned deal badges for better readability with dates and priority clearly visible
- Rearranged ACF fields into a two-column layout for easier editing
- Better WordPress-style checkbox styling
- Enhanced quick edit and bulk edit interfaces with deal dates and priority
- More detailed deal information in product listing
- Improved REST API response format for better data clarity
- Enhanced product categorization in the API response

## Version 1.3.0 - Released 2023-10-xx
### Added
- Added deal management to single product quick edit interface
- Enhanced styling for deal checkboxes with color indicators
- Improved deal badges in product list with detailed information
- Added "Clear All Deals" option to the quick edit interface

### Improved
- Significantly enhanced UI styling for both bulk and quick edit interfaces
- Better responsive design for admin screens
- Improved visibility of deal types with color coding
- More intuitive checkbox interaction in deal selection
- Added visual feedback when selecting deals

## Version 1.2.0 - Released 2023-10-xx
### Added
- Changed deal selection in bulk edit from dropdown to checkboxes
- Added "Clear All Deals" option in bulk edit interface
- Enhanced quick edit interface for deals with date fields
- Improved styling for better admin user experience

### Improved
- Prefill all deal parameters in quick edit interface
- Better validation of deal fields
- More informative deal description in bulk edit interface
- Simplified bulk editing workflow

## Version 1.1.0 - Released 2023-10-xx
### Added
- Bulk edit deals functionality from WooCommerce Products page
- Enhanced quick edit interface for Deals that allows editing deal parameters
- Sortable deals column in WooCommerce Products admin screen
- Custom admin columns for the Deal post type with sortable columns
- Better admin UI for managing deals with improved styling
- Ability to sort products by associated deals

### Improved
- Better integration with WooCommerce bulk edit interface
- Enhanced JavaScript for showing/hiding fields based on deal type
- Support for Select2 dropdown in bulk edit when available

### Fixed
- Better handling of deal application to products

## Version 1.0.0 - Initial Release
- Custom post type for deals
- Support for multiple deal types (BXGY, Bundle, Percentage)
- WooCommerce product integration
- ACF field configuration
- REST API support for headless WordPress
- Basic validation for deal parameters