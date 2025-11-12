-- Enable extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_stat_statements";

-- Set timezone
SET timezone = 'UTC';

-- Optimize for bulk operations
ALTER DATABASE reporting_db SET random_page_cost = 1.1;
ALTER DATABASE reporting_db SET effective_cache_size = '1GB';
