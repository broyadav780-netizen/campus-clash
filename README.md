# Campus Clash

[![Deploy to GitHub Pages](https://github.com/broyadav780-netizen/campus-clash/actions/workflows/deploy-pages.yml/badge.svg)](https://github.com/broyadav780-netizen/campus-clash/actions/workflows/deploy-pages.yml)
[![Live site](https://img.shields.io/badge/site-live-d4ef57?labelColor=171713)](https://broyadav780-netizen.github.io/campus-clash/)

A responsive event hub for campus sports and esports. Browse the lineup, search events, filter by category or fee, and open an event to view its sample registration flow.

## Preview

**Try on a phone or laptop:** [Open the live Campus Clash demo](https://broyadav780-netizen.github.io/campus-clash/)

## Features

- Responsive landing page and event directory
- Search plus category and fee filters
- Sports and esports event groups
- Accessible event cards and registration dialog
- Local demo RSVP list with duplicate prevention, cancel, and clear actions
- Only selected event names are saved in browser storage; contact fields are discarded and never sent
- Custom SVG brand mark and favicon
- Automatic GitHub Pages deployment from `main`

## Tech

This is a dependency-free static site built with HTML, CSS, and vanilla JavaScript. It has no package installation or build step. Google Fonts and event photography load from external services.

## Run locally

You can open `index.html` directly, or serve the folder over HTTP:

```sh
python -m http.server 8000
```

Open [http://localhost:8000](http://localhost:8000).

## Project structure

```text
.
├── .github/
│   ├── ISSUE_TEMPLATE/
│   │   ├── bug_report.yml
│   │   └── feature_request.yml
│   ├── PULL_REQUEST_TEMPLATE.md
│   └── workflows/
│       └── deploy-pages.yml
├── assets/
│   ├── css/
│   │   └── styles.css
│   └── js/
│       └── main.js
├── .editorconfig
├── .gitignore
├── .nojekyll
├── CONTRIBUTING.md
├── favicon.svg
├── index.html
└── README.md
```

## Content and registration

The current event lineup, schedule, fees, dates, and venues are sample content. The registration dialog is a front-end demonstration: contact details are not stored or sent; selected event names are saved in the current browser only. Entries are not received by organizers. Confirm event details and connect a real registration service before accepting registrations.

## Deployment

Changes pushed to `main` trigger the [GitHub Pages workflow](.github/workflows/deploy-pages.yml). GitHub Pages is configured to publish through GitHub Actions. The deployment workflow packages the repository root and deploys it without a build step.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for local setup and pull request guidance. Please use the repository's issue templates to report bugs or propose improvements.
