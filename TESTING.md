# WP CareHub Testing Guide

This document explains how to run tests for the WP CareHub plugin.

## Full PHPUnit Testing Setup

### Prerequisites

1. Install dev dependencies (PHPUnit is provided in `vendor/bin`):
   ```bash
   composer install
   ```

### Option 1: Using this Local site's MySQL

`./run-tests.sh` reads `wp-config.php` from the Local site that contains the plugin (currently demosite2) and connects through that site's MySQL socket.

1. Start the site in Local, then run:
   ```bash
   ./run-tests.sh
   ```

   This script will:
   - Create a test database in that site's MySQL
   - Install the WordPress test suite (library version matches `wp-phpunit/wp-phpunit`)
   - Run all tests
   - Clean up the test database

### Option 2: Manual Setup

1. Create a test database:
   ```sql
    CREATE DATABASE wp_carehub_test;
   ```
2. Install WordPress test suite:
   ```bash
    ./bin/install-wp-tests.sh wp_carehub_test root localhost
   ```
3. Run tests:
   ```bash
    phpunit
   ```

## Test Coverage

Current tests cover:

- Plugin initialization
- Dashboard class instantiation
- Admin notes retrieval
- Date filtering (month vs 30 days)
- Filtering of manual logs vs other logs

## Adding New Tests

1. Create test files in the `tests/` directory
2. Name them `test-{classname}.php`
3. Extend `WP_UnitTestCase`
4. Use `test_` prefix for test methods

Example:

```php
public function test_some_functionality() {
    $result = some_function();
    $this->assertEquals('expected', $result);
}
```

## Manual Testing Checklist

- [ ] Check admin notes display correctly on dashboard
- [ ] Verify date filtering works (month vs 30 days)
- [ ] Test adding new admin notes via AJAX
- [ ] Verify only manual logs are shown (not plugin updates)
- [ ] Test with no admin notes present
- [ ] Test with different user roles
- [ ] Send a test summary email from top menu bar
- [ ] Verify plugin activation/deactivation

## Pre-commit Hook

The plugin includes a pre-commit hook that automatically runs tests before each commit:

### What it tests:

1. **PHP Syntax Check** - Validates all PHP files for syntax errors
2. **Simple Functional Tests** - Runs the basic plugin tests
3. **PHPUnit Tests** - Runs full unit tests if PHPUnit is available

### Setup:

The hook is automatically installed in `.git/hooks/pre-commit`. It will:

- Block commits if any tests fail
- Show detailed error messages
- Allow commits only when all tests pass

### Manual Testing:

You can also run the pre-commit tests manually:

```bash
./pre-commit-test.sh
```

### Bypass the Hook (Not Recommended):

If you need to bypass the hook temporarily:

```bash
git commit --no-verify -m "commit message"
```

## Troubleshooting

### Database Connection Issues

- Ensure Local is running
- Check database credentials in wp-config.php
- Verify MySQL is accessible

### PHPUnit Not Found

- Run `composer install` so `vendor/bin/phpunit` is available

### Test Database Issues

- Ensure MySQL user has CREATE DATABASE permissions
- Check if test database already exists and drop it manually

### WordPress Test Suite Issues

- Ensure wp-tests-config.php exists in tests directory
- Check file permissions
- Verify WordPress test files downloaded correctly
