FROM node:20-alpine AS builder
WORKDIR /src
ENV API_BASE=https://app.nexedu.org/api/v1
ENV NEXT_PUBLIC_API_BROWSER_BASE=/api/v1
ENV NEXT_PUBLIC_SITE_URL=https://www.nexedu.org
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM nginx:alpine
COPY --from=builder /src/out /usr/share/nginx/html
COPY nginx.conf /etc/nginx/conf.d/default.conf
EXPOSE 80
