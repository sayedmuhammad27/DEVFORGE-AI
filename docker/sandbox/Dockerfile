FROM php:8.2-cli-alpine

RUN apk add --no-cache git python3 \
    && addgroup -S agent && adduser -S agent -G agent

WORKDIR /workspace
USER agent
CMD ["sleep", "infinity"]
