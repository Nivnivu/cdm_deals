# Next.js Integration Guide: Buy X for Y Deal Type

## Overview

This guide explains how to integrate the new **"Buy X for Y" (קנה X בעבור Y)** deal type into your Next.js headless frontend. This deal type allows customers to purchase a specific quantity of products at a fixed package price.

## Deal Type Characteristics

### Deal Structure
- **Type identifier**: `buy_x_for_y`
- **Hebrew name**: קנה X בעבור Y
- **Description**: Customer buys X products at a fixed Y price

### How It Differs from Bundle Discount
While both deals involve multiple products:
- **Bundle Discount (הנחת חבילה)**: Applies a percentage discount to a bundle
- **Buy X for Y**: Applies a fixed price to the entire package (no percentage calculation)

## API Response Structure

### Deal Object Fields

When you fetch deals via the REST API endpoints (`/wp-json/cdm/v1/deals` or `/wp-json/cdm/v1/active-deals`), deals with `deal_type: 'buy_x_for_y'` will include:

```typescript
interface BuyXForYDeal {
  id: number;
  title: string;
  deal_type: 'buy_x_for_y';
  start_date: string | null;      // Format: 'YYYY-MM-DD'
  end_date: string | null;        // Format: 'YYYY-MM-DD'
  priority: number;               // 1-10, higher = more priority
  max_applications: number;       // 0 = unlimited
  
  // Specific to buy_x_for_y
  package_price: number;          // Fixed price for the package
  min_products: number;           // Minimum products required (default: 2)
  max_products: number;           // Maximum products allowed (0 = unlimited)
  
  // Product/Category targeting
  products: Array<{
    id: number;
    name: string;
    parent_category?: {
      id: number;
      name: string;
    };
  }>;
  categories: Array<{
    id: number;
    name: string;
    parent?: {
      id: number;
      name: string;
    };
  }>;
  applies_to: 'products_only' | 'categories_only' | 'products_and_categories' | 'none';
}
```

### Example API Response

```json
{
  "id": 123,
  "title": "3 Products for 100₪",
  "deal_type": "buy_x_for_y",
  "start_date": "2026-01-01",
  "end_date": "2026-01-31",
  "priority": 7,
  "max_applications": 2,
  "package_price": 100,
  "min_products": 3,
  "max_products": 5,
  "products": [
    {
      "id": 456,
      "name": "Product A",
      "parent_category": {
        "id": 10,
        "name": "Electronics"
      }
    }
  ],
  "categories": [],
  "applies_to": "products_only"
}
```

## Implementation Steps

### 1. Fetch Active Deals

Use the public endpoint to get all active deals:

```typescript
async function fetchActiveDeals() {
  const response = await fetch(
    `${process.env.NEXT_PUBLIC_WP_URL}/wp-json/cdm/v1/active-deals`
  );
  const data = await response.json();
  return data.deals; // Array of deal objects
}
```

### 2. Filter Applicable Deals for Cart Items

Create a function to determine which deals apply to items in the cart:

```typescript
function getApplicableDeals(cartItems: CartItem[], deals: Deal[]): Deal[] {
  return deals.filter(deal => {
    if (deal.deal_type !== 'buy_x_for_y') return false;
    
    // Check if deal has started and hasn't ended
    const now = new Date();
    if (deal.start_date && new Date(deal.start_date) > now) return false;
    if (deal.end_date && new Date(deal.end_date) < now) return false;
    
    // Check if any cart items match this deal
    return cartItems.some(item => {
      // Check if product is directly in deal
      if (deal.products.some(p => p.id === item.productId)) return true;
      
      // Check if product's categories match deal categories
      if (item.categories && deal.categories.length > 0) {
        return item.categories.some(cat => 
          deal.categories.some(dealCat => dealCat.id === cat.id)
        );
      }
      
      return false;
    });
  });
}
```

### 3. Calculate Deal Applications

Implement logic to determine how many times the deal can be applied:

```typescript
function calculateBuyXForY(
  cartItems: CartItem[], 
  deal: BuyXForYDeal
): DealApplication | null {
  // Get items that qualify for this deal
  const qualifyingItems = cartItems.filter(item => {
    const matchesProducts = deal.products.some(p => p.id === item.productId);
    const matchesCategories = item.categories?.some(cat => 
      deal.categories.some(dealCat => dealCat.id === cat.id)
    );
    return matchesProducts || matchesCategories;
  });
  
  // Calculate total qualifying quantity
  const totalQty = qualifyingItems.reduce((sum, item) => sum + item.quantity, 0);
  
  // Check if minimum is met
  if (totalQty < deal.min_products) {
    return null; // Not enough products
  }
  
  // Calculate how many complete packages can be formed
  let possibleApplications: number;
  
  if (deal.max_products > 0) {
    // Fixed range: e.g., must buy exactly between min and max
    possibleApplications = Math.floor(totalQty / deal.min_products);
  } else {
    // Unlimited max: apply per min_products
    possibleApplications = Math.floor(totalQty / deal.min_products);
  }
  
  // Respect max_applications limit
  if (deal.max_applications > 0) {
    possibleApplications = Math.min(possibleApplications, deal.max_applications);
  }
  
  if (possibleApplications === 0) return null;
  
  // Calculate original price
  const originalPrice = qualifyingItems.reduce((sum, item) => {
    const itemsInDeal = Math.min(
      item.quantity, 
      possibleApplications * deal.min_products
    );
    return sum + (item.price * itemsInDeal);
  }, 0);
  
  // Calculate discount
  const dealPrice = deal.package_price * possibleApplications;
  const discount = originalPrice - dealPrice;
  
  return {
    dealId: deal.id,
    dealTitle: deal.title,
    dealType: 'buy_x_for_y',
    applications: possibleApplications,
    productsInDeal: possibleApplications * deal.min_products,
    originalPrice,
    discountAmount: discount,
    finalPrice: dealPrice
  };
}
```

### 4. Apply Deals to Cart

Calculate all applicable deals and sort by priority:

```typescript
function applyDealsToCart(
  cartItems: CartItem[], 
  deals: Deal[]
): AppliedDeal[] {
  const applicableDeals = getApplicableDeals(cartItems, deals);
  
  // Sort by priority (higher first)
  applicableDeals.sort((a, b) => b.priority - a.priority);
  
  const appliedDeals: AppliedDeal[] = [];
  const usedProducts = new Set<string>(); // Track which products are already in deals
  
  for (const deal of applicableDeals) {
    if (deal.deal_type === 'buy_x_for_y') {
      // Get items not yet used in other deals
      const availableItems = cartItems.filter(item => 
        !usedProducts.has(`${item.productId}-${item.variantId || 0}`)
      );
      
      const application = calculateBuyXForY(availableItems, deal);
      
      if (application && application.discountAmount > 0) {
        appliedDeals.push(application);
        
        // Mark products as used
        const qualifyingItems = availableItems.filter(item => {
          const matchesProducts = deal.products.some(p => p.id === item.productId);
          const matchesCategories = item.categories?.some(cat => 
            deal.categories.some(dealCat => dealCat.id === cat.id)
          );
          return matchesProducts || matchesCategories;
        });
        
        qualifyingItems.forEach(item => {
          usedProducts.add(`${item.productId}-${item.variantId || 0}`);
        });
      }
    }
  }
  
  return appliedDeals;
}
```

### 5. Display Deal Information

Show deal information in the cart UI:

```tsx
function CartDealBadge({ deal }: { deal: BuyXForYDeal }) {
  return (
    <div className="deal-badge">
      <span className="deal-icon">🎁</span>
      <div className="deal-info">
        <h4>{deal.title}</h4>
        <p>
          קנה {deal.min_products} מוצרים ב-{deal.package_price}₪
          {deal.max_products > 0 && ` (עד ${deal.max_products} מוצרים)`}
        </p>
      </div>
    </div>
  );
}

function CartSummary({ appliedDeals }: { appliedDeals: AppliedDeal[] }) {
  const buyXForYDeals = appliedDeals.filter(d => d.dealType === 'buy_x_for_y');
  
  return (
    <div className="cart-summary">
      {buyXForYDeals.map(deal => (
        <div key={deal.dealId} className="applied-deal">
          <span>{deal.dealTitle}</span>
          <span>
            {deal.applications} × {deal.productsInDeal} מוצרים
          </span>
          <span className="discount">
            -₪{deal.discountAmount.toFixed(2)}
          </span>
        </div>
      ))}
    </div>
  );
}
```

### 6. Validate Before Checkout

Before submitting an order, validate deals server-side:

```typescript
async function validateDeals(
  orderItems: OrderItem[], 
  appliedDeals: AppliedDeal[]
) {
  const response = await fetch(
    `${process.env.NEXT_PUBLIC_WP_URL}/wp-json/cdm/v1/validate-deals`,
    {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        order_items: orderItems,
        applied_deals: appliedDeals.map(deal => ({
          id: deal.dealId,
          discount_amount: deal.discountAmount,
          applications: deal.applications
        }))
      })
    }
  );
  
  const validation = await response.json();
  
  if (!validation.valid) {
    throw new Error(validation.messages.join(', '));
  }
  
  return validation;
}
```

## TypeScript Interfaces

```typescript
// Cart Item
interface CartItem {
  productId: number;
  variantId?: number;
  quantity: number;
  price: number;
  name: string;
  categories?: Array<{
    id: number;
    name: string;
  }>;
}

// Applied Deal Result
interface DealApplication {
  dealId: number;
  dealTitle: string;
  dealType: 'buy_x_for_y' | 'bxgy' | 'bundle' | 'percentage';
  applications: number;
  productsInDeal: number;
  originalPrice: number;
  discountAmount: number;
  finalPrice: number;
}

// Order Item for Validation
interface OrderItem {
  product_id: number;
  quantity: number;
  applied_deals: number[]; // Array of deal IDs
}
```

## Important Considerations

### 1. Deal Priority
- Deals with higher priority (closer to 10) are applied first
- Once products are used in a deal, they typically shouldn't be used in another (unless you want stacking)

### 2. Max Applications
- The `max_applications` field limits how many times the deal can apply to a single order
- `0` means unlimited applications
- Example: `max_applications: 2` means maximum 2 packages per order

### 3. Min/Max Products
- `min_products`: Minimum quantity required to trigger the deal
- `max_products`: Maximum products that can be included in one application (0 = unlimited)
- Example: min=3, max=5 means customer can buy 3-5 products at the package price

### 4. Fixed Package Price
- Unlike percentage discounts, this uses a fixed `package_price`
- Calculate discount as: `(sum of individual prices) - package_price`
- Apply this calculation for each complete package formed

### 5. Product/Category Matching
- Check both `products` and `categories` arrays
- A product matches if it's in `products` OR its category is in `categories`
- Use the `applies_to` field as a hint for optimization

### 6. Date Validation
- Always check `start_date` and `end_date` on the client side
- Server will also validate during the order process
- Dates are in `YYYY-MM-DD` format

## Testing Checklist

- [ ] Deal appears in active deals list when dates are valid
- [ ] Deal applies when minimum products are in cart
- [ ] Deal respects maximum products limit
- [ ] Deal respects max_applications per order
- [ ] Discount calculation is correct (original price - package price)
- [ ] Multiple applications work correctly
- [ ] Deal doesn't apply when products are insufficient
- [ ] Product and category matching works correctly
- [ ] Server-side validation passes before checkout
- [ ] Deal priority is respected when multiple deals are applicable

## Example Use Cases

### Use Case 1: Simple Package Deal
**Admin Setup:**
- Title: "3 for 50₪"
- Type: קנה X בעבור Y
- Package Price: 50₪
- Min Products: 3
- Max Products: 3
- Selected Products: Product A, Product B, Product C

**Customer Cart:**
- 3× Product A @ 20₪ each = 60₪
- **Deal Applied:** -10₪ discount (60₪ → 50₪)

### Use Case 2: Flexible Package Deal
**Admin Setup:**
- Title: "Buy 5-10 items for 200₪"
- Type: קנה X בעבור Y
- Package Price: 200₪
- Min Products: 5
- Max Products: 10
- Categories: "Electronics"

**Customer Cart:**
- 7× items from Electronics @ avg 35₪ = 245₪
- **Deal Applied:** -45₪ discount (245₪ → 200₪)

### Use Case 3: Multiple Applications
**Admin Setup:**
- Title: "Any 4 for 100₪"
- Type: קנה X בעבור Y
- Package Price: 100₪
- Min Products: 4
- Max Products: 0 (unlimited)
- Max Applications: 0 (unlimited)
- Categories: "Snacks"

**Customer Cart:**
- 12× items from Snacks @ avg 30₪ = 360₪
- **Deal Applied:** 3 applications × 100₪ = 300₪
- **Discount:** -60₪ (360₪ → 300₪)

## Support

For questions or issues with this integration:
1. Check the WordPress REST API response structure
2. Verify ACF field values in the WordPress admin
3. Test the validation endpoint before checkout
4. Review the main integration guide: `HEADLESS-INTEGRATION-GUIDE.md`

## API Endpoints Reference

- **Get All Deals**: `GET /wp-json/cdm/v1/deals`
- **Get Active Deals**: `GET /wp-json/cdm/v1/active-deals`
- **Validate Deals**: `POST /wp-json/cdm/v1/validate-deals`
- **Get Single Deal**: `GET /wp-json/cdm/v1/deals/{id}`
