# Deploy FarisCommerce to Render

This repository is deployed as one Docker web service: Apache serves the SPA in
`frontend/`, and `/api/*` is rewritten to the FlightPHP application in `backend/`.
Render does not provide a managed MySQL service, so use a MySQL-compatible hosted
database (for example Aiven or another provider) and connect it to the Render web
service.

## 1. Create the external MySQL database (TiDB Cloud Starter, free)

TiDB is MySQL-compatible and its Starter tier needs no payment card.
(Aiven no longer offers free MySQL.)

1. Sign up at https://tidbcloud.com and create a **Starter** instance in a
   European region.
2. Open **Connect** and note the host, port (4000), user and password.
3. Import [`backend/database.sql`](./backend/database.sql) with the SQL editor
   or a MySQL client with TLS enabled. It creates the `fariscommerce` database.
   Re-importing it drops and recreates all tables.

## 2. Create the Render service

1. Push the repository to GitHub and choose **New > Blueprint** in Render.
2. Select the repository. Render reads `render.yaml`.
3. Enter the external database values for `DB_HOST`, `DB_PORT`, `DB_NAME`,
   `DB_USER` and `DB_PASSWORD`. Use `DB_PORT=4000` and `DB_NAME=fariscommerce`.
   `DB_SSL_CA` is already set by `render.yaml`.
4. Set `CORS_ALLOWED_ORIGINS` to the deployed Render URL (for example
   `https://your-service.onrender.com`) only if the frontend and API use different
   origins. The included Docker deployment serves both on the same origin, so it
   can remain empty.
5. Deploy and use the generated `JWT_SECRET` unless rotating it deliberately.

Render Blueprints can leave secret values unspecified; enter them in the Render
dashboard for the service before the first healthy deployment.

The free Render service sleeps after 15 minutes without traffic, so the first
request after that takes about a minute.

## 3. Verify the deployment

Check these URLs after deployment:

- `/` - SPA
- `/api/products` - API
- `/docs` - Swagger UI
- `/openapi.json` - API specification
- `/api/external-search?q=shirt` - external API integration

Also verify registration/login, add-to-cart, checkout and admin access. The
hosted database must contain the sample accounts in `backend/database.sql`.

When the live URL is available, add it and test accounts to `README.md`.
