# Builds the Vue application, then serves it with Caddy, which also forwards the API requests.
FROM node:24-alpine AS build
WORKDIR /app
# The Cypress binary is only useful for the tests.
ENV CYPRESS_INSTALL_BINARY=0
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM caddy:2-alpine
COPY Caddyfile /etc/caddy/Caddyfile
COPY --from=build /app/dist /srv/site
