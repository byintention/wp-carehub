#!/bin/bash

# Simple test runner for WP CareHub
# This script sets up a test database in Local's MySQL and runs tests

echo "Setting up WP CareHub tests..."

# Get Local's database credentials from wp-config.php
DB_NAME=$(grep "DB_NAME" /Users/nick/Local\ Sites/demosite/app/public/wp-config.php | cut -d "'" -f 4)
DB_USER=$(grep "DB_USER" /Users/nick/Local\ Sites/demosite/app/public/wp-config.php | cut -d "'" -f 4)
DB_PASS=$(grep "DB_PASSWORD" /Users/nick/Local\ Sites/demosite/app/public/wp-config.php | cut -d "'" -f 4)
DB_HOST=$(grep "DB_HOST" /Users/nick/Local\ Sites/demosite/app/public/wp-config.php | cut -d "'" -f 4)

# Create test database
TEST_DB_NAME="${DB_NAME}_test"
echo "Creating test database: $TEST_DB_NAME"

mysql -u "$DB_USER" -p"$DB_PASS" -h "$DB_HOST" -e "DROP DATABASE IF EXISTS $TEST_DB_NAME;"
mysql -u "$DB_USER" -p"$DB_PASS" -h "$DB_HOST" -e "CREATE DATABASE $TEST_DB_NAME;"

# Install WordPress test suite
echo "Installing WordPress test suite..."
./bin/install-wp-tests.sh "$TEST_DB_NAME" "$DB_USER" "$DB_PASS" "$DB_HOST" latest true

# Check if PHPUnit is available
if ! command -v phpunit &> /dev/null; then
    echo "PHPUnit not found. Please install PHPUnit:"
    echo "  brew install phpunit"
    echo "  or: composer require --dev phpunit/phpunit"
    exit 1
fi

# Run tests
echo "Running tests..."
phpunit

# Clean up test database
echo "Cleaning up test database..."
mysql -u "$DB_USER" -p"$DB_PASS" -h "$DB_HOST" -e "DROP DATABASE IF EXISTS $TEST_DB_NAME;"

echo "Tests complete!"
