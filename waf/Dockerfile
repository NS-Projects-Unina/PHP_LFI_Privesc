FROM debian:bookworm-slim
RUN apt update && apt install -y --no-install-recommends nginx \
libnginx-mod-http-modsecurity && rm -rf /var/lib/apt/lists/*
COPY ./config/modsecurity.conf ./config/rules.conf /etc/nginx/modsec/
COPY ./config/nginx.conf /etc/nginx/sites-available/default
EXPOSE 80
CMD ["nginx","-g","daemon off;"]