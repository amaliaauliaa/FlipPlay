# FlipPlay

FlipPlay is a fictional web platform that combines anime and drama streaming with manga and light novel reading in one place. The project is designed as a landing page and browsing experience where users can explore content by category and mood.

## Project overview

This project includes:
- a modern landing page for the FlipPlay brand,
- a content discovery page called "The Vibe Grid",
- dynamic filtering by type and mood,
- card-based browsing for anime, drama, manga, and light novels,
- external data fetching from public APIs to display titles.

## Tech stack

- HTML5
- Tailwind CSS
- Vanilla JavaScript
- Node.js + npm for Tailwind tooling

## Project structure

```text
FlipPlay/
├─ src/
│  ├─ index.html
│  ├─ vibe-grid.html
│  ├─ main.css
│  ├─ output.css
│  ├─ script.js
│  └─ images/
├─ package.json
├─ README.md
└─ node_modules/
```

## Prerequisites

Before running the project, make sure you have:
- Node.js installed (v18 or newer is recommended)
- npm installed
- a browser such as Chrome, Edge, or Firefox

## Installation

From the project root, install dependencies:

```bash
npm install
```

## How to run the project

The frontend is static, so the simplest way to view it is to open the HTML file directly in a browser.

### Option 1: Open directly in the browser

1. Go to the project folder.
2. Open `src/index.html` in your browser.

This works because the project already includes the compiled CSS file (`src/output.css`).

### Option 2: Run it using a local web server

If you prefer a local server, run:

```bash
cd src
python -m http.server 8000
```

Then open:

```text
http://localhost:8000/index.html
```

### Option 3: If you want to edit Tailwind styles

If you plan to modify `src/main.css`, install dependencies and run Tailwind in watch mode:

```bash
npm install
npm run dev
```

This watches for changes and rebuilds `src/output.css` automatically.

## Build CSS for production

If you want to generate a minified CSS build once, run:

```bash
npm run build
```

This creates the production version in `src/output.css`.

## Notes

- The "Vibe Grid" page fetches content from public APIs such as Kitsu and TVMaze.
- Internet access is required to load titles from those services.
- If you edit `src/main.css`, run `npm run dev` to regenerate the compiled CSS automatically.

## License

This project is intended for educational/practicum use.
