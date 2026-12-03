# Contributing

Thanks for helping improve Campus Clash.

## Get started

1. Fork the repository and clone your fork.
2. Open `index.html` directly, or run `python -m http.server 8000` from the repository root.
3. Open [http://localhost:8000](http://localhost:8000) and make your changes.

The site uses plain HTML, CSS, and JavaScript. No package installation or build step is required.

## Where to make changes

- Page structure and event content: `index.html`
- Visual styles: `assets/css/styles.css`
- Search, filters, and dialog interactions: `assets/js/main.js`
- Site icon: `favicon.svg`

Keep the page usable on small screens, preserve keyboard interaction, and avoid adding a dependency when browser APIs are sufficient.

## Pull requests

- Keep each change focused and describe the user-facing result.
- Include screenshots for visual changes.
- Check the page at desktop and mobile widths.
- Verify the event search, category and fee filters, navigation links, and registration dialog when changing their code.
- Do not publish real event dates, venues, fees, or registration handling without confirmed information.

Open a pull request against `main`. The GitHub Pages workflow deploys merged changes automatically.
