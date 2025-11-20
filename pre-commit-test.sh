#!/bin/bash
# Pre-commit test runner for WP CareHub

echo "🧪 Running WP CareHub pre-commit tests..."

# Get the plugin directory
PLUGIN_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PLUGIN_DIR"

# Check if we're in the plugin directory
if [ ! -f "wp-carehub.php" ]; then
    echo "❌ Error: Not in plugin root directory"
    exit 1
fi

# Run PHP CodeSniffer first
echo "🔍 Running PHP CodeSniffer..."
if command -v phpcs &> /dev/null; then
    phpcs --standard=WordPress --extensions=php . --ignore=vendor/,tests/,node_modules/ --report=summary > /tmp/phpcs-report.txt 2>&1
    phpcs_exit_code=$?
    
    if [ $phpcs_exit_code -ne 0 ]; then
        echo "❌ PHP CodeSniffer found issues:"
        cat /tmp/phpcs-report.txt
        echo ""
        echo "💡 To auto-fix many issues, run:"
        echo "   phpcbf --standard=WordPress --extensions=php . --ignore=vendor/,tests/,node_modules/"
        rm -f /tmp/phpcs-report.txt
        exit 1
    fi
    
    echo "✅ PHP CodeSniffer passed"
else
    echo "⚠️  PHP CodeSniffer not found, skipping code style checks"
    echo "Install PHP CodeSniffer: brew install php-code-sniffer"
fi

# Run PHP syntax check on all PHP files
echo "📝 Checking PHP syntax..."
find . -name "*.php" -not -path "./vendor/*" -not -path "./tests/*" -exec php -l {} \; > /tmp/syntax-check.txt 2>&1

if grep -q "Parse error\|Fatal error" /tmp/syntax-check.txt; then
    echo "❌ PHP syntax errors found:"
    cat /tmp/syntax-check.txt
    rm -f /tmp/syntax-check.txt /tmp/phpcs-report.txt
    exit 1
fi

echo "✅ PHP syntax OK"

# Run the simple test
echo "📋 Running simple functional tests..."
php simple-test.php > /tmp/wp-carehub-test.html 2>&1

# Check if simple tests passed
if ! grep -q "✓ PASSED" /tmp/wp-carehub-test.html; then
    echo "❌ Simple tests failed"
    echo "View full report: file:///tmp/wp-carehub-test.html"
    rm -f /tmp/syntax-check.txt /tmp/phpcs-report.txt /tmp/wp-carehub-test.html
    exit 1
fi

# Check if any tests failed
if grep -q "✗ FAILED\|✗ ERROR" /tmp/wp-carehub-test.html; then
    echo "❌ Some tests failed"
    echo "View full report: file:///tmp/wp-carehub-test.html"
    rm -f /tmp/syntax-check.txt /tmp/phpcs-report.txt /tmp/wp-carehub-test.html
    exit 1
fi

echo "✅ Simple tests passed"

# Check if PHPUnit is available and run full tests
if command -v phpunit &> /dev/null && [ -f "phpunit.xml" ]; then
    echo "🔬 Running PHPUnit tests..."
    if ! phpunit --no-coverage > /tmp/phpunit-output.txt 2>&1; then
        echo "❌ PHPUnit tests failed:"
        cat /tmp/phpunit-output.txt
        rm -f /tmp/syntax-check.txt /tmp/phpcs-report.txt /tmp/wp-carehub-test.html /tmp/phpunit-output.txt
        exit 1
    fi
    echo "✅ PHPUnit tests passed"
    rm -f /tmp/phpunit-output.txt
else
    echo "⚠️  PHPUnit not available, skipping unit tests"
fi

# Clean up
rm -f /tmp/syntax-check.txt /tmp/phpcs-report.txt /tmp/wp-carehub-test.html

echo "🎉 All tests passed! Ready to commit."
exit 0
