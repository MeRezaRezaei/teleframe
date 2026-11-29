# Testing Standards for PHP/Laravel Applications - Industry Research

**Research Date:** 2026-10-20
**Sources:** Laravel 13.x/12.x/8.x Testing Documentation, Infection PHP Mutation Testing, DEV Community articles, Laracasts, Laravel Octane, Pest PHP

---

## Executive Summary

This research documents industry-standard testing practices for PHP/Laravel applications with focus on:
- Test speed optimization
- Mutation testing as quality gate
- Test organization and architecture
- CI/CD integration

---

## 1. Testing Philosophy & Organization

### 1.1 Test Pyramid for Laravel (Laravel 13.x/12.x)

**Principle:** Most tests should be **feature tests** (integration), not unit tests.

> "Generally, most of your tests should be feature tests. These types of tests provide the most confidence that your system as a whole is functioning as intended." — Laravel 8.x/12.x/13.x docs

**Structure:**
```
tests/
├── Feature/     # Integration tests (bootstrapped Laravel)
├── Unit/        # Isolated unit tests (no framework boot)
└── Pest.php     # Pest configuration (if using Pest)
```

### 1.2 Test Types & When to Use

| Type | Bootstraps Laravel? | Use For |
|------|---------------------|---------|
| **Feature** | Yes | HTTP endpoints, database interactions, full flows |
| **Unit** | No (`#[UnitTest]` attribute) | Pure logic, value objects, services without DI |
| **Browser** | Yes + Dusk | E2E, JavaScript interactions |

---

## 2. Test Speed Optimization

### 2.1 Parallel Testing (Laravel 13.x/12.x/8.x)

**Built-in Support:**
```bash
# Install paratest for parallel execution
composer require --dev brianium/paratest

# Run in parallel (uses all CPU cores by default)
php artisan test --parallel

# Custom process count
php artisan test --parallel --processes=4

# Recreate databases per process (avoid conflicts)
php artisan test --parallel --recreate-databases
```

**Key Points:**
- Laravel auto-creates/migrates test DB per process (`your_db_test_1`, `your_db_test_2`, ...)
- Each process gets unique `ParallelTesting::token()` suffix
- Test databases suffixed with process token

### 2.2 Profiling Slow Tests

```bash
# Show 10 slowest tests
php artisan test --profile
```

**Use this to identify and fix bottlenecks.**

### 2.3 Unit Tests Without Bootstrapping (Laravel 13.x+)

```php
<?php
use Illuminate\Foundation\Testing\Attributes\UnitTest;
use Tests\TestCase;

class LocationServiceTest extends TestCase
{
    #[UnitTest]
    public function test_get_state_returns_state_from_abbreviation(): void
    {
        // Runs WITHOUT booting Laravel application
    }
}
```

**Benefit:** Orders of magnitude faster for pure logic tests.

### 2.4 Pest PHP for Faster Test Writing

```bash
# Create Pest test
php artisan make:test UserTest --pest

# Run with Pest (faster, better syntax)
vendor/bin/pest
vendor/bin/pest --parallel
```

**Pest Benefits:**
- Cleaner syntax (`test('name', fn() => ...)`)
- Built-in parallel support
- Better error messages
- Watch mode: `vendor/bin/pest --watch`

---

## 3. Mutation Testing with Infection (Quality Gate)

### 3.1 Why Mutation Testing?

> "Line coverage only proves a line was executed. Infection changes the code under test and reports the mutations your test suite fails to catch." — Infection PHP

**The Coverage Lie:**
- 95% code coverage ≠ 95% bug detection
- Tests can execute code without asserting results
- Infection showed MSI of 40% with 65% coverage in one case
- After strengthening assertions: MSI 85%, production bugs dropped significantly

### 3.2 Key Metrics

| Metric | Formula | Meaning |
|--------|---------|---------|
| **MSI** | `(Killed + TimedOut + Error) / Total` | Overall mutation score |
| **Mutation Code Coverage** | `(Total - NotCovered) / Total` | Similar to line coverage |
| **Covered Code MSI** | `Defeated / Covered` | Test quality WHERE tests exist |

**Diagnosis:**
- Low MSI, High Covered MSI → Untested code (need more tests)
- High MSI + High Covered MSI → Healthy
- Low both → Weak assertions even where tests run

### 3.3 Infection Configuration for CI

**infection.json5:**
```json5
{
  "$schema": "vendor/infection/infection/resources/schema.json",
  "source": { "directories": ["src"] },
  "mutators": { "@default": true },
  "minMsi": 70,
  "minCoveredMsi": 85
}
```

**CI Command:**
```bash
vendor/bin/infection \
  --threads=max \
  --git-diff-lines \
  --git-diff-base=origin/main \
  --logger-github \
  --min-covered-msi=85
```

**Key Options:**
- `--threads=max` - Use all CPU cores
- `--git-diff-lines` - Mutate only changed lines (PR scope)
- `--git-diff-base=origin/main` - Diff against main branch
- `--min-covered-msi=85` - Gate on covered code quality
- `--coverage=build/coverage` - Reuse existing coverage report
- `--skip-initial-tests` - Reuse PHPUnit coverage report

### 3.4 Interpreting Results

**Escaped Mutants = Gaps:**
- `===` becomes `!==`, `<` becomes `>=` → untested branch
- `return true` becomes `return false` → unasserted return
- `+` becomes `-` → untested arithmetic

**Action:** Strengthen assertions for each escaped mutant.

### 3.5 Best Practices

1. **Focus on Covered Code MSI** - Only measures test quality for code you have tests for
2. **Use in CI with minimum thresholds** - `--min-covered-msi=85` prevents merging weak tests
3. **Increase threshold gradually** - Start low, raise as suite improves
4. **Focus on killing escaped mutants** in covered code first
5. **Run with `--threads=max`** for speed

### 3.6 Common Pitfalls

1. **Running without sufficient coverage** - Aim for 70%+ coverage first
2. **Risky tests** - Infection sees PHPUnit exit 0 for risky tests. Use `--fail-on-risky`
3. **Timeouts** - Some mutators cause infinite loops. Infection counts timeouts as killed by default

---

## 4. Database Testing Patterns

### 4.1 RefreshDatabase vs. Transaction Rollback

**RefreshDatabase (Default):**
- Migrates fresh database per test
- Slower but guaranteed isolation

**Transaction Rollback (Faster):**
```php
use Illuminate\Foundation\Testing\DatabaseTransactions;

class MyTest extends TestCase
{
    use DatabaseTransactions; // Rolls back after each test
}
```

### 4.2 Parallel Testing with Databases

Laravel automatically:
- Creates `your_db_test_1`, `your_db_test_2`, etc. per parallel process
- Migrates each database
- Suffixes with `ParallelTesting::token()`

**Requirement:** Configure primary database connection.

---

## 5. Test Organization & Naming

### 5.1 Naming Convention (Laravel/Pest)

```php
// Pest
test('user can register with valid data', function () { ... });
test('user cannot register with duplicate email', function () { ... });

// PHPUnit
public function test_user_can_register_with_valid_data(): void
public function test_user_cannot_register_with_duplicate_email(): void
```

**Pattern:** `test_<action>_<condition>_<expected_result>`

### 5.2 Data Providers for Multiple Cases

```php
#[DataProvider('registrationCases')]
public function test_registration_validation(array $data, bool $shouldPass): void
{
    // ...
}

public static function registrationCases(): array
{
    return [
        'valid' => [['email' => 'test@example.com', 'password' => 'secret'], true],
        'invalid_email' => [['email' => 'not-email', 'password' => 'secret'], false],
        'short_password' => [['email' => 'test@example.com', 'password' => '123'], false],
    ];
}
```

---

## 6. Test Speed Benchmarks & Targets

### 6.1 Target Metrics

| Metric | Target | Measurement |
|--------|--------|-------------|
| **Unit test suite** | < 5 seconds | `php artisan test --testsuite=Unit` |
| **Feature test suite** | < 60 seconds | `php artisan test --testsuite=Feature` |
| **Full suite (parallel)** | < 120 seconds | `php artisan test --parallel` |
| **Mutation testing (CI)** | < 10 minutes | `vendor/bin/infection --threads=max` |
| **Slowest single test** | < 2 seconds | `php artisan test --profile` |

### 6.2 Optimization Techniques

| Technique | Speedup | Effort |
|-----------|---------|--------|
| Parallel testing | 4-8x | Low (built-in) |
| Unit tests without boot | 10-100x | Medium (attributes) |
| Transaction rollback | 2-5x | Low (trait) |
| Pest parallel | 4-8x | Low (switch runner) |
| Mutation --git-diff-lines | 10-50x | Low (config) |

---

## 7. CI/CD Integration

### 7.1 GitHub Actions Example

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: pcov, pcntl
          coverage: pcov
      
      - name: Install dependencies
        run: composer install --prefer-dist --no-progress
      
      - name: Run tests (parallel)
        run: php artisan test --parallel --processes=4
      
      - name: Mutation testing
        run: |
          vendor/bin/infection \
            --threads=max \
            --git-diff-lines \
            --git-diff-base=origin/main \
            --logger-github \
            --min-covered-msi=85
```

### 7.2 Coverage Reporting

```bash
# Generate coverage (for Infection reuse)
XDEBUG_MODE=coverage php artisan test --coverage

# Or with pcov (faster)
pcov=1 php artisan test --coverage
```

---

## 8. Anti-Patterns to Avoid

| Anti-Pattern | Why Bad | Fix |
|--------------|---------|-----|
| `sleep()` in tests | Flaky, slow | Use polling with deadline |
| No assertions | Green but useless | Every test must assert |
| Testing implementation | Brittle, refactor breaks | Test behavior, not internals |
| Shared database state | Flaky, order-dependent | RefreshDatabase/Transactions |
| No parallel testing | Slow CI | Enable `--parallel` |
| Coverage as quality metric | Can be 100% with 0% MSI | Use Infection MSI |
| No mutation gate | Weak tests ship | Add `--min-covered-msi` |

---

## 9. Tools & Versions (2026 Standards)

| Tool | Version | Purpose |
|------|---------|---------|
| PHP | 8.3+ | Required for Infection |
| PHPUnit | 12.x / 11.x | Test runner |
| Pest | 3.x | Modern test syntax |
| Infection | 0.35+ | Mutation testing |
| pcov | 1.0+ | Fast coverage |
| paratest | 7.x | Parallel execution |
| Laravel | 12.x / 11.x | Framework |

---

## 10. Checklist for New Projects

- [ ] Pest or PHPUnit configured
- [ ] Parallel testing enabled (`--parallel`)
- [ ] Unit tests use `#[UnitTest]` attribute (no boot)
- [ ] Feature tests use `RefreshDatabase` or transactions
- [ ] Infection configured with `minCoveredMsi: 85`
- [ ] CI runs tests in parallel
- [ ] CI runs mutation gate on PRs (`--git-diff-lines`)
- [ ] `--profile` used to track slow tests
- [ ] Coverage report generated for Infection reuse
- [ ] Test naming convention documented
- [ ] Data providers used for parameterized tests

---

## Conclusion

The industry standard for PHP/Laravel testing in 2026 is:

1. **Pest + Parallel** for fast, readable tests
2. **Unit tests without boot** for pure logic speed
3. **Feature tests with transactions** for integration speed
4. **Infection mutation testing** with `--min-covered-msi=85` as quality gate
4. **CI runs both in parallel** with diff-scope mutation testing
5. **Coverage is a floor, MSI is the ceiling** - aim for 85%+ Covered MSI

The teleframe project should adopt these standards to ensure test suite quality and speed.

---

*Research compiled 2026-10-20 for teleframe project. Sources: Laravel 13.x/12.x/8.x docs, Infection PHP guide, DEV Community articles, Pest PHP docs, GitHub Infection issues.*