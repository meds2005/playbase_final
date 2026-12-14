PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY,
    username      TEXT NOT NULL UNIQUE,
    name          TEXT,
    email         TEXT NOT NULL UNIQUE,
    phone         TEXT NOT NULL,
    zip           TEXT NOT NULL,
    password_hash TEXT NOT NULL
);

CREATE TABLE products (
    id          INTEGER PRIMARY KEY,
    name        TEXT NOT NULL,
    description TEXT NOT NULL,
    genre       TEXT NOT NULL,
    platform    TEXT NOT NULL,
    price       REAL NOT NULL CHECK (price >= 0),
    image       TEXT
);

CREATE TABLE orders (
    id         INTEGER PRIMARY KEY,
    user_id    INTEGER,
    full_name  TEXT NOT NULL,
    email      TEXT NOT NULL,
    phone      TEXT NOT NULL,
    address    TEXT NOT NULL,
    zip        TEXT NOT NULL,
    total      REAL NOT NULL CHECK (total >= 0),
    order_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE order_items (
    id         INTEGER PRIMARY KEY,
    order_id   INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    price      REAL NOT NULL CHECK (price >= 0),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

INSERT INTO products (id, name, description, genre, platform, price, image) VALUES
(1, 'Elden Ring', 'A huge open fantasy world full of brutal bosses, hidden dungeons, and builds you put together yourself.', 'RPG', 'PC / PS5 / Xbox', 59.99, NULL),
(2, 'Baldur''s Gate 3', 'A party-based fantasy RPG where almost every choice, conversation, and dice roll changes the story.', 'RPG', 'PC / PS5 / Xbox', 59.99, NULL),
(3, 'The Legend of Zelda: Tears of the Kingdom', 'Explore Hyrule from the sky islands down to the depths, and build your own vehicles out of whatever you find.', 'Adventure', 'Switch', 69.99, NULL),
(4, 'Hollow Knight', 'A hand-drawn underground kingdom of bugs, with tight combat and a map that keeps opening up.', 'Adventure', 'PC / Switch', 14.99, NULL),
(5, 'Hades', 'Fight your way out of the underworld, die, and try again with new powers each time.', 'Action', 'PC / Switch', 24.99, NULL),
(6, 'Stardew Valley', 'Take over your grandfather''s old farm, grow crops, go fishing, and get to know the town.', 'Simulation', 'PC / Switch', 14.99, NULL),
(7, 'Celeste', 'Climb a mountain one tough screen at a time in a platformer with a story about anxiety and persistence.', 'Platformer', 'PC / Switch', 19.99, NULL),
(8, 'Forza Horizon 5', 'Open-world racing across Mexico, with hundreds of real cars, seasonal events, and races with friends.', 'Racing', 'PC / Xbox / PS5', 59.99, NULL),
(9, 'Resident Evil 4', 'The 2023 remake of the survival horror classic: rescue the president''s daughter from a very strange village.', 'Horror', 'PC / PS5 / Xbox', 39.99, NULL),
(10, 'Portal 2', 'Solve test chambers with a portal gun, alone or in co-op, guided by a very unfriendly AI.', 'Puzzle', 'PC', 9.99, NULL),
(11, 'DOOM Eternal', 'A fast, loud first-person shooter where standing still is the worst thing you can do.', 'Shooter', 'PC / PS5 / Xbox', 39.99, NULL),
(12, 'Civilization VI', 'Turn-based strategy: grow a civilization from one city to a world power, one more turn at a time.', 'Strategy', 'PC / Switch', 59.99, NULL);
