// Memory matching game (game.html).
// Flip two cards at a time to find matching pairs.
// Features: three difficulty levels, move counter, timer that starts on the
// first flip, restart button, win screen, and a best score per difficulty
// saved in the browser.

const SYMBOLS = ["🎮", "🕹️", "👾", "🎲", "🏆", "⭐", "🎯", "🚀", "💎", "🔥", "🧩", "👑"];

// Pairs and grid columns for each difficulty.
const LEVELS = {
  easy:   { pairs: 6,  columns: 4 },
  medium: { pairs: 8,  columns: 4 },
  hard:   { pairs: 12, columns: 6 }
};

const state = {
  level: "easy",
  firstCard: null,  // first card flipped this turn
  locked: false,    // true while two unmatched cards are showing
  moves: 0,
  matches: 0,
  seconds: 0,
  timer: null
};

document.addEventListener("DOMContentLoaded", () => {
  const board = document.getElementById("board");
  if (!board) return;

  board.addEventListener("click", event => {
    const card = event.target.closest(".card");
    if (card) flipCard(card);
  });

  document.getElementById("restart").addEventListener("click", newGame);
  document.getElementById("play-again").addEventListener("click", () => {
    document.getElementById("win-dialog").close();
    newGame();
  });

  document.querySelectorAll("input[name=level]").forEach(radio => {
    radio.addEventListener("change", () => {
      state.level = radio.value;
      newGame();
    });
  });

  newGame();
});

// Shuffle an array in place (Fisher–Yates).
function shuffle(list) {
  for (let i = list.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [list[i], list[j]] = [list[j], list[i]];
  }
  return list;
}

function newGame() {
  const { pairs, columns } = LEVELS[state.level];
  const deck = shuffle([...SYMBOLS.slice(0, pairs), ...SYMBOLS.slice(0, pairs)]);

  clearInterval(state.timer);
  Object.assign(state, { firstCard: null, locked: false, moves: 0, matches: 0, seconds: 0, timer: null });

  const board = document.getElementById("board");
  board.style.setProperty("--columns", columns);
  board.innerHTML = deck.map((symbol, i) => `
    <button class="card" data-symbol="${symbol}" aria-label="Hidden card ${i + 1}">
      <span class="card-inner">
        <span class="card-face card-back" aria-hidden="true">P</span>
        <span class="card-face card-front" aria-hidden="true">${symbol}</span>
      </span>
    </button>`).join("");

  updateStats();
  showBest();
}

function flipCard(card) {
  if (state.locked || card.classList.contains("flipped")) return;

  // Start the clock on the very first flip.
  if (!state.timer) {
    state.timer = setInterval(() => {
      state.seconds++;
      updateStats();
    }, 1000);
  }

  card.classList.add("flipped");
  card.setAttribute("aria-label", `Card showing ${card.dataset.symbol}`);

  if (!state.firstCard) {
    state.firstCard = card;
    return;
  }

  // Second card of the turn.
  state.moves++;
  const first = state.firstCard;
  state.firstCard = null;

  if (first.dataset.symbol === card.dataset.symbol) {
    first.classList.add("matched");
    card.classList.add("matched");
    first.disabled = card.disabled = true;
    state.matches++;
    updateStats();
    if (state.matches === LEVELS[state.level].pairs) winGame();
  } else {
    // Not a match: show both for a moment, then turn them back over.
    state.locked = true;
    updateStats();
    setTimeout(() => {
      [first, card].forEach(c => {
        c.classList.remove("flipped");
        c.setAttribute("aria-label", "Hidden card");
      });
      state.locked = false;
    }, 800);
  }
}

function formatTime(total) {
  const m = Math.floor(total / 60);
  const s = String(total % 60).padStart(2, "0");
  return `${m}:${s}`;
}

function updateStats() {
  document.getElementById("moves").textContent = state.moves;
  document.getElementById("time").textContent = formatTime(state.seconds);
  document.getElementById("matches").textContent = `${state.matches} / ${LEVELS[state.level].pairs}`;
}

// Best score = fewest moves; ties go to the faster time.
function bestKey() {
  return `playbase_best_${state.level}`;
}

function readBest() {
  try {
    return JSON.parse(localStorage.getItem(bestKey()));
  } catch (e) {
    return null;
  }
}

function showBest() {
  const best = readBest();
  document.getElementById("best").textContent =
    best ? `${best.moves} moves in ${formatTime(best.seconds)}` : "None yet";
}

function winGame() {
  clearInterval(state.timer);

  const best = readBest();
  const isRecord = !best || state.moves < best.moves ||
    (state.moves === best.moves && state.seconds < best.seconds);
  if (isRecord) {
    try {
      localStorage.setItem(bestKey(), JSON.stringify({ moves: state.moves, seconds: state.seconds }));
    } catch (e) { /* storage blocked; skip saving */ }
  }
  showBest();

  document.getElementById("win-summary").textContent =
    `${state.moves} moves in ${formatTime(state.seconds)}.`;
  document.getElementById("win-record").hidden = !isRecord;
  document.getElementById("win-dialog").showModal();
}
