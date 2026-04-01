# ZFF Calculator Makefile

# Default target
.DEFAULT_GOAL := help

# Variables
PHP_SERVER_PORT := 8080
PROJECT_NAME := ZFF Calculator

# Help target
help: ## Show this help message
	@echo "$(PROJECT_NAME) - Available Commands:"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

# Server management
start: ## Start the PHP development server
	@echo "Starting $(PROJECT_NAME) server on port $(PHP_SERVER_PORT)..."
	@php -S localhost:$(PHP_SERVER_PORT) > /dev/null 2>&1 &
	@echo "Server started at http://localhost:$(PHP_SERVER_PORT)"

stop: ## Stop the PHP development server
	@echo "Stopping PHP development server..."
	@pkill -f "php -S localhost:$(PHP_SERVER_PORT)" || echo "No server running"

restart: stop start ## Restart the PHP development server

status: ## Check if server is running
	@if pgrep -f "php -S localhost:$(PHP_SERVER_PORT)" > /dev/null; then \
		echo "Server is running on http://localhost:$(PHP_SERVER_PORT)"; \
	else \
		echo "Server is not running"; \
	fi

# Currency related targets
currency: ## Show currency conversion options
	@echo "Currency Conversion Options:"
	@echo "  make dollar_to_pkr AMOUNT=100  - Convert USD to PKR"
	@echo "  make pkr_to_dollar AMOUNT=100  - Convert PKR to USD"
	@echo "  make update_rates              - Update exchange rates"

dollar_to_pkr: ## Convert USD to PKR (usage: make dollar_to_pkr AMOUNT=100)
	@if [ -z "$(AMOUNT)" ]; then \
		echo "Usage: make dollar_to_pkr AMOUNT=100"; \
		exit 1; \
	fi
	@echo "Converting $(AMOUNT) USD to PKR..."
	@php -r "\$$rate = 278.50; \$$amount = $(AMOUNT); \$$converted = \$$amount * \$$rate; echo 'USD $(AMOUNT) = PKR ' . number_format(\$$converted, 0) . PHP_EOL;"

pkr_to_dollar: ## Convert PKR to USD (usage: make pkr_to_dollar AMOUNT=1000)
	@if [ -z "$(AMOUNT)" ]; then \
		echo "Usage: make pkr_to_dollar AMOUNT=1000"; \
		exit 1; \
	fi
	@echo "Converting $(AMOUNT) PKR to USD..."
	@php -r "\$$rate = 0.00359; \$$amount = $(AMOUNT); \$$converted = \$$amount * \$$rate; echo 'PKR $(AMOUNT) = USD ' . number_format(\$$converted, 0) . PHP_EOL;"

update_rates: ## Update currency exchange rates
	@echo "Fetching latest USD/PKR exchange rates..."
	@curl -s "https://api.exchangerate-api.com/v4/latest/USD" | php -r "\$$json = json_decode(file_get_contents('php://stdin'), true); echo 'Current USD to PKR rate: ' . \$$json['rates']['PKR'] . PHP_EOL;" || echo "Failed to fetch rates. Using default rate: 278.50"

# Development targets
install: ## Install project dependencies
	@echo "Installing dependencies..."
	@composer install
	@echo "Dependencies installed successfully"

clean: ## Clean temporary files
	@echo "Cleaning temporary files..."
	@find . -name "*.tmp" -delete
	@find . -name "*.log" -delete
	@echo "Cleanup completed"

backup: ## Create backup of the project
	@echo "Creating backup..."
	@tar -czf "calculator_backup_$$(date +%Y%m%d_%H%M%S).tar.gz" --exclude='vendor' --exclude='*.tar.gz' .
	@echo "Backup created successfully"

# Database targets
db_status: ## Check database connection
	@echo "Checking database connection..."
	@php -r "try { \$$conn = new mysqli('localhost', 'root', 'Admin123!!!', 'cal_db'); echo 'Database connection: OK' . PHP_EOL; } catch(Exception \$$e) { echo 'Database connection: FAILED - ' . \$$e->getMessage() . PHP_EOL; }"

# Testing
test: ## Run basic tests
	@echo "Running basic tests..."
	@php -l index.php && echo "✓ index.php syntax OK"
	@php -l views/login.php && echo "✓ login.php syntax OK"
	@php -l views/dashboard.php && echo "✓ dashboard.php syntax OK"
	@php -l views/CreateEntry.php && echo "✓ CreateEntry.php syntax OK"
	@php -l views/Reports.php && echo "✓ Reports.php syntax OK"
	@echo "All tests passed!"

.PHONY: help start stop restart status currency dollar_to_pkr pkr_to_dollar update_rates install clean backup db_status test
