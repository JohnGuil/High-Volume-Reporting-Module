# Implementation Roadmap - High-Volume Reporting Module

## 🎯 Project Overview

A production-ready, high-performance reporting system capable of:
- Processing **10M+ rows** with blazing speed
- Generating **1,000+ page PDFs** and **1M+ row Excel** files
- Handling **20+ concurrent users** with p95 < 500ms
- Async job processing with real-time progress tracking
- Telecom CDR domain with realistic data distribution

---

## ✅ Completed (Phase 1 - Infrastructure & Schema)

### 1. Docker Infrastructure ✅
- [x] `docker-compose.yml` with 7 services (api, web, client, db, redis, worker, mailhog)
- [x] Dockerfile for Laravel API with PHP 8.2 + Swoole + Chromium
- [x] Dockerfile for React client with Node 20
- [x] Nginx reverse proxy configuration
- [x] PostgreSQL 15 with performance tuning
- [x] Redis for caching and queues
- [x] Mailhog for development emails

**Files Created:**
- `docker-compose.yml`
- `docker/api/Dockerfile`
- `docker/api/php.ini`
- `docker/api/octane.ini`
- `docker/client/Dockerfile`
- `docker/nginx/default.conf`
- `docker/postgres/init.sql`

### 2. Database Schema ✅
- [x] Partitioned `records` table (monthly partitions 2024-2025)
- [x] Dimension tables: `regions`, `accounts`, `call_types`
- [x] Report tables: `report_jobs`, `report_presets`, `report_audit_logs`
- [x] Materialized views: `records_daily_region`, `records_account_summary`
- [x] Strategic indexes for performance
- [x] Users and authentication tables

**Migrations Created:**
- `0001_01_01_000000_create_users_table.php`
- `2024_01_01_000001_create_dimension_tables.php`
- `2024_01_01_000002_create_records_partitioned_table.php`
- `2024_01_01_000003_create_materialized_views.php`
- `2024_01_01_000004_create_report_tables.php`

### 3. Eloquent Models ✅
- [x] `Record` model with scopes and relationships
- [x] `Region`, `Account`, `CallType` dimension models
- [x] `ReportJob` with progress tracking methods
- [x] `ReportPreset` for saved filters
- [x] `ReportAuditLog` for audit trail
- [x] `User` model with export limits

**Models Created:**
- `app/Models/Record.php`
- `app/Models/Region.php`
- `app/Models/Account.php`
- `app/Models/CallType.php`
- `app/Models/ReportJob.php`
- `app/Models/ReportPreset.php`
- `app/Models/ReportAuditLog.php`
- `app/Models/User.php`

### 4. Configuration Files ✅
- [x] `composer.json` with all required packages
- [x] `package.json` for Node dependencies
- [x] `.env.example` with all settings
- [x] `.gitignore` comprehensive rules
- [x] Setup scripts

---

## 📋 Remaining Work (Phases 2-5)

### Phase 2: Data Layer & Business Logic

#### 2.1 Factories & Seeders (Code Provided in SETUP_GUIDE.md)
```
backend/database/factories/
├── RegionFactory.php          ✅ Code provided
├── AccountFactory.php         ✅ Code provided
├── CallTypeFactory.php        ✅ Code provided
├── RecordFactory.php          ✅ Code provided
└── UserFactory.php            ⏳ Standard Laravel

backend/database/seeders/
├── DatabaseSeeder.php         ⏳ Create
├── DimensionSeeder.php        ✅ Code provided (regions, call types, 10k accounts)
└── RecordsSeeder.php          ✅ Code provided (10M records, optimized bulk insert)
```

**Action:** Copy code from SETUP_GUIDE.md sections to create these files.

#### 2.2 Service Classes (Need to Create)
```
backend/app/Services/
├── ReportQueryService.php     ⏳ Query builder with filters, pagination, cursors
├── PdfGeneratorService.php    ⏳ Browsershot PDF with chunking, TOC, headers
├── ExcelGeneratorService.php  ⏳ Streaming Excel with multiple sheets
├── FilterService.php          ⏳ Validate and apply filters
└── SignedUrlService.php       ⏳ Generate time-limited download URLs
```

**Key Responsibilities:**

**ReportQueryService:**
- Build Eloquent queries based on report type (detail, summary, top-n, per-entity)
- Apply filters: date range, region, account, status, call type
- Handle sorting and grouping
- Return LazyCollection/Cursor for memory efficiency
- Aggregate queries for summaries

**PdfGeneratorService:**
- Use Spatie Browsershot to render HTML → PDF
- Chunk large reports (e.g., 2000 rows per section)
- Generate Table of Contents for per-entity reports
- Add headers/footers with pagination
- Handle page breaks and repeat table headers
- Progress callbacks to update ReportJob

**ExcelGeneratorService:**
- Use Maatwebsite Excel with FromQuery + WithChunkReading
- Multiple sheets: Summary, Details, Charts (optional)
- Streaming writer to avoid memory issues
- Format cells: dates, numbers, currency
- Freeze panes and filters
- Progress callbacks

#### 2.3 Queue Jobs (Partial Code Provided)
```
backend/app/Jobs/
├── GeneratePdfReportJob.php   ✅ Code provided
├── GenerateExcelReportJob.php ✅ Code provided
└── RefreshMaterializedViewsJob.php ⏳ Scheduled CRON job
```

**Action:** Copy provided code, then create RefreshMaterializedViewsJob for scheduled view refreshes.

#### 2.4 Excel Export Classes
```
backend/app/Exports/
├── ReportExport.php           ⏳ Main export class (WithMultipleSheets)
├── DetailSheet.php            ⏳ FromQuery + WithChunkReading + WithHeadings
├── SummarySheet.php           ⏳ FromCollection + WithHeadings + WithStyles
└── ChartsSheet.php            ⏳ Optional: Embed charts
```

---

### Phase 3: API Layer

#### 3.1 Controllers
```
backend/app/Http/Controllers/
├── ReportController.php       ⏳ Preview, export creation, status check
├── ReportPresetController.php ⏳ CRUD for saved filters
├── AdminReportController.php  ⏳ Admin: monitor all jobs, stats
└── AuthController.php         ⏳ Simple session-based login/logout
```

**Key Endpoints:**

**ReportController:**
- `POST /api/reports/preview` - Get first page (server-side pagination)
- `POST /api/reports/exports` - Queue export job (PDF/Excel)
- `GET /api/reports/exports/{uuid}` - Get job status + download URL
- `GET /api/reports/exports` - List user's exports
- `DELETE /api/reports/exports/{uuid}` - Cancel/delete export

**ReportPresetController:**
- `GET /api/reports/presets` - List user's presets
- `POST /api/reports/presets` - Create preset
- `PUT /api/reports/presets/{id}` - Update preset
- `DELETE /api/reports/presets/{id}` - Delete preset

**AdminReportController:**
- `GET /api/admin/exports` - All jobs with filters
- `GET /api/admin/stats` - System stats (queue depth, avg time, etc.)

#### 3.2 Middleware
```
backend/app/Http/Middleware/
├── RateLimitExports.php       ⏳ Limit concurrent exports per user
├── ValidateReportFilters.php  ⏳ Validate filter input
└── AuditReportAccess.php      ⏳ Log all report actions
```

#### 3.3 Routes
```
backend/routes/
├── api.php                    ⏳ All API routes
└── web.php                    ⏳ SPA fallback
```

#### 3.4 Requests (Form Validation)
```
backend/app/Http/Requests/
├── PreviewReportRequest.php   ⏳ Validate preview filters
├── ExportReportRequest.php    ⏳ Validate export request
└── StorePresetRequest.php     ⏳ Validate preset data
```

#### 3.5 Resources (API Transformers)
```
backend/app/Http/Resources/
├── ReportJobResource.php      ⏳ Transform job for API response
├── RecordResource.php         ⏳ Transform record for preview
└── PresetResource.php         ⏳ Transform preset
```

---

### Phase 4: Frontend (React)

#### 4.1 Project Setup
```bash
cd client
npm create vite@latest . -- --template react
npm install axios react-router-dom zustand react-hot-toast
npm install @tanstack/react-virtual react-hook-form zod @hookform/resolvers
npm install -D tailwindcss postcss autoprefixer
npx tailwindcss init -p
```

#### 4.2 Folder Structure
```
client/src/
├── components/
│   ├── filters/
│   │   ├── FilterForm.jsx             ⏳ Main filter form
│   │   ├── DateRangePicker.jsx        ⏳ Date range selector
│   │   ├── RegionSelect.jsx           ⏳ Multi-select for regions
│   │   └── PresetSelector.jsx         ⏳ Load/save presets
│   ├── table/
│   │   ├── VirtualizedTable.jsx       ⏳ Infinite scroll table
│   │   └── TablePagination.jsx        ⏳ Server-side pagination
│   ├── jobs/
│   │   ├── JobStatusCard.jsx          ⏳ Single job status
│   │   ├── JobsList.jsx               ⏳ User's job list
│   │   ├── ProgressBar.jsx            ⏳ Animated progress
│   │   └── DownloadButton.jsx         ⏳ Signed URL download
│   └── layout/
│       ├── Navbar.jsx                 ⏳ Top navigation
│       ├── Sidebar.jsx                ⏳ Filter sidebar
│       └── Layout.jsx                 ⏳ Main layout wrapper
├── pages/
│   ├── Dashboard.jsx                  ⏳ Main reports page
│   ├── JobsPage.jsx                   ⏳ Job status center
│   ├── AdminPage.jsx                  ⏳ Admin monitoring
│   └── LoginPage.jsx                  ⏳ Simple login
├── services/
│   ├── api.js                         ⏳ Axios instance
│   ├── reportsApi.js                  ⏳ Report endpoints
│   ├── presetsApi.js                  ⏳ Preset endpoints
│   └── authApi.js                     ⏳ Auth endpoints
├── store/
│   ├── useAuthStore.js                ⏳ Zustand auth store
│   ├── useFiltersStore.js             ⏳ Filter state
│   └── useJobsStore.js                ⏳ Jobs polling state
├── hooks/
│   ├── useReportPreview.js            ⏳ Fetch preview data
│   ├── useJobStatus.js                ⏳ Poll job status
│   └── useInfiniteScroll.js           ⏳ Infinite scroll logic
├── utils/
│   ├── formatters.js                  ⏳ Date, number formatters
│   └── validators.js                  ⏳ Zod schemas
├── App.jsx                            ⏳ Router setup
├── main.jsx                           ⏳ Entry point
└── index.css                          ⏳ Tailwind imports
```

#### 4.3 Tailwind Config
```javascript
// client/tailwind.config.js
export default {
  content: ['./index.html', './src/**/*.{js,jsx}'],
  theme: {
    extend: {},
  },
  plugins: [],
}
```

#### 4.4 Vite Config
```javascript
// client/vite.config.js
import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  plugins: [react()],
  server: {
    host: '0.0.0.0',
    port: 5173,
    proxy: {
      '/api': {
        target: 'http://api:8000',
        changeOrigin: true,
      },
    },
  },
})
```

---

### Phase 5: Testing & Optimization

#### 5.1 Backend Tests
```
backend/tests/
├── Unit/
│   ├── ReportQueryServiceTest.php     ⏳ Test query building
│   ├── FilterServiceTest.php          ⏳ Test filter validation
│   └── PdfGeneratorServiceTest.php    ⏳ Test PDF generation
├── Feature/
│   ├── ReportApiTest.php              ⏳ Test API endpoints
│   ├── ExportJobTest.php              ⏳ Test job execution
│   └── AuthTest.php                   ⏳ Test authentication
└── Performance/
    └── ReportPerformanceTest.php      ⏳ Benchmark queries
```

#### 5.2 Load Testing (k6)
```
tests/load/
├── preview-test.js                    ⏳ 20 VUs hitting preview endpoint
├── export-test.js                     ⏳ 5 concurrent exports
└── helpers.js                         ⏳ Shared utilities
```

**Example k6 test:**
```javascript
import http from 'k6/http';
import { check, sleep } from 'k6';

export let options = {
  vus: 20,
  duration: '2m',
  thresholds: {
    'http_req_duration': ['p(95)<500'], // p95 < 500ms
  },
};

export default function () {
  let res = http.post('http://localhost/api/reports/preview', JSON.stringify({
    report_type: 'detail',
    filters: {
      date_from: '2024-01-01',
      date_to: '2024-12-31',
    },
  }), { headers: { 'Content-Type': 'application/json' } });
  
  check(res, {
    'status is 200': (r) => r.status === 200,
    'response time < 500ms': (r) => r.timings.duration < 500,
  });
  
  sleep(1);
}
```

#### 5.3 Performance Tuning
- [x] PostgreSQL: partitioning, indexes, materialized views ✅
- [ ] Octane: tune workers (auto), task-workers (8) ⏳
- [ ] Redis: query result caching (TTL 5min) ⏳
- [ ] Queues: separate high/exports/default, 2/4/2 workers ⏳
- [ ] Database: EXPLAIN ANALYZE slow queries, add missing indexes ⏳
- [ ] Frontend: React.memo, useCallback, virtualization ⏳

---

## 🚀 Quick Start Commands

### 1. Initial Setup (First Time)
```bash
# Navigate to project
cd /Users/johnkellyguillermo/IAS2/High-Volume_reporting-module

# Run setup script (will create Laravel & React if needed)
./setup.sh

# OR manually:

# Create Laravel 12
composer create-project laravel/laravel:^12.0 backend
cd backend
composer require laravel/octane spatie/browsershot maatwebsite/excel laravel/horizon spatie/laravel-permission
npm install puppeteer
cd ..

# Create React with Vite
npm create vite@latest client -- --template react
cd client
npm install axios react-router-dom zustand react-hot-toast @tanstack/react-virtual react-hook-form zod @hookform/resolvers
npm install -D tailwindcss postcss autoprefixer
npx tailwindcss init -p
cd ..

# Copy configuration files (they're already created in this project)
cp backend/.env.example backend/.env
cp client/.env.example client/.env
```

### 2. Start Services
```bash
# Start all containers
docker-compose up -d

# Check logs
docker-compose logs -f api
docker-compose logs -f worker

# Run migrations
docker-compose exec api php artisan migrate

# Generate app key
docker-compose exec api php artisan key:generate

# Seed dimensions (regions, accounts, call types)
docker-compose exec api php artisan db:seed --class=DimensionSeeder

# Seed 10M records (runs in background, takes 30-60 minutes)
docker-compose exec -d api php artisan db:seed --class=RecordsSeeder

# Monitor seeding progress
docker-compose exec db psql -U reporting_user -d reporting_db -c "SELECT COUNT(*) FROM records;"
```

### 3. Development
```bash
# Watch React
cd client && npm run dev

# Clear cache
docker-compose exec api php artisan cache:clear
docker-compose exec api php artisan config:clear

# Queue workers (if not running)
docker-compose exec api php artisan queue:work redis --queue=high,exports,default
```

### 4. Testing
```bash
# Run PHPUnit
docker-compose exec api php artisan test

# Run k6 load tests
k6 run tests/load/preview-test.js
k6 run tests/load/export-test.js
```

---

## 📊 Expected Performance Metrics

### Query Performance
- **Preview (first 100 rows)**: p95 < 500ms @ 20 VUs
- **Count query**: < 200ms for filtered scans
- **Aggregation queries**: < 1s with materialized views

### Export Performance
- **1,000-page PDF**: 2-5 minutes
- **1M row Excel**: 3-7 minutes
- **Memory per worker**: < 256MB

### Concurrency
- **Simultaneous exports**: 5 per user (configurable)
- **Total concurrent exports**: 20 (4 export workers)
- **API throughput**: 100+ req/s for previews

---

## 🎓 Key Learning Outcomes

1. **Laravel Octane (Swoole)**: High-performance PHP server
2. **Table Partitioning**: Handle 10M+ rows efficiently
3. **Materialized Views**: Pre-aggregate for fast summaries
4. **Queue Jobs**: Async processing with progress tracking
5. **PDF Generation**: Browsershot for complex layouts
6. **Excel Streaming**: Maatwebsite Excel with chunking
7. **React Virtualization**: Render millions of rows smoothly
8. **Load Testing**: k6 for performance validation
9. **Docker Orchestration**: Multi-service architecture
10. **Real-world CDR**: Telecom domain modeling

---

## 📝 Next Steps

1. **Copy factories & seeders** from SETUP_GUIDE.md
2. **Create service classes** (ReportQueryService, PdfGeneratorService, etc.)
3. **Build API controllers** and routes
4. **Implement React frontend** with virtualized tables
5. **Add authentication** (simple session-based)
6. **Write tests** (unit, feature, load)
7. **Optimize performance** based on k6 results
8. **Document** API endpoints and usage

---

## 🆘 Troubleshooting

### Seeding is slow
- Check PostgreSQL resources (increase shared_buffers)
- Reduce chunk size in RecordsSeeder (e.g., 5000 instead of 10000)
- Ensure indexes are created after seeding, not before

### Queue workers not processing
```bash
docker-compose logs -f worker
docker-compose exec api php artisan queue:failed
docker-compose exec api php artisan queue:retry all
```

### PDF generation fails
- Check Chromium is installed: `docker-compose exec api which chromium`
- Check Node is installed: `docker-compose exec api which node`
- Increase memory limit in php.ini

### Out of memory
- Reduce chunk size in exports
- Use cursors/lazy collections everywhere
- Check Octane worker restarts: SWOOLE_MAX_REQUEST=10000

---

## 📚 Resources

- **Laravel 12 Docs**: https://laravel.com/docs/12.x
- **Octane Docs**: https://laravel.com/docs/12.x/octane
- **Spatie Browsershot**: https://github.com/spatie/browsershot
- **Maatwebsite Excel**: https://docs.laravel-excel.com/
- **React Virtual**: https://tanstack.com/virtual/latest
- **k6 Load Testing**: https://k6.io/docs/

---

**Status**: Infrastructure complete, ready for Phase 2 implementation.
**Author**: John Kelly Guillermo
**Course**: IAS2 - High-Volume Reporting Module
