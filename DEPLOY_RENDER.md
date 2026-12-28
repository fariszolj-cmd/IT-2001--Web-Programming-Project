# Deploy FarisCommerce to Render

This repository is deployed as one Docker web service: Apache serves the SPA in
`frontend/`, and `/api/*` is rewritten to the FlightPHP application in `backend/`.
Render does not provide a managed MySQL service, so use a MySQL-compatible hosted
database (for example Aiven or another provider) and connect it to the Render web
service.

## 1. Create the external MySQL database

1. Create a MySQL 8-compatible database and obtain host, port, database name,
   username and password.
2. Import [`backend/database.sql`](./backend/database.sql) through the provider's
   SQL console or a MySQL client.
3. For a provider that uses an SSL-required connection, configure TLS separately
   in the database provider; this application currently uses normal PDO MySQL
   TCP and may require provider-specific PDO TLS support.

## 2. Create the Render service

1. Push the repository to GitHub and choose **New > Blueprint** in Render.
2. Select the repository. Render reads `render.yaml`.
3. Enter the external database values for `DB_HOST`, `DB_PORT`, `DB_NAME`,
   `DB_USER` and `DB_PASSWORD`.
4. Set `CORS_ALLOWED_ORIGINS` to the deployed Render URL (for example
   `https://your-service.onrender.com`) only if the frontend and API use different
   origins. The included Docker deployment serves both on the same origin, so it
   can remain empty.
5. Deploy and use the generated `JWT_SECRET` unless rotating it deliberately.

Render Blueprints can leave secret values unspecified; enter them in the Render
dashboard for the service before the first healthy deployment.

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
