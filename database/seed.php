<?php
/**
 * Creates the tables and loads demo data.
 *
 *   php database/seed.php            create tables, add demo data if the database is empty
 *   php database/seed.php --reset    delete everything first (SQLite only)
 *
 * In the browser, open install.php instead.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

function seed_database(bool $reset = false): string
{
    global $config;
    if ($reset && $config['db_driver'] === 'sqlite' && file_exists($config['sqlite_path'])) {
        unlink($config['sqlite_path']);
    }
    install_schema();
    if (value('SELECT COUNT(*) FROM users') > 0) {
        return 'The database already has data. Nothing was changed.';
    }

    db()->beginTransaction();
    create_user('Site Admin', 'admin@tolet.test', 'admin123', 'admin', '+8801711000001');
    $karim = create_user('Abdul Karim', 'owner@tolet.test', 'owner123', 'owner', '+8801711234567');
    $salma = create_user('Salma Begum', 'salma@tolet.test', 'owner123', 'owner', '+8801819876543');
    $abidur = create_user('Abidur Rahman', 'tenant@tolet.test', 'tenant123', 'tenant', '+8801632000000');
    $tasnim = create_user('Tasnim Ahmed', 'tasnim@tolet.test', 'tenant123', 'tenant', '+8801700000002');
    $fatin = create_user('Fatin Israk', 'fatin@tolet.test', 'tenant123', 'tenant', '+8801700000003');
    $users = [$karim => 'owner', $salma => 'owner', $abidur => 'tenant', $tasnim => 'tenant', $fatin => 'tenant'];

    $daysAgo = 0;
    $listing = function (int $owner, string $title, string $type, string $area, string $address, int $rent,
                         int $seats, float $km, string $gender, array $features, string $description) use (&$daysAgo) {
        return insert('listings', [
            'owner_id' => $owner, 'title' => $title, 'description' => $description,
            'listing_type' => $type, 'area' => $area, 'address' => $address, 'monthly_rent' => $rent,
            'available_seats' => $seats, 'distance_km' => $km, 'gender_preference' => $gender,
            'furnished' => in_array('furnished', $features, true) ? 1 : 0,
            'wifi' => in_array('wifi', $features, true) ? 1 : 0,
            'meal_included' => in_array('meal', $features, true) ? 1 : 0,
            'attached_bath' => in_array('bath', $features, true) ? 1 : 0,
            'available_from' => date('Y-m-d', strtotime('+7 days')),
            'created_at' => date('Y-m-d H:i:s', strtotime('-' . ($daysAgo++) . ' days')),
        ]);
    };

    $seat = $listing($karim, 'Seat in a shared room near DIU gate', 'SEAT', 'Daffodil Smart City',
        'Road 3, near DIU main gate, Ashulia', 2800, 3, 0.4, 'MALE', ['furnished', 'wifi', 'meal'],
        'Bright room shared by three students. Five-minute walk to campus, meals twice a day, '
        . '24-hour water and a generator for load-shedding.');
    $room = $listing($karim, 'Single room with balcony in Khagan', 'ROOM', 'Khagan',
        'House 21, Khagan Bazar Road', 5500, 1, 1.2, 'ANY', ['furnished', 'wifi', 'bath'],
        'Quiet single room with an attached bathroom and a small balcony. Ideal for final-year '
        . 'students who need space to study.');
    $listing($salma, "Girls' mess with meals — 2 seats free", 'SEAT', 'Ashulia', 'Baipayl, Ashulia',
        3200, 2, 2.5, 'FEMALE', ['furnished', 'wifi', 'meal'],
        'Safe and clean mess for female students with a resident caretaker, CCTV at the gate and '
        . 'three meals a day.');
    $listing($salma, '2-bedroom family flat in Savar', 'FLAT', 'Savar', 'Bank Town, Savar', 14000, 1, 6.0,
        'ANY', ['bath'], 'Spacious two-bedroom flat with a drawing-dining room, two bathrooms and a '
        . 'kitchen. Good for a group of four students or a small family.');
    $birulia = $listing($karim, 'Budget seat in Birulia', 'SEAT', 'Birulia', 'Birulia Bus Stand Road', 2200,
        4, 3.1, 'MALE', ['wifi'], 'Affordable seat in a four-person room. Shared kitchen, Wi-Fi included, '
        . 'easy bus access to campus.');
    $listing($salma, 'Furnished studio room in Uttara', 'ROOM', 'Uttara', 'Sector 10, Uttara', 9000, 1, 12.0,
        'FEMALE', ['furnished', 'wifi', 'bath'], 'Fully furnished studio-style room with an attached bath in '
        . 'a secure building with a lift. Good for students who commute by university bus.');

    $user = fn (int $id) => ['id' => $id, 'role' => $users[$id]];
    $accepted = function (int $listingId, int $tenant, string $message) use ($user) {
        $requestId = request_rental($listingId, $user($tenant), $message);
        accept_request($requestId, $user((int) value('SELECT owner_id FROM listings WHERE id = ?', [$listingId])));
        return $requestId;
    };

    db()->commit(); // accept_request() opens its own transaction

    $r1 = $accepted($seat, $abidur, "Hi, I'm a CSE student. Is a seat available from next month?");
    add_review($r1, $user($abidur), 5, 'Very close to campus and the meals are good. Owner is helpful.');
    add_review($r1, $user($karim), 5, 'Paid rent on time and kept the room clean.');
    $r2 = $accepted($seat, $tasnim, 'Looking for a seat for this semester.');
    add_review($r2, $user($tasnim), 4, 'Good location, but the Wi-Fi is slow in the evening.');
    $r3 = $accepted($room, $fatin, 'Can I visit the room this weekend?');
    add_review($r3, $user($fatin), 4, 'Quiet room, perfect for studying.');
    add_review($r3, $user($karim), 4, 'Friendly tenant.');
    request_rental($birulia, $user($tasnim), 'Is the seat still available?');

    return 'Demo data loaded: 6 users, 6 listings, 4 rental requests and 5 reviews.';
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    echo seed_database(in_array('--reset', $argv, true)), PHP_EOL;
}
