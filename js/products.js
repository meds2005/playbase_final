// Playbase catalog data.
// The `products` table in the database should use the same ids (see HANDOFF.md).
// Keeping a copy here lets the catalog, cart, and instant search work in the
// browser even before PHP runs. cover = box art in images/covers.
// colors = [case color, pattern color], used only if a cover image is missing.
// Prices are our shop's prices for this class project, not live store prices.

const PRODUCTS = [
  { id: 1,  title: "Elden Ring", cover: "images/covers/elden-ring.jpg", genre: "RPG", platform: "PC / PS5 / Xbox", price: 59.99, year: 2022, colors: ["#2b2418", "#c9a54a"],
    description: "A huge open fantasy world full of brutal bosses, hidden dungeons, and builds you put together yourself." },
  { id: 2,  title: "Baldur's Gate 3", cover: "images/covers/baldurs-gate-3.jpg", genre: "RPG", platform: "PC / PS5 / Xbox", price: 59.99, year: 2023, colors: ["#3a1d4a", "#b48ad8"],
    description: "A party-based fantasy RPG where almost every choice, conversation, and dice roll changes the story." },
  { id: 3,  title: "The Legend of Zelda: Tears of the Kingdom", cover: "images/covers/zelda-tears-of-the-kingdom.jpg", genre: "Adventure", platform: "Switch", price: 69.99, year: 2023, colors: ["#1f5b4a", "#8fd3a8"],
    description: "Explore Hyrule from the sky islands down to the depths, and build your own vehicles out of whatever you find." },
  { id: 4,  title: "Hollow Knight", cover: "images/covers/hollow-knight.jpg", genre: "Adventure", platform: "PC / Switch", price: 14.99, year: 2017, colors: ["#1d2633", "#7fa3c4"],
    description: "A hand-drawn underground kingdom of bugs, with tight combat and a map that keeps opening up.",
    note: "Hard, but fair. Bring a notebook for the map." },
  { id: 5,  title: "Hades", cover: "images/covers/hades.jpg", genre: "Action", platform: "PC / Switch", price: 24.99, year: 2020, colors: ["#5c1414", "#f0703a"],
    description: "Fight your way out of the underworld, die, and try again with new powers each time.",
    note: "Every run feels different. We kept saying “one more.”" },
  { id: 6,  title: "Stardew Valley", cover: "images/covers/stardew-valley.jpg", genre: "Simulation", platform: "PC / Switch", price: 14.99, year: 2016, colors: ["#2f6b33", "#f3d36b"],
    description: "Take over your grandfather's old farm, grow crops, go fishing, and get to know the town.",
    note: "Our go-to game for winding down after class." },
  { id: 7,  title: "Celeste", cover: "images/covers/celeste.jpg", genre: "Platformer", platform: "PC / Switch", price: 19.99, year: 2018, colors: ["#3b2f6b", "#f28bb5"],
    description: "Climb a mountain one tough screen at a time in a platformer with a story about anxiety and persistence." },
  { id: 8,  title: "Forza Horizon 5", cover: "images/covers/forza-horizon-5.jpg", genre: "Racing", platform: "PC / Xbox / PS5", price: 59.99, year: 2021, colors: ["#b3361d", "#ffc23d"],
    description: "Open-world racing across Mexico, with hundreds of real cars, seasonal events, and races with friends." },
  { id: 9,  title: "Resident Evil 4", cover: "images/covers/resident-evil-4.jpg", genre: "Horror", platform: "PC / PS5 / Xbox", price: 39.99, year: 2023, colors: ["#1f1f1f", "#8b1e1e"],
    description: "The 2023 remake of the survival horror classic: rescue the president's daughter from a very strange village." },
  { id: 10, title: "Portal 2", cover: "images/covers/portal-2.jpg", genre: "Puzzle", platform: "PC", price: 9.99, year: 2011, colors: ["#2b3a48", "#2f8fd8"],
    description: "Solve test chambers with a portal gun, alone or in co-op, guided by a very unfriendly AI.",
    note: "Still the funniest puzzle game we've played. Try the co-op." },
  { id: 11, title: "DOOM Eternal", cover: "images/covers/doom-eternal.jpg", genre: "Shooter", platform: "PC / PS5 / Xbox", price: 39.99, year: 2020, colors: ["#3b0d0d", "#ff4d1a"],
    description: "A fast, loud first-person shooter where standing still is the worst thing you can do." },
  { id: 12, title: "Civilization VI", cover: "images/covers/civilization-vi.jpg", genre: "Strategy", platform: "PC / Switch", price: 59.99, year: 2016, colors: ["#1c3d5a", "#e0b75a"],
    description: "Turn-based strategy: grow a civilization from one city to a world power, one more turn at a time." }
];

// Games we recommend on the homepage, in this order.
const STAFF_PICKS = [4, 5, 6, 10];

// List of genres, built from the products above (used by filters and dropdowns).
const GENRES = [...new Set(PRODUCTS.map(p => p.genre))].sort();

// Look up one product by its id.
function findProduct(id) {
  return PRODUCTS.find(p => p.id === Number(id));
}
