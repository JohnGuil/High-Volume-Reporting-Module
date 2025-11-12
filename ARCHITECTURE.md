# Architecture Diagram - High-Volume Reporting Module

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                         HIGH-VOLUME REPORTING MODULE                         │
│                    Telecom CDR Processing & Report Generation                │
└─────────────────────────────────────────────────────────────────────────────┘

┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                            🎨 FRONTEND LAYER                                 ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

    ┌────────────────────────────────────────────────────────────────┐
    │                    🌐 React SPA (Vite)                         │
    │                    Port: 5173 → 80 (Nginx)                     │
    ├────────────────────────────────────────────────────────────────┤
    │  📊 Dashboard Page                                             │
    │    ├─ FilterForm (date, region, account, type, status)        │
    │    ├─ VirtualizedTable (infinite scroll, 10k+ rows)           │
    │    └─ Export Buttons (PDF, Excel)                             │
    │                                                                 │
    │  📋 Jobs Page                                                  │
    │    ├─ JobsList (user's exports)                               │
    │    ├─ JobStatusCard (progress bar, %)                         │
    │    └─ DownloadButton (signed URL)                             │
    │                                                                 │
    │  🔧 Admin Page                                                 │
    │    ├─ All Jobs Monitoring                                      │
    │    └─ System Stats (queue depth, avg time)                    │
    └────────────────────────────────────────────────────────────────┘
                                 │
                                 │ HTTP/REST API
                                 │ (Axios)
                                 ▼

┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                          🔀 REVERSE PROXY LAYER                              ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

    ┌────────────────────────────────────────────────────────────────┐
    │                       🔄 Nginx                                  │
    │                       Port: 80                                  │
    ├────────────────────────────────────────────────────────────────┤
    │  / → client:5173 (React dev server)                            │
    │  /api → api:8000 (Laravel Octane)                              │
    │  /storage/exports → internal (signed URLs)                     │
    └────────────────────────────────────────────────────────────────┘
                 │                              │
                 │ /api                         │ /
                 ▼                              ▼
    
┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                           🚀 APPLICATION LAYER                               ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

    ┌────────────────────────────────────────────────────────────────┐
    │              🎯 Laravel 12 + Octane (Swoole)                    │
    │              Port: 8000 | Workers: auto | Tasks: 8             │
    ├────────────────────────────────────────────────────────────────┤
    │  📡 API Controllers                                             │
    │    ├─ ReportController                                         │
    │    │   ├─ POST /api/reports/preview                           │
    │    │   ├─ POST /api/reports/exports                           │
    │    │   ├─ GET  /api/reports/exports/{uuid}                    │
    │    │   └─ GET  /api/reports/exports/{uuid}/download           │
    │    ├─ ReportPresetController (CRUD)                           │
    │    └─ AdminReportController (monitoring)                      │
    │                                                                 │
    │  🔧 Services                                                   │
    │    ├─ ReportQueryService (build queries, cursors)             │
    │    ├─ PdfGeneratorService (Browsershot)                       │
    │    ├─ ExcelGeneratorService (Maatwebsite)                     │
    │    ├─ FilterService (validation, parsing)                     │
    │    └─ SignedUrlService (temporary download URLs)              │
    │                                                                 │
    │  📦 Models                                                      │
    │    ├─ Record (CDR with scopes)                                │
    │    ├─ Region, Account, CallType (dimensions)                  │
    │    ├─ ReportJob (progress tracking)                           │
    │    ├─ ReportPreset (saved filters)                            │
    │    └─ ReportAuditLog (audit trail)                            │
    └────────────────────────────────────────────────────────────────┘
                                 │
                                 │ Dispatch Jobs
                                 ▼

┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                            ⚙️ QUEUE LAYER                                    ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

    ┌────────────────────────────────────────────────────────────────┐
    │                    🔴 Redis Queue                               │
    │                    Port: 6379                                   │
    ├────────────────────────────────────────────────────────────────┤
    │  Queue: high (2 workers)                                       │
    │    └─ Preview jobs, fast operations                           │
    │                                                                 │
    │  Queue: exports (4 workers)                                    │
    │    ├─ GeneratePdfReportJob                                    │
    │    │   ├─ Chunks: 2,000 rows/section                          │
    │    │   ├─ Browsershot (Chromium)                              │
    │    │   ├─ TOC generation                                       │
    │    │   ├─ Headers/footers, page breaks                        │
    │    │   └─ Progress callbacks                                   │
    │    │                                                            │
    │    └─ GenerateExcelReportJob                                  │
    │        ├─ Chunks: 5,000 rows/sheet                            │
    │        ├─ Streaming writer                                     │
    │        ├─ Multiple sheets (Summary, Detail)                   │
    │        └─ Progress callbacks                                   │
    │                                                                 │
    │  Queue: default (2 workers)                                    │
    │    └─ General background jobs                                 │
    └────────────────────────────────────────────────────────────────┘
                                 │
                                 │ Read/Write Data
                                 ▼

┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                           💾 DATA LAYER                                      ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

    ┌────────────────────────────────────────────────────────────────┐
    │              🐘 PostgreSQL 15 (Partitioned)                     │
    │              Port: 5432 | DB: reporting_db                     │
    ├────────────────────────────────────────────────────────────────┤
    │  📊 Fact Table (Partitioned)                                   │
    │    └─ records                                                  │
    │        ├─ records_2024_01 ... records_2024_12                 │
    │        └─ records_2025_01 ... records_2025_12                 │
    │        Total: 24 monthly partitions                            │
    │        Capacity: 10M+ rows                                     │
    │        Indexes: 5 strategic indexes                            │
    │                                                                 │
    │  🔍 Dimension Tables                                           │
    │    ├─ regions (17 Philippine regions)                         │
    │    ├─ accounts (10,000 customer accounts)                     │
    │    └─ call_types (8 telecom service types)                    │
    │                                                                 │
    │  ⚡ Materialized Views (Pre-aggregated)                        │
    │    ├─ records_daily_region                                    │
    │    │   └─ Daily summaries by region, type, direction, status  │
    │    └─ records_account_summary                                 │
    │        └─ Per-account daily summaries                          │
    │                                                                 │
    │  📋 Report Management                                          │
    │    ├─ report_jobs (async export tracking)                     │
    │    │   └─ uuid, status, progress, total_rows, processed_rows  │
    │    ├─ report_presets (saved filters)                          │
    │    └─ report_audit_logs (complete audit trail)                │
    │                                                                 │
    │  👥 Users & Auth                                               │
    │    └─ users, sessions, password_reset_tokens                  │
    └────────────────────────────────────────────────────────────────┘

    ┌────────────────────────────────────────────────────────────────┐
    │                   💾 File Storage                               │
    ├────────────────────────────────────────────────────────────────┤
    │  storage/app/exports/                                          │
    │    ├─ {uuid}.pdf (generated PDFs)                             │
    │    └─ {uuid}.xlsx (generated Excel files)                     │
    │                                                                 │
    │  Served via Nginx with signed URLs (short TTL)                │
    └────────────────────────────────────────────────────────────────┘

┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                        📧 NOTIFICATION LAYER                                 ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

    ┌────────────────────────────────────────────────────────────────┐
    │                 📬 Mailhog (Dev Email)                          │
    │                 Port: 1025 (SMTP) | 8025 (Web UI)              │
    ├────────────────────────────────────────────────────────────────┤
    │  ReportReadyNotification                                       │
    │    ├─ Sent when export completes                              │
    │    ├─ Contains download link (signed URL)                     │
    │    └─ File size, generation time                              │
    │                                                                 │
    │  Frontend: react-hot-toast                                     │
    │    ├─ Success: "Export completed!"                            │
    │    └─ Error: "Export failed: {message}"                       │
    └────────────────────────────────────────────────────────────────┘


┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                          📊 DATA FLOW EXAMPLES                               ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

  1️⃣  PREVIEW REPORT (Fast - < 500ms)
  ─────────────────────────────────────
  User → FilterForm → POST /api/reports/preview
    → ReportController::preview()
    → ReportQueryService::buildQuery()
    → Cursor/Limit 100 rows
    → RecordResource::collection()
    → JSON response (first page)
    → VirtualizedTable renders

  2️⃣  EXPORT REPORT (Async - 2-5 minutes)
  ────────────────────────────────────────
  User → Export Button → POST /api/reports/exports
    → ReportController::export()
    → Create ReportJob (status: queued)
    → Dispatch GeneratePdfReportJob
    → Return {uuid, status: "queued"}
    → Frontend polls GET /api/reports/exports/{uuid}
    
  Background Worker:
    → Pick up GeneratePdfReportJob
    → Update status: "running"
    → Build query (10M rows)
    → Chunk into sections (2,000 rows each)
    → For each section:
        ├─ Render HTML view
        ├─ Browsershot → PDF
        └─ Update progress (processed_rows++)
    → Concatenate PDF sections
    → Save to storage/app/exports/{uuid}.pdf
    → Update status: "completed"
    → Send email notification
    
  User:
    → Poll shows "completed"
    → Click download button
    → GET /api/reports/exports/{uuid}/download
    → Verify signed URL
    → Nginx serves file (X-Accel-Redirect)

  3️⃣  MATERIALIZED VIEW REFRESH (Daily CRON)
  ──────────────────────────────────────────────
  CRON → php artisan schedule:run
    → RefreshMaterializedViewsJob
    → REFRESH MATERIALIZED VIEW CONCURRENTLY records_daily_region
    → REFRESH MATERIALIZED VIEW CONCURRENTLY records_account_summary
    → Summary queries now lightning fast (<100ms)


┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                         🎯 PERFORMANCE CHARACTERISTICS                       ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

  📊 Database Performance
  ───────────────────────
  • Partition Pruning:     Scans only relevant monthly partitions
  • Index Scans:           B-tree indexes for time-range, region, account
  • Materialized Views:    Pre-aggregated summaries (refreshed daily)
  • Cursor Pagination:     Memory-efficient (no OFFSET/LIMIT issues)

  ⚡ Query Performance (10M rows)
  ──────────────────────────────
  • Count query:           < 200ms (index-only scan)
  • First page (100 rows): < 500ms @ p95 (20 VUs)
  • Aggregation:           < 1s (from materialized views)
  • Full scan:             Never! Always filtered by date/region

  🚀 Application Performance
  ──────────────────────────
  • Octane Throughput:     100+ req/s for previews
  • Memory per Worker:     < 256MB (enforced)
  • Task Workers:          8 for CPU-heavy PDF rendering
  • Queue Throughput:      4 concurrent exports

  📄 Export Performance
  ─────────────────────
  • 1,000-page PDF:        2-5 minutes
  • 1M-row Excel:          3-7 minutes
  • Progress Updates:      Every 5,000 rows
  • Chunk Size:            Adaptive (5k-50k)

  🎨 Frontend Performance
  ───────────────────────
  • Virtual Scrolling:     Render only visible rows (60fps)
  • Infinite Scroll:       Lazy load next page
  • Polling Interval:      3 seconds for job status
  • Bundle Size:           < 500KB gzipped


┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                            🔒 SECURITY FEATURES                              ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

  ✅ Authentication:       Session-based (HttpOnly, Secure, SameSite)
  ✅ Authorization:        Policy-based (users can only access own reports)
  ✅ CSRF Protection:      Laravel CSRF tokens
  ✅ Rate Limiting:        Max 5 concurrent exports per user
  ✅ Input Validation:     Form Requests, SQL injection prevention
  ✅ Signed URLs:          Time-limited download links (1 hour TTL)
  ✅ Audit Logging:        Complete trail (who, what, when)
  ✅ File Isolation:       Storage segregated, internal Nginx serving


┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                         📦 TECHNOLOGY STACK SUMMARY                          ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛

  Backend:              Frontend:              Infrastructure:
  ─────────            ──────────             ────────────────
  • Laravel 12         • React 18             • Docker Compose
  • PHP 8.2            • Vite 5               • PostgreSQL 15
  • Octane (Swoole)    • TailwindCSS          • Redis 7
  • Spatie Browsershot • React Virtual        • Nginx (Alpine)
  • Maatwebsite Excel  • Zustand              • Mailhog
  • Laravel Horizon    • React Hook Form      • Chromium
  • PostgreSQL Driver  • React Hot Toast      
  • Redis (Predis)     • Axios                

  Total Services: 7 containers
  Total Code Files: ~85 (25 complete, 60 remaining)
  Total Documentation: 2,000+ lines across 6 files
```

---

## Legend

- ✅ = Complete and tested
- ⏳ = To be implemented
- 🎯 = Critical path
- 📊 = Data layer
- 🚀 = Application layer
- 🔄 = Background processing
- 🎨 = User interface
- 🔒 = Security feature

---

**Architecture designed for**: 10M+ rows, 1,000+ page reports, 20+ concurrent users
**Author**: John Kelly Guillermo | **Course**: IAS2
