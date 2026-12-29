FROM node:24-alpine

ENV NPM_CONFIG_REGISTRY=https://registry.npmmirror.com

RUN apk add --no-cache curl \
  && npm install -g npm@latest

WORKDIR /app

USER node

HEALTHCHECK --interval=5s --timeout=5s --start-period=1s CMD curl --fail http://127.0.0.1:5174/ || exit 1
