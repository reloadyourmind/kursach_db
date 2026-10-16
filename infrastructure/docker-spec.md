# Описание Dev-окружения (Docker)

## 1. Обзор архитектуры
Для локальной разработки проекта "Система управления благотворительными организациями" используется Docker. Это гарантирует идентичность окружения у всех разработчиков и упрощает развертывание.

Окружение состоит из 4-х связанных контейнеров:
1. **`php`** — Контейнер с PHP-FPM 8.2+ и необходимыми расширениями для Symfony.
2. **`nginx`** — Веб-сервер, который проксирует запросы к PHP-FPM и отдает статические файлы.
3. **`database`** — СУБД MariaDB для хранения данных (15 таблиц, триггеры, процедуры).
4. **`adminer`** — Легковесный веб-интерфейс для управления базой данных (удобно для отладки сложных запросов и процедур).

---

## 2. Структура файлов инфраструктуры
Рекомендуемая структура файлов в папке `infrastructure/` (или в корне проекта):
```text
infrastructure/
├── docker-compose.yml       # Основной файл оркестрации контейнеров
├── php/
│   └── Dockerfile           # Инструкции для сборки образа PHP-FPM
├── nginx/
│   └── default.conf         # Конфигурация Nginx для Symfony
└── database/
    └── init.sql             # (Опционально) SQL-скрипт для инициализации БД
```

---

## 3. Конфигурация контейнеров

### 3.1. База данных (MariaDB)
- **Образ:** `mariadb:10.11` (или новее, LTS версия).
- **Порты:** `3307:3306` (MariaDB на хосте; внутри Docker-сети — `database:3306`).
- **Переменные окружения:**
  - `MYSQL_ROOT_PASSWORD=root`
  - `MYSQL_DATABASE=charity_db`
  - `MYSQL_USER=charity_user`
  - `MYSQL_PASSWORD=secret`
- **Volumes:** Подключение локальной папки (например, `~/.charity_db_data`) для сохранения данных при перезапуске контейнеров.

### 3.2. Веб-сервер (Nginx)
- **Образ:** `nginx:alpine` (минималистичный и быстрый).
- **Порты:** `8090:80` (приложение будет доступно по адресу `http://localhost:8090`).
- **Volumes:** 
  - Исходный код проекта монтируется в `/var/www/html`.
  - Конфиг `default.conf` монтируется в `/etc/nginx/conf.d/default.conf`.
- **Конфигурация:** Настроен на перенаправление всех запросов, не являющихся файлами, на `index.php` (стандартный паттерн Front Controller для Symfony).

### 3.3. Приложение (PHP-FPM)
- **Образ:** Кастомный, собранный на базе `php:8.2-fpm`.
- **Устанавливаемые системные пакеты:** `git`, `unzip`, `libicu-dev`, `libzip-dev`, `libpng-dev` (для экспорта отчетов).
- **PHP Расширения:** 
  - `pdo_mysql` (для работы с MariaDB)
  - `intl` (для локализации и форматирования дат/валют в Symfony)
  - `zip`, `gd` (требуются для PhpSpreadsheet / PhpWord)
  - `opcache` (для производительности)
- **Утилиты:** Внутри образа устанавливается `Composer` для управления зависимостями PHP.
- **Volumes:** Исходный код монтируется в `/var/www/html`.

### 3.4. Управление БД (Adminer)
- **Образ:** `adminer:latest`.
- **Порты:** `8082:8080` (доступен по адресу `http://localhost:8082`).
- **Связь:** Подключен к той же сети, что и `database`, для быстрого доступа к СУБД без установки локальных клиентов (DBeaver/DataGrip).

---

## 4. Пример `docker-compose.yml`

```yaml
version: '3.8'

services:
  database:
    image: mariadb:10.11
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: charity_db
      MYSQL_USER: charity_user
      MYSQL_PASSWORD: secret
    ports:
      - "3307:3306"
    volumes:
      - db_data:/var/lib/mysql
    networks:
      - charity_net

  php:
    build:
      context: ./infrastructure/php
    volumes:
      - ./:/var/www/html
    networks:
      - charity_net
    depends_on:
      - database

  nginx:
    image: nginx:alpine
    ports:
      - "8090:80"
    volumes:
      - ./:/var/www/html
      - ./infrastructure/nginx/default.conf:/etc/nginx/conf.d/default.conf
    networks:
      - charity_net
    depends_on:
      - php

  adminer:
    image: adminer
    ports:
      - "8082:8080"
    networks:
      - charity_net
    depends_on:
      - database

networks:
  charity_net:
    driver: bridge

volumes:
  db_data:
```

---

## 5. Инструкция по запуску (Workflow)

1. **Сборка и запуск контейнеров:**
   ```bash
   docker-compose up -d --build
   ```
2. **Установка зависимостей Symfony:**
   ```bash
   docker-compose exec php composer install
   ```
3. **Выполнение миграций БД (создание 15 таблиц):**
   ```bash
   docker-compose exec php php bin/console doctrine:migrations:migrate
   ```
4. **Доступ к приложению:**
   - Веб-сайт: `http://localhost:8090`
   - Управление БД (Adminer): `http://localhost:8082` (Сервер: `database`, Пользователь: `charity_user`, Пароль: `secret`).

5. **Остановка окружения:**
   ```bash
   docker compose down
   ```

6. **Загрузка тестовых данных:**
   ```bash
   docker compose exec php php bin/console doctrine:fixtures:load --append --no-interaction
   ```

---

## 6. Traefik и SSL (charity.of.by)

| Домен | Сервис |
|-------|--------|
| `https://charity.of.by` | Symfony-приложение |
| `https://db.charity.of.by` | Adminer |

### Локально (встроенный Traefik, HTTPS через mkcert)
Let's Encrypt локально неприменим: домен `charity.of.by` не резолвится публично
(ACME HTTP-01/TLS-ALPN требует публичного DNS и портов 80/443). Для локального HTTPS
используется локальный CA `mkcert`.
```bash
# 1. Домены в /etc/hosts:
echo '127.0.0.1 charity.of.by db.charity.of.by' | sudo tee -a /etc/hosts

# 2. Доверить локальный CA (нужен sudo) и выпустить сертификат:
brew install mkcert
sudo mkcert -install
mkcert -cert-file infrastructure/traefik/certs/charity.of.by.pem \
       -key-file infrastructure/traefik/certs/charity.of.by-key.pem \
       charity.of.by db.charity.of.by localhost 127.0.0.1 ::1

# 3. Поднять стек:
docker compose -f docker-compose.yml -f docker-compose.local.yml up -d
# Веб-сайт:            https://charity.of.by   (HTTP -> HTTPS редирект)
# Adminer:             https://db.charity.of.by
# Traefik dashboard:   http://localhost:8080
# Fallback (nginx):    http://localhost:8090
```

> Docker Desktop (macOS/Windows): сокет демона — `$HOME/.docker/run/docker.sock`.
> При необходимости переопределите путь: `DOCKER_SOCKET=/var/run/docker.sock` (Linux Docker Engine).
> Требуется Traefik `v3.6.2+` (совместимость с Docker Engine 29 / API 1.52+).

### Production (Let's Encrypt)
```bash
ACME_EMAIL=admin@charity.of.by docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

Сертификаты: `infrastructure/traefik/letsencrypt/acme.json`

### Тестовые аккаунты
- `admin@charity.of.by` / `password123` — ROLE_ADMIN
- `manager1@charity.of.by` / `password123` — ROLE_MANAGER
- `donor@charity.of.by` / `password123` — ROLE_USER
