// The browser calls the PHP API through the same origin: Nginx (Docker) and
// the Angular dev server (proxy.conf.json) both forward /api to backend-php.
export const environment = {
  apiUrl: '/api'
};
