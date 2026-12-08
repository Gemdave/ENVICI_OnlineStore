# ENVICI website

The repository contains the ENVICI brand site, an empty storefront, account pages, an administrator workspace, and a local demo server. Product records and supplier API settings are added by an administrator; no catalog or supplier data is included.

## Project layout

- `index.html`, `store.html`, `login.html`, `admin.html`: website pages served from the project root.
- `assets/`: stylesheets, browser scripts, and the ENVICI logo.
- `api/`: PHP endpoints for the future PHP/MySQL hosting setup.
- `database/`: MySQL schema for that backend.
- `scripts/`: administrator setup utility.
- `docs/`: local demo and hosting setup guides.
- `server.mjs`: loopback-only Node/SQLite server used for the local demonstration.
- `uploads/products/`: administrator-uploaded product images; generated images are ignored by Git.

## Run the local demo

From the project root, run:

```powershell
node --experimental-sqlite server.mjs
```

Then open [http://127.0.0.1:4173](http://127.0.0.1:4173). See [docs/LOCAL-DEMO.md](docs/LOCAL-DEMO.md) for the administrator setup and demo flow.

The local SQLite database, encryption key, PHP configuration, and uploaded product images are excluded from Git. The planned hosting setup is documented in [docs/SETUP.md](docs/SETUP.md). No hosting service connection is configured in this repository.
