# B2B Restocking Platform

Complete PHP + MySQL backend/frontend for small sellers bulk restocking.

## Features
- ✅ DB Setup (tables, samples)
- ✅ Admin: Add products (form, image upload)
- ✅ Frontend: Product grid (index.php), category filter (products.php)
- ✅ Cart: Add/update qty (cart/add_to_cart.php, cart/cart.php)
- ✅ Checkout: Orders, order_items, delivery stub, clear cart
- ✅ Delivery tracking
- Responsive design (assets/style.css)

## Quick Start
1. **Start MAMP** (Apache/MySQL ports 8888/8889)
2. **Setup DB**: Visit `http://localhost:8888/Store/admin/setupdatabase.php` **once**, confirm green success, then **delete** admin/setupdatabase.php.
3. **Demo User**: ID=1 ('Demo Seller'), used for cart/orders.

## End-to-End Flow
```
1. Browse: http://localhost:8888/Store/index.php (products grid)
2. Filter: http://localhost:8888/Store/products.php?category_id=1
3. Add to Cart → cart/cart.php
4. Checkout → success + order created
5. Track: delivery/delivery.php?order_id=X
6. Admin add: admin/add_product.php (uploads to assets/images/products/)
```

## File Structure
```
Store/
├── include/db_connect.php
├── assets/style.css
├── assets/images/products/ (uploads)
├── admin/add_product.php
├── index.php
├── products.php
├── cart/ (add_to_cart.php, cart.php)
├── checkout.php
├── delivery/delivery.php
├── admin/setupdatabase.php (delete after use)
├── TODO.md
└── README.md
```

## DB: Store_db (localhost/root/'')
- Tables: users, categories (4 samples), products (10 samples), bulk_prices, cart, orders, order_items, delivery
- FKs enforced

## Enhancements
- User login/register
- Bulk pricing logic
- Real images/order updates
- Sessions/auth

**Live Demo**: `open http://localhost:8888/Store/index.php`

