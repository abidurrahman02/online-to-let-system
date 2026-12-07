-- Same schema for SQLite (quick testing without MySQL)

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    phone TEXT NULL,
    role TEXT NOT NULL DEFAULT 'tenant' CHECK (role IN ('tenant', 'owner', 'admin')),
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS listings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id INTEGER NOT NULL REFERENCES users(id),
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    listing_type TEXT NOT NULL CHECK (listing_type IN ('ROOM', 'FLAT', 'SEAT')),
    area TEXT NOT NULL,
    address TEXT NOT NULL,
    monthly_rent INTEGER NOT NULL,
    available_seats INTEGER NOT NULL DEFAULT 1,
    distance_km REAL NOT NULL DEFAULT 1.0,
    gender_preference TEXT NOT NULL DEFAULT 'ANY',
    furnished INTEGER NOT NULL DEFAULT 0,
    wifi INTEGER NOT NULL DEFAULT 0,
    meal_included INTEGER NOT NULL DEFAULT 0,
    attached_bath INTEGER NOT NULL DEFAULT 0,
    available_from TEXT NOT NULL,
    image_url TEXT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    average_rating REAL NULL,
    review_count INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS rental_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    listing_id INTEGER NOT NULL REFERENCES listings(id),
    tenant_id INTEGER NOT NULL REFERENCES users(id),
    message TEXT NULL,
    status TEXT NOT NULL DEFAULT 'PENDING',
    created_at TEXT NOT NULL,
    decided_at TEXT NULL
);

CREATE TABLE IF NOT EXISTS reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_id INTEGER NOT NULL REFERENCES rental_requests(id),
    listing_id INTEGER NOT NULL REFERENCES listings(id),
    review_type TEXT NOT NULL,
    reviewer_id INTEGER NOT NULL REFERENCES users(id),
    reviewee_id INTEGER NOT NULL REFERENCES users(id),
    rating INTEGER NOT NULL,
    comment TEXT NULL,
    created_at TEXT NOT NULL,
    UNIQUE (request_id, review_type)
)
