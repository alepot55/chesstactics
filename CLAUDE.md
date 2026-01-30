# CLAUDE.md - AI Assistant Guide for ChessTactics

This document provides comprehensive guidance for AI assistants working with the ChessTactics codebase.

## Project Overview

**ChessTactics** is a full-stack web application for chess training and gameplay. It offers puzzle solving, multiplayer games, AI opponents, and user progression tracking.

- **Repository:** https://github.com/alessandro-potenza/chesstactics
- **Deployment:** Heroku (PHP Apache2)
- **Language:** Italian (all user-facing text, variable names, and comments)

## Technology Stack

| Layer | Technology |
|-------|------------|
| Frontend | HTML5, CSS3, Vanilla JavaScript (ES6+) |
| Backend | PHP (procedural) |
| Database | PostgreSQL |
| Chess Engine | Stockfish.js (WebWorker) |
| Chess Logic | chess.js v0.10.2 (CDN) |
| Board UI | @chrisoakman/chessboard2 |

## Project Structure

```
chesstactics/
├── index.html              # Home page - game mode selection
├── gioca.html              # Chess game interface
├── problemi.html           # Chess puzzle solver
├── classifica.html         # Leaderboard and game history
├── profilo.html            # User profile management
├── server.php              # Backend API (single endpoint)
├── database_progetto.sql   # PostgreSQL schema
├── package.json            # Node.js dependencies
├── Procfile                # Heroku deployment config
│
├── js/
│   ├── funzioni.js         # Utility functions, API communication
│   ├── scacchiera.js       # Scacchiera class (chess board)
│   ├── gioca.js            # Game page logic, Stockfish integration
│   ├── login.js            # Authentication UI logic
│   ├── problemi.js         # Puzzle solving logic
│   ├── classifica.js       # Leaderboard logic
│   └── index.js            # Home page interactions
│
├── css/
│   ├── stile.css           # Global styles, CSS variables
│   ├── navbar.css          # Navigation bar
│   ├── scacchiera.css      # Chessboard responsive styles
│   ├── gioca.css           # Game page styles
│   ├── homepage.css        # Home page styles
│   ├── problemi.css        # Puzzle page styles
│   ├── classifica.css      # Leaderboard styles
│   └── profilo.css         # Profile page styles
│
├── assets/
│   ├── icone/              # SVG icons (figma/, feather/)
│   ├── immagini/           # Images
│   ├── pedine/             # Chess piece themes (5 themes)
│   └── profili/            # User profile pictures
│
└── data/
    └── problemi/
        └── puzzles.csv     # Lichess puzzles database (~1000 puzzles)
```

## Key Architecture Patterns

### Client-Server Communication

All API communication goes through `js/funzioni.js`:

```javascript
// Send data to server
inviaDatiAlServer(data)  // POST to server.php

// Cookie management
set(campo, valore)       // Set cookie (30-day expiry)
get(campo)               // Get cookie value
```

**Request Format:** URL-encoded POST with `operazione` field specifying the function.

**Response Format:** JSON

### Server API Functions (server.php)

**User Management:**
- `login` / `registrazione` / `logout`
- `modifica` / `elimina` (update/delete account)
- `prendiImmagineProfilo` / `setImmagineProfilo`
- `aggiungiPunti`

**Game Management:**
- `creaPartita` - Create/join multiplayer game
- `aspettaGiocatori` - Poll for opponent
- `faiMossa` / `aspettaMossa` - Move handling
- `annullaPartita` / `finePartita`

**Data Retrieval:**
- `classifica` - Get leaderboard
- `partiteGiocate` - User's game history
- `mossePartita` - Get moves from a game
- `problema` - Get puzzle from CSV

### Chess Board Class

The `Scacchiera` class (`js/scacchiera.js`) manages board rendering:

```javascript
new Scacchiera(
  id_div,       // Container element ID
  posizione,    // FEN string or 'start'
  orientamento, // 'white' or 'black'
  temaPezzi,    // Theme name (default, simple, horsey, marshmallow, dama)
  colore,       // HSL hue value (0-360)
  onMossa,      // Move callback function
  suggerimenti, // Show move hints (boolean)
  annebbia      // Fog of war mode (boolean)
)
```

### Stockfish Integration

Located in `js/gioca.js`:

```javascript
const stockfish = new Worker('node_modules/stockfish.js/stockfish.js');
getStockfishMove(fen, elo)  // Returns Promise with best move
```

## Database Schema

**Tables:**
- `utenti` - Users (username PK, pswd, punteggio, img)
- `partite` - Games (codice PK, giocatore1, giocatore2, ultimaMossa, protezione, inCorso, vittoria)
- `mosse` - Move history (codice+numero_mossa PK, mossa)

## Game Modes

1. **giocaComputer** - Play vs Stockfish (adjustable ELO 1-4000)
2. **giocaSolo** - Analysis mode (play both sides)
3. **giocaMultiplayer** - Real-time multiplayer with variants:
   - `normale` - Standard chess
   - `pezziNascosti` - Hidden pieces (dama theme)
   - `nebbia` - Fog of war

## Code Conventions

### Naming

- **Language:** Italian for all identifiers and comments
- **JavaScript:** camelCase (`variabileNome`, `funzioneNome`)
- **SQL columns:** snake_case (`numero_mossa`)
- **CSS classes:** lowercase with hyphens

### Common Italian Terms

| Italian | English |
|---------|---------|
| scacchiera | chessboard |
| pedine | chess pieces |
| mossa | move |
| partita | game/match |
| giocatore | player |
| punteggio | score |
| classifica | leaderboard |
| bianco/nero | white/black |
| vittoria | victory |
| annulla | cancel |

### File Organization

- No module bundler - files loaded via `<script>` tags in order
- Utility functions in `funzioni.js` (loaded first)
- Page-specific logic in dedicated JS files
- CSS custom properties for theming in `stile.css`

### CSS Theming

Board colors use HSL with a base hue:

```css
--coloreCasellaChiara: hsl(colore, 29%, 80%);
--coloreCasellascura: hsl(colore + 6, 42%, 45%);
```

Dark mode via `light-dark()` CSS function.

## Development Setup

### Prerequisites

- PHP 7.x+ with PostgreSQL extension
- PostgreSQL database
- Node.js (for Stockfish.js)
- VSCode with Live Server extension (optional)

### Running Locally

1. Install dependencies:
   ```bash
   npm install
   ```

2. Set up PostgreSQL:
   ```bash
   psql -f database_progetto.sql
   ```

3. Configure database connection in `server.php` (lines 12-34)

4. Start PHP server:
   ```bash
   php -S localhost:8000
   ```

5. Or use VSCode Live Server (port 5501 configured)

### Deployment

Heroku deployment configured via `Procfile`:
```
web: vendor/bin/heroku-php-apache2
```

## Important Files for Common Tasks

| Task | Files |
|------|-------|
| Add new API endpoint | `server.php` |
| Modify board behavior | `js/scacchiera.js` |
| Change game logic | `js/gioca.js` |
| Update authentication | `js/login.js`, `server.php` |
| Add puzzle features | `js/problemi.js` |
| Modify styles | `css/stile.css` (global), page-specific CSS |
| Add chess piece theme | `assets/pedine/` (new folder) |

## Known Technical Debt

### Security Issues (Do Not Deploy to Production Without Fixing)

1. **SQL Injection** - Direct string concatenation in queries
2. **Plaintext Passwords** - No hashing (should use password_hash/password_verify)
3. **No Input Validation** - Direct $_POST access
4. **No CSRF Protection** - Missing token validation
5. **Open CORS** - `Access-Control-Allow-Origin: *`
6. **Hardcoded Credentials** - Database credentials in server.php

### Code Quality

- No test framework configured
- No build/bundling process
- Duplicated navbar HTML across pages
- Global scope JavaScript (no modules)
- express dependency installed but unused

## Testing

No automated tests exist. Manual testing required:

1. Test puzzle loading from CSV
2. Test multiplayer game creation/joining
3. Test Stockfish AI responses
4. Test user registration/login flow
5. Test board rendering across themes

## Quick Reference Commands

```bash
# Install dependencies
npm install

# Start development (VSCode Live Server)
# Or PHP built-in server:
php -S localhost:8000

# Database setup
psql -d dbChessTactics -f database_progetto.sql
```

## Contributing Guidelines

1. Maintain Italian naming conventions
2. Keep JavaScript in procedural style (no frameworks)
3. Test on both light and dark modes
4. Test responsive behavior (mobile/tablet/desktop)
5. Update this CLAUDE.md when adding new features or patterns
