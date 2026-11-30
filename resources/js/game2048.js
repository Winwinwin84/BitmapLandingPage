/**
 * 2048 game page (/2048).
 *
 * Ported from the standalone 2048.html file. The page chrome, theme and
 * typography come from the shared layout; only the board logic lives here.
 */

const page = document.getElementById('game-2048');
if (page) {
  boot(page);
}

function boot(page) {
  const SIZE = 4;
  const MOVE_MS = 140; // must match --g4-move in the stylesheet
  const BEST_KEY = 'staffhub-2048:best';

  const boardEl = page.querySelector('#g4-board');
  const scoreEl = page.querySelector('#g4-score');
  const bestEl = page.querySelector('#g4-best');
  const overlayEl = page.querySelector('#g4-overlay');
  const overlayText = page.querySelector('#g4-overlay-text');
  const keepGoingBtn = page.querySelector('#g4-keep-going');

  let grid, score, best, won, over, moving;
  let tileEls = []; // map of tile id -> element
  let tileId = 0;

  // Build background cells
  const cellEls = [];
  for (let i = 0; i < SIZE * SIZE; i++) {
    const c = document.createElement('div');
    c.className = 'g4-cell';
    boardEl.appendChild(c);
    cellEls.push(c);
  }

  function colorClass(value) {
    return value <= 2048 ? 'g4-t' + value : 'g4-tsuper';
  }

  function setPos(el, r, c, instant) {
    const cell = cellEls[r * SIZE + c];
    if (instant) el.classList.add('no-anim');
    el.style.width = cell.offsetWidth + 'px';
    el.style.height = cell.offsetHeight + 'px';
    el.style.transform = 'translate(' + cell.offsetLeft + 'px, ' + cell.offsetTop + 'px)';
    if (instant) {
      void el.offsetWidth; // flush so the next change can animate again
      el.classList.remove('no-anim');
    }
  }

  function repositionAll() {
    for (let r = 0; r < SIZE; r++) {
      for (let c = 0; c < SIZE; c++) {
        const t = grid && grid[r] && grid[r][c];
        if (t && tileEls[t.id]) setPos(tileEls[t.id], r, c, true);
      }
    }
  }
  window.addEventListener('resize', repositionAll);

  function makeTileEl(tile) {
    const el = document.createElement('div');
    el.className = 'g4-tile';
    const inner = document.createElement('div');
    inner.className = 'g4-tile-inner ' + colorClass(tile.value);
    inner.textContent = tile.value;
    el.appendChild(inner);
    setPos(el, tile.r, tile.c);
    boardEl.appendChild(el);
    tileEls[tile.id] = el;
    return el;
  }

  function newGame() {
    grid = Array.from({ length: SIZE }, () => Array(SIZE).fill(null));
    score = 0;
    won = false;
    over = false;
    moving = false;
    tileEls.forEach((el) => el && el.remove());
    tileEls = [];
    overlayEl.classList.remove('show');
    addTile();
    addTile();
    updateScore();
  }

  function emptyCells() {
    const cells = [];
    for (let r = 0; r < SIZE; r++) {
      for (let c = 0; c < SIZE; c++) {
        if (!grid[r][c]) cells.push({ r, c });
      }
    }
    return cells;
  }

  function addTile() {
    const cells = emptyCells();
    if (!cells.length) return;
    const { r, c } = cells[Math.floor(Math.random() * cells.length)];
    const tile = { id: ++tileId, value: Math.random() < 0.9 ? 2 : 4, r, c };
    grid[r][c] = tile;
    const el = makeTileEl(tile);
    el.classList.add('new');
    setTimeout(() => el.classList.remove('new'), 400);
  }

  function updateScore() {
    scoreEl.textContent = score;
    if (score > best) {
      best = score;
      try {
        localStorage.setItem(BEST_KEY, best);
      } catch (error) {
        console.warn('Could not remember best score', error);
      }
    }
    bestEl.textContent = best;
  }

  // direction: 'left','right','up','down'
  function move(dir) {
    if (moving || over) return;
    const vertical = dir === 'up' || dir === 'down';
    const reverse = dir === 'right' || dir === 'down';

    let moved = false;
    const mergeAnims = [];

    const lines = [];
    for (let i = 0; i < SIZE; i++) {
      const line = [];
      for (let j = 0; j < SIZE; j++) {
        const r = vertical ? j : i;
        const c = vertical ? i : j;
        line.push({ r, c });
      }
      if (reverse) line.reverse();
      lines.push(line);
    }

    for (const line of lines) {
      // Collect the tiles in this line, in movement order, and clear the line
      const tiles = [];
      for (const { r, c } of line) {
        if (grid[r][c]) {
          tiles.push(grid[r][c]);
          grid[r][c] = null;
        }
      }

      let slot = 0; // next destination position in the line
      let j = 0;
      while (j < tiles.length) {
        const pos = line[slot];
        const tile = tiles[j];
        const next = tiles[j + 1];

        if (next && next.value === tile.value) {
          // merge the pair into `tile` at pos
          tile.value += next.value;
          score += tile.value;
          moved = true;

          const keepEl = tileEls[tile.id];
          const goneEl = tileEls[next.id];
          tile.r = pos.r;
          tile.c = pos.c;
          grid[pos.r][pos.c] = tile;
          // slide both together; the merged result pops after the slide lands
          setPos(keepEl, pos.r, pos.c);
          setPos(goneEl, pos.r, pos.c);
          keepEl.style.zIndex = 3;
          goneEl.style.zIndex = 2;
          delete tileEls[next.id];
          mergeAnims.push({ keepEl, goneEl, value: tile.value });
          j += 2;
        } else {
          if (pos.r !== tile.r || pos.c !== tile.c) {
            tile.r = pos.r;
            tile.c = pos.c;
            setPos(tileEls[tile.id], pos.r, pos.c);
            moved = true;
          }
          grid[pos.r][pos.c] = tile;
          j += 1;
        }
        slot++;
      }
    }

    if (!moved) return;

    moving = true;
    setTimeout(() => {
      moving = false;
      // slide landed: swap in merged values with a pop, drop the eaten tiles
      for (const a of mergeAnims) {
        a.goneEl.remove();
        const inner = a.keepEl.firstElementChild;
        inner.textContent = a.value;
        inner.className = 'g4-tile-inner ' + colorClass(a.value);
        a.keepEl.style.zIndex = '';
        a.keepEl.classList.add('merged');
        setTimeout(((el) => () => el.classList.remove('merged'))(a.keepEl), 300);
      }
      updateScore();
      addTile();

      if (!won && grid.some((row) => row.some((t) => t && t.value >= 2048))) {
        won = true;
        showOverlay('You win!', true);
      } else if (!canMove()) {
        over = true;
        showOverlay('Game Over!', false);
      }
    }, MOVE_MS);
  }

  function canMove() {
    if (emptyCells().length) return true;
    for (let r = 0; r < SIZE; r++) {
      for (let c = 0; c < SIZE; c++) {
        const v = grid[r][c].value;
        if ((r + 1 < SIZE && grid[r + 1][c] && grid[r + 1][c].value === v) ||
            (c + 1 < SIZE && grid[r][c + 1] && grid[r][c + 1].value === v)) return true;
      }
    }
    return false;
  }

  function showOverlay(text, win) {
    overlayText.textContent = text;
    keepGoingBtn.style.display = win ? 'inline-flex' : 'none';
    overlayEl.classList.add('show');
  }

  best = parseInt(localStorage.getItem(BEST_KEY) || '0', 10);
  bestEl.textContent = best;

  document.addEventListener('keydown', (e) => {
    const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
    if (typing) return;
    const map = {
      ArrowLeft: 'left', ArrowRight: 'right', ArrowUp: 'up', ArrowDown: 'down',
      a: 'left', d: 'right', w: 'up', s: 'down',
      A: 'left', D: 'right', W: 'up', S: 'down',
    };
    const dir = map[e.key];
    if (dir) {
      e.preventDefault();
      move(dir);
    }
  });

  // Touch / swipe support
  let touchStart = null;
  boardEl.addEventListener('touchstart', (e) => {
    touchStart = { x: e.touches[0].clientX, y: e.touches[0].clientY };
  }, { passive: true });
  boardEl.addEventListener('touchend', (e) => {
    if (!touchStart) return;
    const dx = e.changedTouches[0].clientX - touchStart.x;
    const dy = e.changedTouches[0].clientY - touchStart.y;
    touchStart = null;
    if (Math.max(Math.abs(dx), Math.abs(dy)) < 30) return;
    if (Math.abs(dx) > Math.abs(dy)) move(dx > 0 ? 'right' : 'left');
    else move(dy > 0 ? 'down' : 'up');
  });

  page.querySelector('#g4-new-game').addEventListener('click', newGame);
  page.querySelector('#g4-try-again').addEventListener('click', newGame);
  keepGoingBtn.addEventListener('click', () => {
    overlayEl.classList.remove('show');
    if (!canMove()) {
      over = true;
      showOverlay('Game Over!', false);
    }
  });

  newGame();
}
