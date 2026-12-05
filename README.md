# GamePoint – Games Store (Full Project)

Modern dark-themed digital games store built with **PHP + MySQL**.

Based on UI from [Pratik-04/GamePoint---Games-store-](https://github.com/Pratik-04/GamePoint---Games-store-)  
with full working backend using your `users` table schema.

## Features

### User / Player
- Register / Login (name, email, phone, address, role)
- Browse & search games by category
- Game detail page
- Cart + Checkout (demo payment)
- Wishlist
- Personal Library
- Order history
- Profile edit

### Developer
- Developer dashboard
- Add games (pending approval if not admin)
- Manage own games
- Sales report

### Admin
- Dashboard with stats (users, games, orders, revenue)
- Manage all games (add/delete)
- View all users
- View all orders
- Manage categories

## Database

Uses your schema:

```sql
users (
  id, name, email, password, phone, address,
  role ENUM('user','developer'), admin TINYINT(1), created_at
)
```

Plus: `games`, `categories`, `cart`, `wishlist`, `library`, `payments`, `payment_items`, `reviews`, `offers`

## Setup

1. Import DB:
   ```bash
   mysql -u root -p < database.sql
   ```
2. Edit `db.php` if needed (host/user/pass)
3. Place folder in web root (`htdocs/gamepoint`)
4. Open `http://localhost/gamepoint/`

## Demo Accounts

| Role  | Email               | Password |
|-------|---------------------|----------|
| Admin | admin@gamepoint.com | admin123 |
| User  | ram@example.com     | user123  |
| Dev   | dev@gamepoint.com   | dev123   |

## Pages

**Store:** index, games, game-detail, cart, payment, order-confirmed, library, wishlist, orders, profile, login, register  

**Admin:** admin-dashboard, admin-games, admin-users, admin-orders, admin-categories  

**Developer:** dev-dashboard, dev-add-game, dev-manage-games, dev-sales  

## Notes

- Passwords are plain-text for demo (use `password_hash` in production)
- Payment is simulated (instant complete)
- Game images fall back to emoji placeholder if missing
- `uploads/` must be writable for image uploads
