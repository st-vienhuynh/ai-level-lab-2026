# Sandbox image shared by the Dev Container and CI.
FROM php:8.4-cli-bookworm

ARG USERNAME=lab
ARG USER_UID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip curl ca-certificates libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql zip intl pcntl \
    && pecl install redis-6.1.0 \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2.8 /usr/bin/composer /usr/local/bin/composer
COPY --from=ghcr.io/gitleaks/gitleaks:v8.30.1 /usr/bin/gitleaks /usr/local/bin/gitleaks

RUN useradd --create-home --uid "${USER_UID}" --shell /bin/bash "${USERNAME}"

# Claude Code runs inside the sandbox (pinned, no auto-update). Login happens
# inside the container and is kept in the claude-config volume, never on the host.
ARG CLAUDE_CODE_VERSION=2.1.335
ENV DISABLE_AUTOUPDATER=1 \
    PATH=/home/${USERNAME}/.local/bin:${PATH}

USER ${USERNAME}
RUN mkdir -p /home/${USERNAME}/.claude /home/${USERNAME}/.cache/composer \
    && curl -fsSL https://claude.ai/install.sh | bash -s ${CLAUDE_CODE_VERSION}

WORKDIR /workspace
