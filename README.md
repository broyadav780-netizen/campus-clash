# Campus Clash

A responsive, single-page event hub for campus sports and esports.

## Run locally

Open index.html in a browser, or start a simple local server from this folder:

    python -m http.server 8000

Then visit http://localhost:8000.

There are no build tools, package installs, or JavaScript dependencies.

## What is included

- Event cards grouped into sports and esports
- Search, category, and fee filters
- Responsive layout and custom Campus Clash mark
- Event registration dialog for demonstration purposes
- Sample schedule and venue details

## Important content note

The schedule, entry fees, times, and venue in this demo are sample content. The registration dialog does not send or save submitted details. Confirm event information and connect a registration service before using this site for real registrations.

Event photography loads from Unsplash, and the page uses Google Fonts when a network connection is available.

## GitHub Pages

The workflow at .github/workflows/deploy-pages.yml publishes the site from the repository root whenever changes reach main. In the repository's Settings > Pages, choose GitHub Actions as the build and deployment source. After the first successful workflow run, the site will be available at:

    https://broyadav780-netizen.github.io/campus-clash/

## Files

- index.html — page markup, styles, and interactions
- favicon.svg — the site icon
- .github/workflows/deploy-pages.yml — GitHub Pages deployment
- .nojekyll — disables Jekyll processing for the static site
