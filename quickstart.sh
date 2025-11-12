#!/bin/bash

# Quick Start Commands for High-Volume Reporting Module
# Run these commands in sequence to get your project running

echo "=================================================="
echo "High-Volume Reporting Module - Quick Start"
echo "=================================================="
echo ""

# Colors
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to run command with description
run_step() {
    echo -e "${BLUE}➜${NC} $1"
    echo -e "${YELLOW}Command: $2${NC}"
    eval $2
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}✓ Success${NC}"
    else
        echo -e "${RED}✗ Failed${NC}"
        exit 1
    fi
    echo ""
}

# Navigate to project directory
cd "$(dirname "$0")"

echo "Step 1: Prerequisites Check"
echo "----------------------------"
echo "Checking Docker..."
docker --version || { echo "Error: Docker not installed"; exit 1; }
docker-compose --version || { echo "Error: Docker Compose not installed"; exit 1; }
echo -e "${GREEN}✓ Docker is installed${NC}"
echo ""

echo "Step 2: Setup Laravel Backend"
echo "------------------------------"
if [ ! -d "backend/vendor" ]; then
    echo "Laravel not installed. Please run:"
    echo "  composer create-project laravel/laravel:^12.0 backend"
    echo "  cd backend"
    echo "  composer require laravel/octane spatie/browsershot maatwebsite/excel laravel/horizon spatie/laravel-permission"
    echo "  npm install puppeteer"
    echo "  cd .."
    exit 1
else
    echo -e "${GREEN}✓ Laravel backend found${NC}"
fi
echo ""

echo "Step 3: Setup React Frontend"
echo "-----------------------------"
if [ ! -d "client/node_modules" ]; then
    echo "React not installed. Please run:"
    echo "  npm create vite@latest client -- --template react"
    echo "  cd client"
    echo "  npm install"
    echo "  npm install axios react-router-dom zustand react-hot-toast @tanstack/react-virtual react-hook-form zod @hookform/resolvers"
    echo "  npm install -D tailwindcss postcss autoprefixer"
    echo "  npx tailwindcss init -p"
    echo "  cd .."
    exit 1
else
    echo -e "${GREEN}✓ React frontend found${NC}"
fi
echo ""

echo "Step 4: Start Docker Services"
echo "------------------------------"
run_step "Starting PostgreSQL, Redis, and Mailhog" "docker-compose up -d db redis mailhog"

echo "Waiting for PostgreSQL to be ready..."
sleep 10
echo -e "${GREEN}✓ Services started${NC}"
echo ""

echo "Step 5: Start Laravel API"
echo "--------------------------"
run_step "Starting Laravel API with Octane" "docker-compose up -d api"

echo "Waiting for API to be ready..."
sleep 5
echo ""

echo "Step 6: Setup Database"
echo "----------------------"
run_step "Generating application key" "docker-compose exec -T api php artisan key:generate"
run_step "Running migrations" "docker-compose exec -T api php artisan migrate"
run_step "Creating storage link" "docker-compose exec -T api php artisan storage:link"
echo ""

echo "Step 7: Seed Dimension Data"
echo "----------------------------"
echo "This will create:"
echo "  - 17 Philippine regions"
echo "  - 8 call types (voice, SMS, data)"
echo "  - 10,000 accounts"
echo "  - 1 test user"
echo ""
run_step "Seeding dimension data" "docker-compose exec -T api php artisan db:seed --class=DimensionSeeder"

echo "Step 8: Start Queue Worker"
echo "--------------------------"
run_step "Starting queue worker" "docker-compose up -d worker"

echo "Step 9: Start Frontend"
echo "----------------------"
run_step "Starting React development server" "docker-compose up -d client"

echo "Step 10: Start Nginx"
echo "--------------------"
run_step "Starting Nginx reverse proxy" "docker-compose up -d web"

echo ""
echo "=================================================="
echo -e "${GREEN}✓ Setup Complete!${NC}"
echo "=================================================="
echo ""
echo "Access your services:"
echo "  Frontend:  http://localhost"
echo "  API:       http://localhost:8000"
echo "  Mailhog:   http://localhost:8025"
echo "  Database:  localhost:5432"
echo ""
echo "Database credentials:"
echo "  Host:     db (or localhost from host machine)"
echo "  Port:     5432"
echo "  Database: reporting_db"
echo "  User:     reporting_user"
echo "  Password: reporting_pass"
echo ""
echo "Test user credentials:"
echo "  Email:    test@reporting.local"
echo "  Password: password"
echo ""
echo "Next Steps:"
echo ""
echo "1. Seed 10 million records (runs in background, takes 30-60 min):"
echo "   docker-compose exec -d api php artisan db:seed --class=RecordsSeeder"
echo ""
echo "2. Monitor seeding progress:"
echo "   watch -n 5 'docker-compose exec db psql -U reporting_user -d reporting_db -c \"SELECT COUNT(*) FROM records;\"'"
echo ""
echo "3. Check service status:"
echo "   docker-compose ps"
echo ""
echo "4. View logs:"
echo "   docker-compose logs -f api"
echo "   docker-compose logs -f worker"
echo ""
echo "5. Check database:"
echo "   docker-compose exec db psql -U reporting_user -d reporting_db"
echo ""
echo "Useful Commands:"
echo ""
echo "  Stop all services:    docker-compose down"
echo "  Restart services:     docker-compose restart"
echo "  View all logs:        docker-compose logs -f"
echo "  Clear Laravel cache:  docker-compose exec api php artisan cache:clear"
echo "  Run migrations:       docker-compose exec api php artisan migrate"
echo "  Run tests:            docker-compose exec api php artisan test"
echo ""
echo "Documentation:"
echo "  README.md                - Overview and getting started"
echo "  IMPLEMENTATION_ROADMAP.md - Detailed implementation guide"
echo "  SETUP_GUIDE.md           - Code snippets and examples"
echo "  PROJECT_STRUCTURE.md     - File organization"
echo "  SUMMARY.md               - What's complete and what's next"
echo ""
echo "Happy coding! 🚀"
