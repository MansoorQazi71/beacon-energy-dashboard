# 📊 DataDash — Laravel API Dashboard

A polished Laravel 11 dashboard that pulls **currency exchange rates** and **weather data** from free third-party APIs, stores everything in **MySQL**, and visualises it with beautiful **Chart.js** charts in Blade templates.

---

## 🗂 Project Structure

```
app/
├── Console/
│   ├── Kernel.php                        ← Scheduler (currency daily, weather every 30min)
│   └── Commands/
│       ├── FetchCurrencyRates.php         ← php artisan fetch:currency
│       └── FetchWeatherData.php           ← php artisan fetch:weather
├── Http/Controllers/
│   ├── DashboardController.php
│   ├── CurrencyController.php
│   └── WeatherController.php
├── Models/
│   ├── CurrencyRate.php
│   └── WeatherData.php
└── Services/
    ├── CurrencyService.php               ← ExchangeRate-API integration
    └── WeatherService.php                ← OpenWeatherMap integration

database/migrations/
├── ..._create_currency_rates_table.php
└── ..._create_weather_data_table.php

resources/views/
├── layouts/app.blade.php                 ← Main layout with sidebar + Chart.js
├── dashboard.blade.php                   ← Overview: rates + weather + trend chart
├── currency/index.blade.php              ← Currency deep-dive with pair selector
└── weather/index.blade.php              ← Weather with tabbed charts per city

routes/web.php
config/services.php                       ← API keys config
.env.example                              ← All required env vars
```

---

## 🚀 Quick Start

### 1 · Install Laravel & dependencies

```bash
composer create-project laravel/laravel datadash
cd datadash

# Copy the project files into this directory (overwrite the generated stubs)
```

Or clone this repo and run:

```bash
composer install
```

### 2 · Create MySQL database

```sql
CREATE DATABASE datadash CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3 · Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```env
DB_DATABASE=datadash
DB_USERNAME=root
DB_PASSWORD=your_password

# Get free key from https://app.exchangerate-api.com (1500 req/month free)
EXCHANGE_RATE_API_KEY=your_key_here

# Get free key from https://openweathermap.org/api (60 req/min free)
OPENWEATHER_API_KEY=your_key_here

# Customize cities and currencies
WEATHER_CITIES=London,New York,Tokyo,Dubai,Karachi
BASE_CURRENCY=USD
TARGET_CURRENCIES=EUR,GBP,JPY,PKR,AED,CAD,AUD,CHF
```

### 4 · Run migrations

```bash
php artisan migrate
```

### 5 · Fetch initial data

```bash
php artisan fetch:currency   # Fetch today's exchange rates
php artisan fetch:weather    # Fetch current weather for all cities
```

### 6 · Start the server

```bash
php artisan serve
# → http://localhost:8000
```

---

## ⏰ Automated Scheduling

Add a single cron entry to fetch data automatically:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

This runs:
- **Currency rates** → once per day at 00:05
- **Weather data** → every 30 minutes

---

## 🔌 APIs Used

| API | Provider | Free tier | Used for |
|-----|----------|-----------|---------|
| ExchangeRate-API | exchangerate-api.com | 1,500 req/month | Daily currency rates |
| OpenWeatherMap | openweathermap.org | 60 req/min | Current weather per city |

---

## 📊 Pages

| Route | Description |
|-------|-------------|
| `/` | Overview: rates table, 30-day trend chart, city weather cards |
| `/currency` | Pair selector, historical line chart, all-rates table, stats |
| `/weather` | City selector, tabbed charts (temp/humidity/wind/all), city list |

---

## 🛢 Database Schema

### `currency_rates`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| base_currency | varchar(10) | e.g. `USD` |
| target_currency | varchar(10) | e.g. `EUR` |
| rate | decimal(18,6) | Exchange rate |
| rate_date | date | One record per day per pair |
| created_at, updated_at | timestamp | |

### `weather_data`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| city, country | varchar | |
| temperature, feels_like, temp_min, temp_max | decimal(5,2) | °C |
| humidity | int | % |
| pressure | int | hPa |
| wind_speed | decimal(6,2) | m/s |
| weather_main, weather_description | varchar | e.g. `Clear`, `clear sky` |
| lat, lon | decimal | Coordinates |
| recorded_at | timestamp | When fetched |

---

## 🛠 Tech Stack

- **Laravel 11** — PHP framework
- **MySQL** — Data storage
- **Chart.js 4** — Interactive charts (CDN, no build step)
- **ExchangeRate-API** — Free currency data
- **OpenWeatherMap** — Free weather data
- **Syne + DM Sans** — Google Fonts
