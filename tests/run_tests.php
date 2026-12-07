<?php
/**
 * Tests for search, listings, rental requests and the dual-review system.
 * They use a temporary SQLite database, so MySQL is not needed.
 *
 *   php tests/run_tests.php
 */

putenv('DB_DRIVER=sqlite');
putenv('SQLITE_PATH=' . sys_get_temp_dir() . '/tolet_test_' . getmypid() . '.sqlite');
require_once __DIR__ . '/../database/seed.php';

$passed = 0;
$failed = 0;

function check(string $name, callable $test): void
{
    global $passed, $failed;
    try {
        $test();
        $passed++;
        echo "  ✓ $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  ✗ $name\n      " . $e->getMessage() . "\n";
    }
}

function assert_true($condition, string $message = 'Assertion failed'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assert_throws(callable $fn, string $contains): void
{
    try {
        $fn();
    } catch (RuleError $e) {
        assert_true(str_contains($e->getMessage(), $contains),
            "Expected error containing \"$contains\", got \"{$e->getMessage()}\"");
        return;
    }
    throw new RuntimeException("Expected an error containing \"$contains\"");
}

function user(string $email): array
{
    return row('SELECT * FROM users WHERE email = ?', [$email]);
}

function listing_titled(string $title): array
{
    return row('SELECT * FROM listings WHERE title = ?', [$title]);
}

seed_database();
echo "DIU To-Let tests\n";

check('search returns only active listings', function () {
    $result = search_listings([]);
    assert_true($result['total'] === (int) value('SELECT COUNT(*) FROM listings WHERE is_active = 1'));
});

check('filters by rent and gender together', function () {
    $items = search_listings(['max_rent' => '3500', 'gender' => 'FEMALE'])['items'];
    assert_true(count($items) > 0, 'Expected at least one result');
    foreach ($items as $l) {
        assert_true($l['monthly_rent'] <= 3500, 'Rent above the maximum');
        assert_true($l['gender_preference'] !== 'MALE', 'Male-only place shown to a female search');
    }
});

check('keyword search and sorting by rent', function () {
    $items = search_listings(['keyword' => 'savar'])['items'];
    assert_true(count($items) === 1 && str_contains($items[0]['title'], 'Savar'));
    $sorted = array_column(search_listings(['sort' => 'rent_asc'])['items'], 'monthly_rent');
    $copy = $sorted;
    sort($copy);
    assert_true($sorted === $copy, 'Results are not in ascending rent order');
});

check('search input cannot inject SQL', function () {
    $result = search_listings(['keyword' => "' OR 1=1 --", 'area' => "x' OR '1'='1"]);
    assert_true($result['total'] === 0);
});

check('listing validation reports each problem', function () {
    [, $errors] = validate_listing(['title' => '', 'monthly_rent' => '10']);
    foreach (['title', 'area', 'address', 'monthly_rent', 'description'] as $field) {
        assert_true(isset($errors[$field]), "Missing error for $field");
    }
});

check('owners can only manage their own listings', function () {
    $other = listing_titled('2-bedroom family flat in Savar');   // owned by Salma
    assert_throws(fn () => toggle_listing((int) $other['id'], user('owner@tolet.test')), 'your own listings');
});

check('only tenants can send requests, and only once', function () {
    $flat = listing_titled('2-bedroom family flat in Savar');
    assert_throws(fn () => request_rental((int) $flat['id'], user('owner@tolet.test')), 'Only tenant');
    request_rental((int) $flat['id'], user('fatin@tolet.test'), 'Interested');
    assert_throws(fn () => request_rental((int) $flat['id'], user('fatin@tolet.test')), 'already requested');
});

check('accepting uses a seat and closes a full listing', function () {
    $flat = listing_titled('2-bedroom family flat in Savar');
    $requestId = (int) value("SELECT id FROM rental_requests WHERE listing_id = ? AND status = 'PENDING'", [$flat['id']]);
    assert_throws(fn () => accept_request($requestId, user('owner@tolet.test')), "someone else's listing");
    accept_request($requestId, user('salma@tolet.test'));
    $after = listing_titled('2-bedroom family flat in Savar');
    assert_true((int) $after['available_seats'] === 0 && (int) $after['is_active'] === 0);
    assert_throws(fn () => accept_request($requestId, user('salma@tolet.test')), 'already been decided');
    assert_throws(fn () => toggle_listing((int) $after['id'], user('salma@tolet.test')), 'add available seats');
});

check('tenants can cancel only their own pending requests', function () {
    $requestId = (int) value("SELECT id FROM rental_requests WHERE status = 'PENDING' LIMIT 1");
    assert_throws(fn () => cancel_request($requestId, user('tenant@tolet.test')), 'your own requests');
    cancel_request($requestId, user('tasnim@tolet.test'));
    assert_true(value('SELECT status FROM rental_requests WHERE id = ?', [$requestId]) === 'CANCELLED');
});

check('reviews need an accepted rental and update the rating', function () {
    $studio = listing_titled('Furnished studio room in Uttara');
    $requestId = request_rental((int) $studio['id'], user('tasnim@tolet.test'), 'Hi');
    assert_throws(fn () => add_review($requestId, user('tasnim@tolet.test'), 5), 'only after a rental');
    accept_request($requestId, user('salma@tolet.test'));
    add_review($requestId, user('tasnim@tolet.test'), 4, 'Nice room');
    add_review($requestId, user('salma@tolet.test'), 5, 'Great tenant');
    $after = listing_titled('Furnished studio room in Uttara');
    assert_true((float) $after['average_rating'] === 4.0 && (int) $after['review_count'] === 1);
    assert_throws(fn () => add_review($requestId, user('tasnim@tolet.test'), 3), 'already reviewed');
    assert_throws(fn () => add_review($requestId, user('tenant@tolet.test'), 3), 'not part of this rental');
});

check('tenant rating averages owner reviews', function () {
    $rating = tenant_rating((int) user('tasnim@tolet.test')['id']);
    assert_true($rating === 5.0, "Expected 5.0, got " . var_export($rating, true));
    assert_true(tenant_rating((int) user('fatin@tolet.test')['id']) === 4.0);
});

check('registration validates and refuses admin sign-ups', function () {
    $errors = register_user(['name' => 'X', 'email' => 'tenant@tolet.test', 'password' => 'abc',
        'confirm' => 'abd', 'role' => 'admin']);
    foreach (['email', 'password', 'confirm', 'role'] as $field) {
        assert_true(isset($errors[$field]), "Missing error for $field");
    }
    assert_true(register_user(['name' => 'New Owner', 'email' => 'new@tolet.test', 'password' => 'secret1',
        'confirm' => 'secret1', 'role' => 'owner']) === []);
    assert_true(password_verify('secret1', user('new@tolet.test')['password_hash']));
});

@unlink(getenv('SQLITE_PATH'));
echo "\n$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
