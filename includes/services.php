<?php
/**
 * Business rules for listings, rental requests and the dual-review system.
 * Pages call these functions, which keeps the rules in one place and testable.
 */

const AREAS = ['Ashulia', 'Birulia', 'Daffodil Smart City', 'Dhanmondi', 'Khagan', 'Mirpur', 'Savar', 'Uttara'];
const LISTING_TYPES = ['ROOM' => 'Single room', 'FLAT' => 'Full flat', 'SEAT' => 'Seat in shared room'];
const GENDER_PREFS = ['ANY' => 'Anyone', 'MALE' => 'Male only', 'FEMALE' => 'Female only'];
const PAGE_SIZE = 9;

class RuleError extends RuntimeException
{
}

// ------------------------------------------------------------------ users

function create_user(string $name, string $email, string $password, string $role, string $phone = ''): int
{
    return insert('users', [
        'name' => $name, 'email' => strtolower(trim($email)),
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'phone' => $phone ?: null, 'role' => $role, 'created_at' => now(),
    ]);
}

/** Returns an array of field => error message (empty when valid). */
function register_user(array $f): array
{
    $errors = [];
    $email = strtolower(trim($f['email'] ?? ''));
    if (trim($f['name'] ?? '') === '') $errors['name'] = 'Please enter your name';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address';
    if (($f['phone'] ?? '') !== '' && !preg_match('/^\+?[0-9 -]{7,20}$/', $f['phone'])) {
        $errors['phone'] = 'Enter a valid phone number';
    }
    if (strlen($f['password'] ?? '') < 6) $errors['password'] = 'Password must be at least 6 characters';
    if (($f['password'] ?? '') !== ($f['confirm'] ?? '')) $errors['confirm'] = 'Passwords do not match';
    $role = $f['role'] ?? 'tenant';
    if (!in_array($role, ['tenant', 'owner'], true)) $errors['role'] = 'Choose tenant or owner';
    if (!isset($errors['email']) && value('SELECT 1 FROM users WHERE email = ?', [$email])) {
        $errors['email'] = 'An account with this email already exists';
    }
    if (!$errors) {
        create_user(trim($f['name']), $email, $f['password'], $role, trim($f['phone'] ?? ''));
    }
    return $errors;
}

// ------------------------------------------------------------------ listings

const LISTING_SELECT = 'SELECT l.*, u.name AS owner_name, u.phone AS owner_phone
                        FROM listings l JOIN users u ON u.id = l.owner_id';

function listing_find(int $id): ?array
{
    return row(LISTING_SELECT . ' WHERE l.id = ?', [$id]);
}

/**
 * Search with filters, sorting and pagination.
 * Returns ['items' => [...], 'total' => n, 'page' => p, 'pages' => n].
 */
function search_listings(array $c, int $page = 1): array
{
    $where = ['l.is_active = 1'];
    $params = [];

    if (trim($c['keyword'] ?? '') !== '') {
        $like = '%' . strtolower(trim($c['keyword'])) . '%';
        $where[] = '(LOWER(l.title) LIKE ? OR LOWER(l.description) LIKE ? OR LOWER(l.address) LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    if (isset(LISTING_TYPES[$c['type'] ?? ''])) {
        $where[] = 'l.listing_type = ?';
        $params[] = $c['type'];
    }
    if (in_array($c['area'] ?? '', AREAS, true)) {
        $where[] = 'l.area = ?';
        $params[] = $c['area'];
    }
    if (($min = int_input($c['min_rent'] ?? null, 0)) !== null) {
        $where[] = 'l.monthly_rent >= ?';
        $params[] = $min;
    }
    if (($max = int_input($c['max_rent'] ?? null, 0)) !== null) {
        $where[] = 'l.monthly_rent <= ?';
        $params[] = $max;
    }
    if (in_array($c['gender'] ?? '', ['MALE', 'FEMALE'], true)) {
        $where[] = "l.gender_preference IN ('ANY', ?)";
        $params[] = $c['gender'];
    }
    if (is_numeric($c['max_distance'] ?? null)) {
        $where[] = 'l.distance_km <= ?';
        $params[] = (float) $c['max_distance'];
    }
    foreach (['furnished' => 'furnished', 'wifi' => 'wifi', 'meal' => 'meal_included'] as $key => $column) {
        if (!empty($c[$key])) {
            $where[] = "l.$column = 1";
        }
    }

    $order = match ($c['sort'] ?? 'newest') {
        'rent_asc' => 'l.monthly_rent ASC',
        'rent_desc' => 'l.monthly_rent DESC',
        'distance' => 'l.distance_km ASC',
        'rating' => 'CASE WHEN l.average_rating IS NULL THEN 1 ELSE 0 END, l.average_rating DESC',
        default => 'l.created_at DESC',
    };

    $whereSql = ' WHERE ' . implode(' AND ', $where);
    $total = (int) value('SELECT COUNT(*) FROM listings l' . $whereSql, $params);
    $pages = max(1, (int) ceil($total / PAGE_SIZE));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * PAGE_SIZE;
    $items = rows(LISTING_SELECT . $whereSql . " ORDER BY $order, l.id DESC LIMIT " . PAGE_SIZE . " OFFSET $offset",
        $params);

    return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

/** Validate listing form input. Returns [clean data, errors]. */
function validate_listing(array $f): array
{
    $errors = [];
    $data = [
        'title' => trim($f['title'] ?? ''),
        'description' => trim($f['description'] ?? ''),
        'listing_type' => $f['listing_type'] ?? '',
        'area' => $f['area'] ?? '',
        'address' => trim($f['address'] ?? ''),
        'monthly_rent' => int_input($f['monthly_rent'] ?? null, 500, 200000),
        'available_seats' => int_input($f['available_seats'] ?? null, 1, 20),
        'distance_km' => is_numeric($f['distance_km'] ?? null) ? round((float) $f['distance_km'], 1) : null,
        'gender_preference' => $f['gender_preference'] ?? 'ANY',
        'furnished' => empty($f['furnished']) ? 0 : 1,
        'wifi' => empty($f['wifi']) ? 0 : 1,
        'meal_included' => empty($f['meal_included']) ? 0 : 1,
        'attached_bath' => empty($f['attached_bath']) ? 0 : 1,
        'available_from' => $f['available_from'] ?? date('Y-m-d'),
        'image_url' => trim($f['image_url'] ?? '') ?: null,
    ];
    if ($data['title'] === '' || mb_strlen($data['title']) > 120) $errors['title'] = 'Please add a title (up to 120 characters)';
    if ($data['description'] === '') $errors['description'] = 'Please describe the place';
    if (!isset(LISTING_TYPES[$data['listing_type']])) $errors['listing_type'] = 'Choose a listing type';
    if (!in_array($data['area'], AREAS, true)) $errors['area'] = 'Choose an area';
    if ($data['address'] === '') $errors['address'] = 'Please add the address';
    if ($data['monthly_rent'] === null) $errors['monthly_rent'] = 'Rent must be between ৳500 and ৳200,000';
    if ($data['available_seats'] === null) $errors['available_seats'] = 'Between 1 and 20';
    if ($data['distance_km'] === null || $data['distance_km'] < 0) $errors['distance_km'] = 'Enter the distance in km';
    if (!isset(GENDER_PREFS[$data['gender_preference']])) $errors['gender_preference'] = 'Choose who it suits';
    if (!DateTime::createFromFormat('Y-m-d', $data['available_from'])) $errors['available_from'] = 'Pick a date';
    if ($data['image_url'] && !preg_match('#^https?://#i', $data['image_url'])) {
        $errors['image_url'] = 'Photo link must start with http:// or https://';
    }
    return [$data, $errors];
}

function create_listing(int $ownerId, array $data): int
{
    return insert('listings', $data + ['owner_id' => $ownerId, 'created_at' => now()]);
}

/** Load a listing the user may manage (its owner, or an admin). */
function owned_listing(int $id, array $user): array
{
    $listing = listing_find($id);
    if (!$listing) {
        throw new RuleError('Listing not found.');
    }
    if ((int) $listing['owner_id'] !== (int) $user['id'] && $user['role'] !== 'admin') {
        throw new RuleError('You can only manage your own listings.');
    }
    return $listing;
}

function update_listing(int $id, array $data, array $user): void
{
    owned_listing($id, $user);
    $sets = implode(', ', array_map(fn ($col) => "$col = ?", array_keys($data)));
    q("UPDATE listings SET $sets WHERE id = ?", [...array_values($data), $id]);
}

function toggle_listing(int $id, array $user): bool
{
    $listing = owned_listing($id, $user);
    $active = $listing['is_active'] ? 0 : 1;
    if ($active && $listing['available_seats'] < 1) {
        throw new RuleError('Edit the listing to add available seats before publishing it again.');
    }
    q('UPDATE listings SET is_active = ? WHERE id = ?', [$active, $id]);
    return (bool) $active;
}

// ------------------------------------------------------------------ rental requests

function request_find(int $id): ?array
{
    return row("SELECT r.*, l.owner_id, l.title AS listing_title FROM rental_requests r
                JOIN listings l ON l.id = r.listing_id WHERE r.id = ?", [$id]);
}

function request_rental(int $listingId, array $tenant, string $message = ''): int
{
    if ($tenant['role'] !== 'tenant') {
        throw new RuleError('Only tenant accounts can send rental requests.');
    }
    $listing = listing_find($listingId);
    if (!$listing || !$listing['is_active'] || $listing['available_seats'] < 1) {
        throw new RuleError('This place is no longer available.');
    }
    if (value("SELECT 1 FROM rental_requests WHERE listing_id = ? AND tenant_id = ?
               AND status IN ('PENDING', 'ACCEPTED')", [$listingId, $tenant['id']])) {
        throw new RuleError('You have already requested this place.');
    }
    return insert('rental_requests', ['listing_id' => $listingId, 'tenant_id' => $tenant['id'],
        'message' => mb_substr(trim($message), 0, 500) ?: null, 'created_at' => now()]);
}

function pending_request_for_owner(int $requestId, array $owner): array
{
    $request = request_find($requestId);
    if (!$request) {
        throw new RuleError('Request not found.');
    }
    if ((int) $request['owner_id'] !== (int) $owner['id']) {
        throw new RuleError("This request is for someone else's listing.");
    }
    if ($request['status'] !== 'PENDING') {
        throw new RuleError('This request has already been decided.');
    }
    return $request;
}

/** Owner accepts: one seat is taken, and the listing closes when it is full. */
function accept_request(int $requestId, array $owner): void
{
    db()->beginTransaction();
    try {
        $request = pending_request_for_owner($requestId, $owner);
        $seats = (int) value('SELECT available_seats FROM listings WHERE id = ?', [$request['listing_id']]);
        if ($seats < 1) {
            throw new RuleError('No seats are left in this listing.');
        }
        q('UPDATE listings SET available_seats = ?, is_active = ? WHERE id = ?',
            [$seats - 1, $seats - 1 > 0 ? 1 : 0, $request['listing_id']]);
        q("UPDATE rental_requests SET status = 'ACCEPTED', decided_at = ? WHERE id = ?", [now(), $requestId]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function reject_request(int $requestId, array $owner): void
{
    pending_request_for_owner($requestId, $owner);
    q("UPDATE rental_requests SET status = 'REJECTED', decided_at = ? WHERE id = ?", [now(), $requestId]);
}

function cancel_request(int $requestId, array $tenant): void
{
    $request = request_find($requestId);
    if (!$request || (int) $request['tenant_id'] !== (int) $tenant['id']) {
        throw new RuleError('You can only cancel your own requests.');
    }
    if ($request['status'] !== 'PENDING') {
        throw new RuleError('Only pending requests can be cancelled.');
    }
    q("UPDATE rental_requests SET status = 'CANCELLED', decided_at = ? WHERE id = ?", [now(), $requestId]);
}

// ------------------------------------------------------------------ dual reviews

function add_review(int $requestId, array $author, int $rating, string $comment = ''): void
{
    $request = request_find($requestId);
    if (!$request || $request['status'] !== 'ACCEPTED') {
        throw new RuleError('You can review only after a rental has been accepted.');
    }
    if ($rating < 1 || $rating > 5) {
        throw new RuleError('Rating must be between 1 and 5 stars.');
    }
    if ((int) $request['tenant_id'] === (int) $author['id']) {
        $type = 'TENANT_REVIEWS_LISTING';
        $reviewee = (int) $request['owner_id'];
    } elseif ((int) $request['owner_id'] === (int) $author['id']) {
        $type = 'OWNER_REVIEWS_TENANT';
        $reviewee = (int) $request['tenant_id'];
    } else {
        throw new RuleError('You were not part of this rental.');
    }
    if (has_reviewed($requestId, $type)) {
        throw new RuleError('You have already reviewed this rental.');
    }

    insert('reviews', ['request_id' => $requestId, 'listing_id' => $request['listing_id'],
        'review_type' => $type, 'reviewer_id' => $author['id'], 'reviewee_id' => $reviewee,
        'rating' => $rating, 'comment' => mb_substr(trim($comment), 0, 1000) ?: null, 'created_at' => now()]);

    if ($type === 'TENANT_REVIEWS_LISTING') {
        $stats = row("SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM reviews
                      WHERE listing_id = ? AND review_type = 'TENANT_REVIEWS_LISTING'", [$request['listing_id']]);
        q('UPDATE listings SET average_rating = ?, review_count = ? WHERE id = ?',
            [round((float) $stats['avg_rating'], 2), (int) $stats['total'], $request['listing_id']]);
    }
}

function has_reviewed(int $requestId, string $type): bool
{
    return (bool) value('SELECT 1 FROM reviews WHERE request_id = ? AND review_type = ?', [$requestId, $type]);
}

function tenant_rating(int $tenantId): ?float
{
    $avg = value("SELECT AVG(rating) FROM reviews WHERE reviewee_id = ? AND review_type = 'OWNER_REVIEWS_TENANT'",
        [$tenantId]);
    return $avg === null ? null : (float) $avg;
}

function listing_reviews(int $listingId): array
{
    return rows("SELECT r.*, u.name AS reviewer_name FROM reviews r JOIN users u ON u.id = r.reviewer_id
                 WHERE r.listing_id = ? AND r.review_type = 'TENANT_REVIEWS_LISTING'
                 ORDER BY r.created_at DESC", [$listingId]);
}

function reviews_about_tenant(int $tenantId): array
{
    return rows("SELECT r.*, u.name AS reviewer_name FROM reviews r JOIN users u ON u.id = r.reviewer_id
                 WHERE r.reviewee_id = ? AND r.review_type = 'OWNER_REVIEWS_TENANT'
                 ORDER BY r.created_at DESC", [$tenantId]);
}
