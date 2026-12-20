// frontend and backend connection
// Where the REST API lives. Locally the frontend runs on :5500 and the API on :8000.
// When both are hosted under one domain (API at /api), the else-branch is used.
window.APP_CONFIG = {
  apiBase: window.location.port === "5500"
    ? window.location.protocol + "//" + window.location.hostname + ":8000/api"
    : window.location.origin + "/api",
  currency: "KM"
};
