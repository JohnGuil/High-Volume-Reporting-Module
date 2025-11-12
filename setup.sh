#!/bin/bash

# High-Volume Reporting Module - Setup Script
# This script sets up the entire Laravel + React application

set -e

echo "========================================="
echo "High-Volume Reporting Module Setup"
echo "========================================="

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Step 1: Install Laravel Backend
echo -e "${YELLOW}Step 1: Setting up Laravel backend...${NC}"
cd backend

if [ ! -f "composer.json" ]; then
    echo -e "${RED}Error: composer.json not found. Please create Laravel project first.${NC}"
    echo "Run: composer create-project laravel/laravel:^12.0 backend"
    exit 1
fi

echo "Installing PHP dependencies..."
composer install

echo "Installing Node dependencies..."
npm install

# Copy .env file
if [ ! -f ".env" ]; then
    cp .env.example .env
    echo -e "${GREEN}.env file created${NC}"
fi

cd ..

# Step 2: Setup React Frontend
echo -e "${YELLOW}Step 2: Setting up React frontend...${NC}"
cd client

if [ ! -f "package.json" ]; then
    echo -e "${RED}Error: package.json not found. Please create React project first.${NC}"
    echo "Run: npm create vite@latest client -- --template react"
    exit 1
fi

echo "Installing frontend dependencies..."
npm install

# Copy .env file
if [ ! -f ".env" ]; then
    cp .env.example .env
    echo -e "${GREEN}.env file created${NC}"
fi

cd ..

# Step 3: Start Docker containers
echo -e "${YELLOW}Step 3: Starting Docker containers...${NC}"
docker-compose up -d db redis mailhog

echo "Waiting for PostgreSQL to be ready..."
sleep 10

# Step 4: Run migrations
echo -e "${YELLOW}Step 4: Running database migrations...${NC}"
docker-compose exec -T api php artisan migrate

# Step 5: Generate application key
echo -e "${YELLOW}Step 5: Generating application key...${NC}"
docker-compose exec -T api php artisan key:generate

# Step 6: Create storage link
echo -e "${YELLOW}Step 6: Creating storage link...${NC}"
docker-compose exec -T api php artisan storage:link

# Step 7: Seed dimension data
echo -e "${YELLOW}Step 7: Seeding dimension data (regions, accounts, call types)...${NC}"
docker-compose exec -T api php artisan db:seed --class=DimensionSeeder

echo -e "${GREEN}=========================================${NC}"
echo -e "${GREEN}Setup completed successfully!${NC}"
echo -e "${GREEN}=========================================${NC}"
echo ""
echo "Next steps:"
echo "1. Start all services: docker-compose up -d"
echo "2. Seed 10M records: docker-compose exec -d api php artisan db:seed --class=RecordsSeeder"
echo "   (This will take 30-60 minutes in the background)"
echo "3. Access the application:"
echo "   - Frontend: http://localhost"
echo "   - API: http://localhost:8000"
echo "   - Mailhog: http://localhost:8025"
echo "   - Horizon: http://localhost:8000/horizon"
echo ""
echo "Monitor seeding progress:"
echo "docker-compose exec db psql -U reporting_user -d reporting_db -c \"SELECT COUNT(*) FROM records;\""
