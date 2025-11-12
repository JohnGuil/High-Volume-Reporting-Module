# High-Volume Reporting Module

A blazing-fast reporting system built with Laravel 12, React, PostgreSQL, and Octane (Swoole) designed to process tens of millions of rows and generate large-scale reports.

## 🚀 Features

- **High-Performance Processing**: Process 10M+ rows with Octane (Swoole)
- **Massive Report Generation**: Generate 1,000+ page PDFs and 1M+ row Excel files
- **Async Job Processing**: Queue-based architecture with progress tracking
- **Multiple Report Types**: Detail, Summary, Top-N, Per-Entity reports
- **Real-time Progress**: Live job status updates and notifications
- **Telecom CDR Domain**: Call Detail Records with regions, accounts, and types
- **Virtualized UI**: React with infinite scroll for massive datasets
- **Security**: RBAC, signed URLs, audit logs, rate limiting

## 📋 Tech Stack

- **Backend**: Laravel 12, PHP 8.2, Octane (Swoole)
- **Frontend**: React 18, Vite, TailwindCSS
- **Database**: PostgreSQL 15 (with partitioning)
- **Cache/Queue**: Redis 7
- **PDF**: Spatie Browsershot (Headless Chrome)
- **Excel**: Maatwebsite Laravel Excel (streaming)
- **Infrastructure**: Docker Compose

## 🏗️ Architecture

### Services
- `api` - Laravel 12 + Octane (Swoole) on port 8000
- `web` - Nginx reverse proxy on port 80
- `client` - React dev server on port 5173
- `db` - PostgreSQL 15 on port 5432
- `redis` - Redis 7 on port 6379
- `worker` - Queue workers (high, exports, default)
- `mailhog` - Dev email on port 8025

### Database Design (Telecom CDR)
- **facts**: `records` table (partitioned by month) - 10M+ rows
- **dimensions**: `accounts`, `regions`, `types` (lookup tables)
- **reporting**: `records_daily_region` (materialized view)
- **jobs**: `report_jobs` with progress tracking

### Performance Features
- Table partitioning by `occurred_at` (monthly)
- Strategic indexes: `(occurred_at DESC)`, `(region_id, occurred_at)`
- Cursor-based pagination (memory efficient)
- Chunked streaming (10k-50k rows/chunk)
- Materialized views for aggregations
- Redis caching and rate limiting

## 🚦 Getting Started

### Prerequisites
- Docker & Docker Compose
- Git
- 8GB+ RAM recommended

### Installation

1. **Clone the repository**
```bash
git clone <repository-url>
cd High-Volume_reporting-module
```

2. **Setup Laravel Backend**
```bash
# Create Laravel project
composer create-project laravel/laravel:^12.0 backend
cd backend

# Install required packages
composer require laravel/octane
composer require spatie/browsershot
composer require maatwebsite/excel
composer require laravel/horizon
composer require spatie/laravel-permission

# Install Node dependencies for Puppeteer
npm install puppeteer

cd ..
```

3. **Setup React Frontend**
```bash
# Create Vite React project
npm create vite@latest client -- --template react
cd client

# Install dependencies
npm install
npm install -D tailwindcss postcss autoprefixer
npm install @tanstack/react-virtual react-hook-form zod @hookform/resolvers
npm install axios react-router-dom zustand react-hot-toast

# Initialize Tailwind
npx tailwindcss init -p

cd ..
```

4. **Configure Environment**
```bash
# Copy environment files
cp .env.example backend/.env
cp client/.env.example client/.env

# Generate app key (after starting containers)
docker-compose exec api php artisan key:generate
```

5. **Start Docker Containers**
```bash
docker-compose up -d --build
```

6. **Run Migrations & Seeders**
```bash
# Run migrations
docker-compose exec api php artisan migrate

# Seed 10M records (takes time - run in background)
docker-compose exec -d api php artisan db:seed --class=RecordsSeeder
```

7. **Access Services**
- **Frontend**: http://localhost (Nginx reverse proxy)
- **React Dev**: http://localhost:5173
- **API**: http://localhost:8000
- **Mailhog**: http://localhost:8025
- **Horizon**: http://localhost:8000/horizon

## 📊 Data Scale

The system is designed and tested with:
- **10 million** records in the `records` table
- **1,000+ page** PDF reports
- **1M+ row** Excel exports
- **p95 < 500ms** for preview queries (first page)
- **20 VUs** concurrent load testing

## 🔧 Configuration

### Octane (Swoole) Tuning
```env
SWOOLE_WORKERS=auto
SWOOLE_TASK_WORKERS=8
SWOOLE_MAX_REQUEST=10000
```

### Queue Configuration
- `high` queue: Preview/fast operations
- `exports` queue: PDF/Excel generation
- `default` queue: General background jobs

### Memory Limits
- Worker process: 256MB max
- Chunk size: 10k-50k rows adaptive
- Backpressure: 5 concurrent exports per user

## 📚 API Endpoints

### Reports
- `POST /api/reports/preview` - Get first page preview
- `POST /api/reports/exports` - Queue export job
- `GET /api/reports/exports/{id}` - Get job status & download
- `GET /api/reports/presets` - List saved filters
- `POST /api/reports/presets` - Save filter preset

### Admin
- `GET /api/admin/exports` - Monitor all jobs
- `GET /api/admin/stats` - System statistics

## 🧪 Testing

### Unit & Feature Tests
```bash
docker-compose exec api php artisan test
```

### Load Testing (k6)
```bash
# Install k6
brew install k6

# Run load tests
k6 run tests/load/preview-test.js
k6 run tests/load/export-test.js
```

### Performance Targets
- Preview queries: p95 < 500ms @ 20 VUs
- Export jobs: Complete 1,000-page PDF in < 5 minutes
- Memory: < 256MB per worker process
- Concurrency: Handle 5 concurrent exports

## 📁 Project Structure

```
High-Volume_reporting-module/
├── backend/                 # Laravel 12 application
│   ├── app/
│   │   ├── Models/         # Eloquent models
│   │   ├── Jobs/           # Queue jobs (Import, Export)
│   │   ├── Services/       # Report services
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   └── Middleware/
│   │   └── Policies/       # Authorization
│   ├── database/
│   │   ├── migrations/     # Schema migrations
│   │   ├── factories/      # Model factories
│   │   └── seeders/        # Data seeders
│   ├── routes/
│   └── tests/
├── client/                  # React application
│   ├── src/
│   │   ├── components/     # React components
│   │   ├── pages/          # Page components
│   │   ├── hooks/          # Custom hooks
│   │   ├── services/       # API services
│   │   └── store/          # State management
│   └── public/
├── docker/                  # Docker configuration
│   ├── api/
│   ├── client/
│   ├── nginx/
│   └── postgres/
├── docker-compose.yml
└── README.md
```

## 🔒 Security

- Session-based authentication (HttpOnly, Secure, SameSite)
- CSRF protection
- Role-based access control (RBAC)
- Signed download URLs (short TTL)
- Rate limiting per user/endpoint
- Input validation & sanitization
- Audit logs for report generation

## 🐛 Troubleshooting

### Container Issues
```bash
# View logs
docker-compose logs -f api
docker-compose logs -f worker

# Restart services
docker-compose restart api worker
```

### Queue Issues
```bash
# Clear failed jobs
docker-compose exec api php artisan queue:flush

# Restart Horizon
docker-compose exec api php artisan horizon:terminate
```

### Database Performance
```bash
# Analyze tables
docker-compose exec db psql -U reporting_user -d reporting_db -c "ANALYZE records;"

# Check index usage
docker-compose exec db psql -U reporting_user -d reporting_db -c "SELECT * FROM pg_stat_user_indexes WHERE schemaname = 'public';"
```

## 📈 Performance Optimization

### Database
- Partition pruning for time-range queries
- Partial indexes for filtered scans
- Materialized views for heavy aggregations
- Connection pooling (PgBouncer optional)

### Application
- Octane request caching
- Redis query result caching
- Lazy loading relationships
- Generator/cursor pagination

### Export Jobs
- Chunked rendering (PDF sections)
- Streaming writers (Excel)
- Task worker offloading (Swoole)
- Progress checkpointing

## 📝 License

This is an individual academic project for demonstration purposes.

## 👤 Author

John Kelly Guillermo
IAS2 - High-Volume Reporting Module

## 🙏 Acknowledgments

- Laravel Octane team
- Spatie open-source packages
- React Virtual team
- PostgreSQL community
