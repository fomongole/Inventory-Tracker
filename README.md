<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

# Simple Inventory Tracker

A clean, lightweight, and responsive web application built to help businesses track products, categories, and stock movements without relying on messy spreadsheets.

## Tech Stack
- **Framework:** Laravel 13
- **Frontend:** Livewire 4, Blade, Tailwind CSS
- **Database:** MySQL
- **Testing:** Pest PHP

## Architecture Highlights
This project strictly follows **Clean Architecture** and **Separation of Concerns**. 
- **Service Layer:** All business logic (validation rules, DB transactions) is kept out of the UI and contained within `app/Services/`.
- **Livewire Components:** Serve as thin "Controllers", handling only UI state and delegating logic to the Services.
- **Enums:** Used for strict type-safety for stock movement types (`in`, `out`).
- **Database Integrity:** Uses `DB::transaction` to ensure stock quantities and history logs are updated atomically. Prevents negative stock via strict validation.

## Core Features
- **Dashboard:** Displays total products, categories, and total stock. Visually highlights products running low on stock.
- **Category Management:** Full CRUD. Prevents deletion if a category has active products.
- **Product Management:** Full CRUD with unique SKU enforcement. Live search and category filtering. Initial product quantity is locked to `0` to enforce proper stock intake.
- **Stock Management:** Record "Stock In" (receiving) and "Stock Out" (removal).
- **Stock History:** Immutable log of every stock movement, featuring a side-by-side view of `previous_quantity` and `new_quantity`.

## Local Installation

1. **Clone the repository:**
   ```bash
   git clone https://github.com/fomongole/Inventory-Tracker
   cd inventory-tracker