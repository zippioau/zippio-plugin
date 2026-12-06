# Zippio

Monorepo for the Zippio product platform.

## Applications

| Directory | Description |
|-----------|-------------|
| [`proxy-zippio/`](proxy-zippio/) | Laravel API gateway and Vue admin SPA for Google API configuration, Google Cloud billing monitoring, a secure Google Places proxy, and a ServiceM8 OAuth hub |
| [`wordpress-plugin-zippio/`](wordpress-plugin-zippio/) | WordPress plugin for building custom forms that deliver submissions to email and CRM systems |

Each application has its own Docker and Make workflow. Run it from that application's directory, starting from its README.

## Documentation

| Path | Purpose |
|------|---------|
| [`docs/`](docs/) | Product map linking to each application's documentation |
