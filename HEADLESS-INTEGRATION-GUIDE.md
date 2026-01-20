# Custom Deal Manager - Headless Integration Guide

This document provides detailed guidance for integrating the Custom Deal Manager (CDM) plugin with headless WordPress implementations using React, Next.js, Vue.js, or other frontend frameworks.

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Available REST Endpoints](#available-rest-endpoints)
3. [Bidirectional Sync](#bidirectional-sync)
4. [Frontend Integration Examples](#frontend-integration-examples)
5. [Order Creation with Deal Data](#order-creation-with-deal-data)
6. [Deal Validation](#deal-validation)
7. [Common Integration Patterns](#common-integration-patterns)
8. [Testing & Troubleshooting](#testing--troubleshooting)

## Architecture Overview

CDM 1.5.0 enhances the plugin with comprehensive support for headless WordPress implementations. The core architecture includes:

- **Bidirectional Data Sync**: Changes to deals or products automatically update their relationships
- **REST API Endpoints**: Dedicated endpoints for headless frontends to access deal data
- **Order Metadata**: Deal data is stored with orders for tracking and validation
- **Server-Side Validation**: Ability to validate deals applied in the frontend

In a typical headless setup, your architecture will look like:

```
┌────────────────┐                  ┌─────────────────┐
│                │                  │                 │
│     React      │◄───REST API─────►│    WordPress    │
│    Frontend    │                  │    Headless     │
│                │                  │                 │
└────────────────┘                  └─────────────────┘
       │                                     │
       │                                     │
       ▼                                     ▼
┌────────────────┐                  ┌─────────────────┐
│  Custom Cart   │                  │   Custom Deal   │
│     Logic      │                  │     Manager     │
└────────────────┘                  └─────────────────┘
```

Your frontend handles all cart and checkout UX, while CDM provides the deal data, validation, and order tracking.

## Available REST Endpoints

### 1. Active Deals Endpoint

**Endpoint:** `/wp-json/cdm/v1/active-deals`  
**Method:** `GET`  
**Authentication:** Not required (public endpoint)

This endpoint returns all currently active deals (respecting date constraints) with detailed product information for cart calculations.

**Sample Response:**
```json
{
  "success": true,
  "count": 2,
  "deals": [
    {
      "id": 123,
      "title": "Summer Sale",
      "deal_type": "percentage",
      "start_date": "2025-04-01",
      "end_date": "2025-05-31",
      "priority": 10,
      "discount_value": 20,
      "products": [
        {
          "id": 456,
          "name": "T-Shirt",
          "price": "19.99",
          "regular_price": "24.99",
          "sku": "TS-001",
          "stock_quantity": 100,
          "stock_status": "instock",
          "parent_category": {
            "id": 10,
            "name": "Apparel"
          }
        }
      ],
      "categories": [
        {
          "id": 10,
          "name": "Apparel"
        }
      ],
      "applies_to": "products_and_categories"
    },
    {
      "id": 124,
      "title": "Buy 2 Get 1 Free",
      "deal_type": "bxgy",
      "start_date": "2025-04-15",
      "end_date": "",
      "priority": 8,
      "buy_quantity": 2,
      "get_quantity": 1,
      "products": [
        {
          "id": 457,
          "name": "Coffee Mug",
          "price": "12.99",
          "regular_price": "12.99",
          "sku": "CM-002",
          "stock_quantity": 50,
          "stock_status": "instock"
        }
      ],
      "applies_to": "products_only"
    }
  ]
}
```

### 2. Deal Validation Endpoint

**Endpoint:** `/wp-json/cdm/v1/validate-deals`  
**Method:** `POST`  
**Authentication:** Required (WooCommerce API credentials or WordPress user with edit_shop_orders capability)

This endpoint validates deals applied in your frontend cart before creating an order.

**Request Parameters:**
```json
{
  "order_items": [
    {
      "product_id": 456,
      "quantity": 2,
      "applied_deals": [123]
    }
  ],
  "applied_deals": [
    {
      "id": 123,
      "discount": 20,
      "discount_amount": 9.99
    }
  ]
}
```

**Sample Response:**
```json
{
  "valid": true,
  "messages": [],
  "item_validations": {},
  "deal_validations": {
    "123": {
      "valid": true,
      "message": "Deal correctly applied."
    }
  }
}
```

### 3. Standard WooCommerce Product Endpoint (Enhanced)

**Endpoint:** `/wp-json/wc/v3/products`  
**Method:** `GET`  
**Authentication:** Required (WooCommerce API credentials)

CDM automatically enhances WooCommerce product responses with deal data using the `woocommerce_rest_prepare_product_object` filter.

**Sample Product Response Excerpt:**
```json
{
  "id": 456,
  "name": "T-Shirt",
  "price": "19.99",
  "cdm_deals": [
    {
      "id": 123,
      "title": "Summer Sale",
      "deal_type": "percentage",
      "discount_value": 20,
      "start_date": "2025-04-01",
      "end_date": "2025-05-31",
      "priority": 10
    }
  ],
  "on_sale": true
}
```

## Bidirectional Sync

One of the most powerful features in CDM 1.5.0 is the bidirectional sync between deals and products. This ensures data consistency and eliminates the need for manual updates.

The sync performs the following operations:

1. When you add products to a deal, those products automatically have the deal linked to them
2. When you add a deal to a product, the deal automatically includes that product in its list
3. When you remove products from a deal, those products have the deal removed from their relationships
4. When you remove a deal from a product, the product is removed from the deal's product list

This sync is made possible through the `CDM_Sync` class, which hooks into ACF's `acf/save_post` action to maintain consistency.

## Frontend Integration Examples

### 1. Fetching Active Deals

```javascript
// React/Next.js example
import { useEffect, useState } from 'react';

function DealManager() {
  const [activeDeals, setActiveDeals] = useState([]);
  const [loading, setLoading] = useState(true);
  
  useEffect(() => {
    async function fetchDeals() {
      try {
        const response = await fetch('https://your-wordpress-site.com/wp-json/cdm/v1/active-deals');
        const data = await response.json();
        
        if (data.success) {
          setActiveDeals(data.deals);
        }
      } catch (error) {
        console.error('Error fetching deals:', error);
      } finally {
        setLoading(false);
      }
    }
    
    fetchDeals();
  }, []);
  
  return (
    <div className="deals-container">
      {loading ? (
        <p>Loading deals...</p>
      ) : (
        activeDeals.map(deal => (
          <DealCard key={deal.id} deal={deal} />
        ))
      )}
    </div>
  );
}
```

### 2. Applying Deals in Cart Calculations

```javascript
// Example cart calculation with deal application
function calculateCartWithDeals(cartItems, activeDeals) {
  const updatedCart = [...cartItems];
  const appliedDeals = [];
  
  // First pass: Group items by deal
  const dealProducts = {};
  activeDeals.forEach(deal => {
    dealProducts[deal.id] = {
      deal,
      items: []
    };
    
    // Find all cart items that belong to this deal
    deal.products.forEach(dealProduct => {
      const cartItem = updatedCart.find(item => item.id === dealProduct.id);
      if (cartItem) {
        dealProducts[deal.id].items.push(cartItem);
      }
    });
  });
  
  // Second pass: Apply deals based on type
  Object.values(dealProducts).forEach(({ deal, items }) => {
    // Skip if no items for this deal
    if (items.length === 0) return;
    
    switch (deal.deal_type) {
      case 'percentage':
        // Apply percentage discount
        const discountValue = deal.discount_value;
        let totalDiscount = 0;
        
        items.forEach(item => {
          const originalPrice = parseFloat(item.price);
          const discountAmount = (originalPrice * (discountValue / 100)) * item.quantity;
          item.discountedPrice = originalPrice - (originalPrice * (discountValue / 100));
          totalDiscount += discountAmount;
        });
        
        if (totalDiscount > 0) {
          appliedDeals.push({
            id: deal.id,
            discount: discountValue,
            discount_amount: totalDiscount,
            items: items.map(item => item.id)
          });
        }
        break;
        
      case 'bxgy':
        // Buy X Get Y Free logic
        const buyQuantity = deal.buy_quantity;
        const getQuantity = deal.get_quantity;
        
        // Example: Simple single-product BXGY
        if (items.length === 1 && items[0].quantity >= (buyQuantity + getQuantity)) {
          const item = items[0];
          const sets = Math.floor(item.quantity / (buyQuantity + getQuantity));
          const freeItems = sets * getQuantity;
          const discountAmount = freeItems * parseFloat(item.price);
          
          item.freeItems = freeItems;
          
          appliedDeals.push({
            id: deal.id,
            discount_amount: discountAmount,
            free_items: freeItems,
            items: [item.id]
          });
        }
        break;
        
      case 'bundle':
        // Bundle discount logic
        const bundleDiscount = deal.bundle_discount;
        const minProducts = deal.min_products;
        const maxProducts = deal.max_products;
        
        if (items.length >= minProducts && (maxProducts === 0 || items.length <= maxProducts)) {
          let bundleTotal = 0;
          
          items.forEach(item => {
            bundleTotal += parseFloat(item.price) * item.quantity;
          });
          
          const discountAmount = bundleTotal * (bundleDiscount / 100);
          
          appliedDeals.push({
            id: deal.id,
            discount: bundleDiscount,
            discount_amount: discountAmount,
            items: items.map(item => item.id)
          });
        }
        break;
    }
  });
  
  return {
    items: updatedCart,
    appliedDeals
  };
}
```

### 3. Validating Deals Before Checkout

```javascript
async function validateDeals(cartItems, appliedDeals) {
  try {
    const response = await fetch('https://your-wordpress-site.com/wp-json/cdm/v1/validate-deals', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        // Add authentication headers here - depends on your auth method
        'Authorization': 'Basic ' + btoa('woo_key:woo_secret')
      },
      body: JSON.stringify({
        order_items: cartItems.map(item => ({
          product_id: item.id,
          quantity: item.quantity,
          applied_deals: item.appliedDeals || []
        })),
        applied_deals: appliedDeals
      })
    });
    
    const validation = await response.json();
    return validation;
    
  } catch (error) {
    console.error('Deal validation error:', error);
    return {
      valid: false,
      messages: ['Could not validate deals due to an error.']
    };
  }
}
```

## Order Creation with Deal Data

When creating orders via the WooCommerce REST API, include the applied deals as order metadata:

```javascript
async function createOrder(cart, customer, appliedDeals) {
  const orderData = {
    payment_method: 'stripe', // or your payment method
    payment_method_title: 'Credit Card',
    set_paid: true,
    billing: customer.billing,
    shipping: customer.shipping,
    line_items: cart.items.map(item => ({
      product_id: item.id,
      quantity: item.quantity
    })),
    meta_data: [
      {
        key: '_cdm_applied_deals',
        value: appliedDeals
      }
    ]
  };
  
  try {
    const response = await fetch('https://your-wordpress-site.com/wp-json/wc/v3/orders', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': 'Basic ' + btoa('woo_key:woo_secret')
      },
      body: JSON.stringify(orderData)
    });
    
    const result = await response.json();
    return result;
    
  } catch (error) {
    console.error('Order creation error:', error);
    throw error;
  }
}
```

## Deal Validation

CDM performs several validation steps on deals:

1. **Date Validation**: Ensures the deal is active based on start/end dates
2. **Discount Validation**: Verifies the correct discount percentage or amount was applied
3. **Product Association**: Confirms that deals are only applied to products they're assigned to
4. **Cart Validation**: Verifies quantity requirements for BXGY and bundle deals

The validation endpoint provides detailed feedback on each applied deal, making it easier to debug and handle edge cases.

## Common Integration Patterns

### 1. Deal Display in Product Listings

Show active deals on product cards:

```jsx
function ProductCard({ product }) {
  const activeDeal = product.cdm_deals?.find(deal => {
    const today = new Date();
    const startDate = deal.start_date ? new Date(deal.start_date) : null;
    const endDate = deal.end_date ? new Date(deal.end_date) : null;
    
    return (!startDate || today >= startDate) && 
           (!endDate || today <= endDate);
  });
  
  return (
    <div className="product-card">
      <img src={product.images[0]?.src} alt={product.name} />
      <h3>{product.name}</h3>
      <p className="price">${product.price}</p>
      
      {activeDeal && (
        <div className="deal-badge">
          {activeDeal.deal_type === 'percentage' && (
            <span>{activeDeal.discount_value}% OFF</span>
          )}
          {activeDeal.deal_type === 'bxgy' && (
            <span>Buy {activeDeal.buy_quantity} Get {activeDeal.get_quantity} Free</span>
          )}
          {activeDeal.deal_type === 'bundle' && (
            <span>{activeDeal.bundle_discount}% Bundle Discount</span>
          )}
        </div>
      )}
      
      <button>Add to Cart</button>
    </div>
  );
}
```

### 2. Cart Summary with Applied Deals

Display deals applied to the cart:

```jsx
function CartSummary({ cart, appliedDeals }) {
  const subtotal = cart.items.reduce((sum, item) => {
    return sum + (parseFloat(item.price) * item.quantity);
  }, 0);
  
  const totalDiscount = appliedDeals.reduce((sum, deal) => {
    return sum + parseFloat(deal.discount_amount || 0);
  }, 0);
  
  const total = subtotal - totalDiscount;
  
  return (
    <div className="cart-summary">
      <h3>Order Summary</h3>
      
      <div className="summary-row">
        <span>Subtotal</span>
        <span>${subtotal.toFixed(2)}</span>
      </div>
      
      {appliedDeals.length > 0 && (
        <>
          <h4>Applied Deals</h4>
          {appliedDeals.map(deal => (
            <div key={deal.id} className="deal-row">
              <span>{deal.title || `Deal #${deal.id}`}</span>
              <span>-${parseFloat(deal.discount_amount).toFixed(2)}</span>
            </div>
          ))}
          
          <div className="summary-row discount">
            <span>Total Discount</span>
            <span>-${totalDiscount.toFixed(2)}</span>
          </div>
        </>
      )}
      
      <div className="summary-row total">
        <span>Total</span>
        <span>${total.toFixed(2)}</span>
      </div>
    </div>
  );
}
```

## Testing & Troubleshooting

### Testing Your Integration

1. **Endpoint Testing**: Use a tool like Postman to test the REST endpoints directly
2. **Deal Application**: Create test deals and verify they appear correctly in your frontend
3. **Cart Calculation**: Test different combinations of products to ensure discounts are applied correctly
4. **Order Creation**: Verify that orders created with deal metadata display correctly in the WooCommerce admin

### Common Issues and Solutions

1. **Authentication Issues**
   - Ensure you're using the correct WooCommerce API credentials
   - Check that your user has the appropriate permissions
   
2. **Missing Deal Data**
   - Verify that deals are active (check start/end dates)
   - Confirm products are correctly associated with deals
   - Check that the deal priority isn't being overridden by a higher-priority deal
   
3. **Calculation Discrepancies**
   - Double-check your frontend discount calculation logic
   - Use the validation endpoint to verify your calculations
   - Remember that the server performs its own validation of applied deals

4. **Order Metadata Issues**
   - Ensure you're formatting the deal metadata correctly
   - Verify that the `_cdm_applied_deals` key is being used
   - Check that deal IDs are valid and exist in the WordPress backend

## Future Enhancements

As you build your integration, consider these potential future enhancements:

1. **Deal Stacking**: Rules for how multiple deals can be combined
2. **User-Specific Deals**: Deals that only apply to specific user roles or customers
3. **Complex Deal Types**: Support for more advanced deal structures like tiered discounts
4. **Deal Analytics**: Tracking which deals are most effective
5. **A/B Testing**: Testing different deal structures with different user segments

---

This integration guide should provide a solid foundation for implementing Custom Deal Manager in your headless WordPress frontend. For additional support or feature requests, please contact the plugin author.