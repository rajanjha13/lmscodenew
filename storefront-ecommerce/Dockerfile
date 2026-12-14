FROM node:20-alpine AS builder
WORKDIR /src
ARG API_BASE=/api/v1
ARG NEXT_PUBLIC_SITE_URL=
ENV API_BASE=${API_BASE}
ENV NEXT_PUBLIC_API_BROWSER_BASE=/api/v1
ENV NEXT_PUBLIC_SITE_URL=${NEXT_PUBLIC_SITE_URL}
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM nginx:alpine
ENV LMS_API_ORIGIN=http://lms
ENV LMS_API_HOST=lms
COPY --from=builder /src/out /usr/share/nginx/html
COPY nginx.conf /etc/nginx/templates/default.conf.template
EXPOSE 80
