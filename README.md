# Simple Inventory Tracker

A clean, lightweight inventory management application for tracking **products**, **categories**, and **stock movements** — without spreadsheets.

Simple Inventory Tracker gives small teams a single place to manage their catalogue, record stock coming in and going out, and see exactly what is running low. Every stock change is written to an immutable history log, so the current quantity on a product is always backed by a record of how it got there.

---

## Tech Stack

| Layer | Technology |
| --- | --- |
| Language | PHP 8.3+ |
| Framework | Laravel 13 |
| UI Components | Livewire 4 |
| Templating | Blade |
| Styling | Tailwind CSS 4 |
| Build Tool | Vite 8 |
| Database | MySQL |
| Testing | Pest PHP 4 |

The application uses MySQL through Laravel's database layer. The test suite runs against an in-memory SQLite database for speed and isolation, while all normal development and production operations use MySQL.

---

## Architecture Highlights

The goal of the architecture is simple: **UI code should describe the screen, and services should own the rules.** Livewire components stay thin, and the business logic lives in plain, testable PHP classes under `app/Services/`.

### Service Layer

All inventory rules are implemented in dedicated service classes rather than inside Livewire components:

- `DashboardService` — aggregates statistics and low-stock products.
- `CategoryService` — category CRUD and the deletion guard.
- `ProductService` — product CRUD, search/filtering, and quantity rules.
- `StockMovementService` — recording stock movements and reading history.

Livewire components resolve these services through method injection and delegate to them:

```php
public function save(ProductService $service)
{
    $this->validate();

    $service->create([...]);

    session()->flash('message', 'Product created successfully.');
}
```

This separation means the same business rules are used by the web UI, the tests, and any future CLI command or API — there is only one implementation to maintain.

### Database Transactions

Recording a stock movement performs two writes that must succeed or fail together:

1. Update `products.quantity`.
2. Insert a row into `stock_movements`.

`StockMovementService::recordMovement()` wraps both writes in `DB::transaction()`. If the history insert fails, the quantity update is rolled back, so the product quantity and the movement log can never drift apart.

The same method enforces the most important inventory rule: **stock can never go negative.** Before writing anything, an outgoing movement is compared with the available quantity:

```php
if ($type === StockMovementType::OUT && $quantity > $previousQuantity) {
    throw ValidationException::withMessages([
        'quantity' => "Cannot remove {$quantity} items. Only {$previousQuantity} available in stock.",
    ]);
}
```

Because the check and the writes happen inside the transaction, an invalid movement leaves the database untouched and surfaces a friendly validation error in the UI.

### PHP Enums for Movement Types

Stock movement types are modelled with a native PHP backed enum, `App\Enums\StockMovementType`:

```php
enum StockMovementType: string
{
    case IN = 'in';
    case OUT = 'out';
}
```

The enum is cast on the `StockMovement` model, so `$movement->type` is always a `StockMovementType` instance rather than a loose string. This gives strict comparisons (`$type === StockMovementType::IN`), IDE autocompletion, and a single source of truth for the valid values (`in`, `out`) used by validation, the service, the seeder, and the views.

### Integrity at the Database Level

Application rules are reinforced by the schema:

- Category names are unique within the same parent category.
- `products.sku` is unique.
- `products.category_id` uses `restrictOnDelete()`, so a category with products cannot be deleted even outside the application.
- `stock_movements.product_id` uses `cascadeOnDelete()`, so a deleted product's history is removed with it.

---

## Core Features

### Dashboard

- Total products, total categories, and total stock units at a glance.
- A low-stock alert count and a table of every product whose `quantity` is less than or equal to its `low_stock_threshold`.
- Low-stock products are ordered by quantity so the most urgent items appear first.

### Categories

- Full create, read, update, and delete.
- Categories can be nested to any depth, and category names are unique within the same parent.
- The category table and product pages display each category's full path.
- Optional description.
- **Deletion guard:** a category tree cannot be deleted while any category in it contains active or recycled products. Empty category trees are deleted together.

### Products

- Full create, read, update, and delete.
- Required unique SKU, category, cost price, selling price, and low-stock threshold.
- Live search by product name or SKU, plus filtering by category and all of its sub-categories.
- Paginated listing (10 per page) with low-stock highlighting.
- **Initial quantity is locked to `0`.** Stock must be received through Stock Management, which guarantees that every unit has a movement record.
- Quantity cannot be edited through the product form; `ProductService` explicitly strips it from update data.
- Products with remaining stock cannot be deleted; record the actual stock movement that brings quantity to zero first.
- Deleting a product archives it in the recycle bin.
- Archived products can be restored.
- Restore All is available in the recycle bin when it contains more than one product.
- Permanent deletion is available only for archived products with zero stock and no stock movement history. Products with history remain archived for audit purposes.

### Stock Management

- Record **Stock In** (receiving) and **Stock Out** (removal) movements.
- Each movement captures the product, type, positive quantity, and an optional note.
- Outgoing movements larger than the available quantity are rejected before any data is written.
- Successful movements update the product quantity and create a history entry in the same transaction.

### Stock History

- An append-only, immutable log of every stock movement.
- Each entry stores the movement type, quantity changed, `previous_quantity`, `new_quantity`, note, and timestamp.
- The model sets `UPDATED_AT = null`, and the table has no `updated_at` column — history entries are never modified.
- Search by product name or SKU and filter by movement type, with pagination.
- Stock levels are shown side by side (`previous → new`) for easy auditing.

---

## Local Installation

### Requirements

- PHP 8.3 or newer with the usual Laravel extensions
- Composer
- Node.js and npm
- MySQL
- PDO MySQL PHP extension

### Steps

1. **Clone the repository:**

   ```bash
   git clone https://github.com/fomongole/Inventory-Tracker.git
   cd Inventory-Tracker
   ```

2. **Install PHP and JavaScript dependencies:**

   ```bash
   composer install
   npm install
   ```

3. **Create the environment file and application key:**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure the database in `.env`:**

   Create a MySQL database (for example, `inventory_db`), then update the connection settings:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inventory_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Run migrations and seed demo data:**

   ```bash
   php artisan migrate:fresh --seed
   ```

   This creates the `categories`, `products`, and `stock_movements` tables and seeds demo data: two categories, a laptop and a pen product, and stock-in/stock-out movements (including a deliberately low-stock item so the dashboard alert is visible).

6. **Start the Vite development server** in one terminal:

   ```bash
   npm run dev
   ```

7. **Start the Laravel development server** in another terminal:

   ```bash
   php artisan serve
   ```

   Open [http://localhost:8000](http://localhost:8000) to use the application.

---

## Testing

The project uses [Pest PHP](https://pestphp.com/). Run the entire suite with:

```bash
php artisan test
```

Tests use the `RefreshDatabase` trait and an in-memory SQLite database configured in `phpunit.xml`, so they run quickly and do not touch your development data.

The feature suite in `tests/Feature/InventoryTest.php` covers the critical business rules:

- **Negative stock prevention** — an outgoing movement larger than the available quantity throws a `ValidationException` and leaves stock unchanged.
- **Category hierarchy** — nested paths render, names are unique within each parent, and self/descendant parenting is rejected.
- **Category deletion guard** — deleting a category tree is blocked by active or recycled products anywhere in the branch.
- **Descendant filtering** — filtering by a parent category includes products assigned to any sub-category.
- **Initial quantity rule** — products created through `ProductService` always start at quantity `0`.
- **Stock-in correctness** — a valid incoming movement increases the product quantity and writes exactly one history record.

These are the rules most likely to cause real inventory problems, which is why they are tested at the service level rather than only through the UI.

---

## Project Structure

```
app/
├── Enums/StockMovementType.php      # in / out movement types
├── Models/                          # Category, Product, StockMovement
└── Services/                        # Business logic and transactions
    ├── CategoryService.php
    ├── DashboardService.php
    ├── ProductService.php
    └── StockMovementService.php

database/
├── migrations/                      # categories, products, stock_movements
└── seeders/DatabaseSeeder.php       # demo categories, products and movements

resources/views/
├── layouts/app.blade.php            # sidebar layout
└── pages/                           # Livewire 4 single-file components
    ├── ⚡dashboard.blade.php
    ├── ⚡manage-categories.blade.php
    ├── ⚡manage-products.blade.php
    ├── ⚡manage-stock.blade.php
    └── ⚡stock-history.blade.php

tests/Feature/InventoryTest.php      # business-rule coverage
```

---

## License

This project is open-source software licensed under the [MIT License](https://opensource.org/licenses/MIT).
