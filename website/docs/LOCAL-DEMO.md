# Run the ENVICI local demo

The demo runs on this computer only. It does not connect to Binary Dynamics or any external database.

## Start

From the website folder, run:

```powershell
node --experimental-sqlite server.mjs
```

Open [http://127.0.0.1:4173](http://127.0.0.1:4173). Keep the terminal open while using the demo. Press **Ctrl+C** in that terminal to stop it.

The first run creates a local administrator account and prints its email and one-time generated password in the terminal. The login is saved in a local SQLite database under `local-demo-data/`. Do not use real supplier credentials in the demo.

## Demonstration flow

1. Sign in with the local administrator credentials printed at startup.
2. Open **Products**, add a product, and publish it.
3. Open the storefront in a second tab to see the published product.
4. Open **API access** to save or remove a sample supplier connection. The demo encrypts the key locally and never returns it to the browser.

The local demo uses Node’s built-in SQLite module, which is still experimental in the installed Node 22.5 runtime. The separate PHP/MySQL backend and schema remain the planned deployment version for the Binary Dynamics environment.
