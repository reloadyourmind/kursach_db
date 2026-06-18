# Frontend Specification: Charity Organization Management System

## 1. Обзор архитектуры (Architecture Overview)

Фронтенд — классическое многостраничное приложение (MPA). Страницы генерируются на сервере (SSR) через **Twig**. JavaScript используется точечно: интерактив (модалки, query builder, графики, динамические поля форм), печать и экспорт.

**Основные принципы:** Mobile-first, доступность (A11y), DRY через наследование Twig и переиспользуемые компоненты, единая дизайн-система **Ant Design**.

## 2. Стек технологий

| Слой | Технология |
|------|------------|
| Шаблонизатор | Twig (Symfony) |
| UI-kit | **Ant Design 5** — компоненты, токены, сетка, типографика |
| CSS | Ant Design CSS variables + `assets/styles/` (тема проекта) |
| JavaScript | Vanilla JS / **Symfony Stimulus** (без React/Vue) |
| Иконки | **@ant-design/icons** (SVG inline или CDN) |
| Графики | Chart.js (дашборд менеджера) |
| Формы | Symfony Forms + разметка Ant Design Form |

> **MPA + Ant Design:** React-компоненты antd не монтируются напрямую. Используется **разметка и CSS-классы Ant Design** (`ant-btn`, `ant-table`, `ant-card`, …) + Stimulus для поведения (Modal, Message, динамические поля). Визуальный язык и UX-паттерны — строго по [Ant Design](https://ant.design/).

### 2.1. Подключение Ant Design

```
assets/
├── styles/
│   ├── ant-theme.css      # CSS-переменные темы (colorPrimary, borderRadius, …)
│   └── app.css            # доп. стили проекта, @media print
├── js/
│   ├── ant-ui.js          # хелперы: message, modal confirm, table empty state
│   └── controllers/       # Stimulus-контроллеры
└── app.js                 # entrypoint (importmap)
```

**CDN (dev fallback):** `antd/dist/reset.css` + `@ant-design/icons` при отсутствии npm-сборки.

**Тема проекта (charity):**

| Токен | Значение | Назначение |
|-------|----------|------------|
| `colorPrimary` | `#1677ff` → кастом `#2563eb` | доверие, действие |
| `colorSuccess` | `#52c41a` | завершённые сборы |
| `colorWarning` | `#faad14` | tier Silver, предупреждения |
| `colorError` | `#ff4d4f` | ошибки, деструктивные действия |
| `borderRadius` | `6px` | карточки, кнопки |
| `fontFamily` | `'Inter', system-ui, sans-serif` | основной текст |

Display-заголовки публичной части — отдельный акцентный шрифт (см. skill `charity-page-layout`).

## 3. Структура шаблонов (Twig)

```
templates/
├── base.html.twig              # Layout: ant-layout, header, content, footer
├── layouts/
│   ├── public.html.twig        # Публичные страницы
│   ├── dashboard.html.twig     # Кабинеты (donor, manager, admin)
│   └── auth.html.twig          # Login / register (центрированная ant-card)
├── components/
│   ├── navbar.html.twig        # ant-menu horizontal
│   ├── footer.html.twig
│   ├── flash_messages.html.twig # ant-message / ant-alert
│   ├── charity_card.html.twig  # ant-card
│   ├── page_header.html.twig   # ant-page-header
│   ├── stat_card.html.twig     # ant-statistic
│   ├── data_table.html.twig    # ant-table wrapper
│   └── crud_macros.html.twig
├── public/                     # Гости, каталоги
├── dashboard/                  # Личный кабинет донора
├── manager/                    # Панель менеджера
├── admin/                      # Панель администратора
├── volunteer/                  # Кабинет волонтёра
└── security/                   # Login, register
```

## 4. Пользовательский интерфейс (UI) и роли

### 4.1. Публичная часть (гости и ROLE_USER)

| Страница | Маршрут | Ant Design компоненты |
|----------|---------|------------------------|
| Главная | `/` | `Row`/`Col`, `Card`, `Statistic`, `Button` (primary), `Progress` |
| Каталог фондов | `/charities` | `Form` (inline filter), `Card` grid, `Tag` (категории) |
| Страница фонда | `/charities/{id}` | `PageHeader`, `Tag`, `List`, `Breadcrumb` |
| Каталог проектов | `/projects` | `Form` (filter), `Card`, `Progress`, `Button` |
| Страница проекта | `/projects/{id}` | `PageHeader`, `Progress`, `Descriptions` |
| Пожертвование | `/donate/{id}` | `Form`, `InputNumber`, `Radio`, условные поля (Stimulus) |
| Личный кабинет | `/dashboard` | `Statistic`, `Badge` (tier), `Table` |

### 4.2. Панель менеджера (ROLE_MANAGER)

| Страница | Маршрут | Ant Design компоненты |
|----------|---------|------------------------|
| Дашборд | `/manager` | `Statistic`, `Card`, Chart.js в `Card`, `Table` |
| CRUD проектов | `/manager/projects` | `Table`, `Button`, `Modal` (delete confirm) |
| CRUD волонтёров | `/manager/volunteers` | `Table`, `Form` |
| CRUD мероприятий | `/manager/events` | `Table`, `Form`, `DatePicker` markup |

Layout: `ant-layout-sider` + `ant-menu` для навигации менеджера.

### 4.3. Панель администратора (ROLE_ADMIN)

| Страница | Маршрут | Ant Design компоненты |
|----------|---------|------------------------|
| Хаб | `/admin` | `Card` grid (quick links) |
| Пользователи | `/admin/users` | `Table`, `Tag` (роли), `Form` |
| Журнал аудита | `/admin/audit-logs` | `Table`, `Pagination` |
| Бэкапы | `/admin/backups` | `Table`, `Button`, `Popconfirm` |
| Отчёты | `/admin/reports` | `Table`, `DatePicker`, `Button`, print |
| Query builder | `/admin/query-builder` | `Select`, `Form` (dynamic), `Table` (results) |

Layout: `ant-layout` с боковым `ant-menu` (admin sidebar).

### 4.4. Прочие страницы

| Страница | Маршрут |
|----------|---------|
| Вход | `/login` |
| Регистрация донора | `/register` |
| Регистрация волонтёра | `/register/volunteer` |
| Кабинет волонтёра | `/volunteer` |

## 5. Специфичные интерактивные элементы (JavaScript)

### 5.1. Конструктор динамических запросов

- `Select` — таблица; кнопка «Добавить условие» — `Form.List` pattern (JS).
- Fetch POST → JSON → рендер `ant-table` в `#query-results`.
- Ошибки — `ant-alert type="error"`.

### 5.2. Печать и экспорт

- `@media print`: скрыть `.ant-layout-header`, `.ant-layout-sider`, `.no-print`.
- Кнопка «Печать» — `window.print()` (`data-print`).
- Экспорт — ссылки на `/admin/report/export/excel`, `/admin/report/export/word`.

### 5.3. UX-паттерны Ant Design

| Паттерн | Реализация |
|---------|------------|
| Flash / уведомления | `ant-alert` в шаблоне + опционально `message.success()` в JS |
| Подтверждение удаления | `Modal.confirm` (ant-ui.js) или `Popconfirm` markup |
| Пустые состояния | `ant-empty` |
| Загрузка | `ant-spin` (при AJAX) |
| Динамические поля формы | Stimulus controller `donor-type` |

## 6. Вёрстка по ТЗ

Постраничная реализация — через skill **`.cursor/skills/charity-page-layout/`**:

1. Выбрать страницу из `reference.md` (инвентарь маршрутов).
2. Сверить с §4 данного документа.
3. Следовать workflow skill: дизайн-план → Twig + Ant markup → smoke-test.

**Порядок приоритета:** public → auth → dashboard → manager → admin.

## 7. Критерии готовности страницы

- [ ] Наследует правильный layout (`public` / `dashboard` / `auth`).
- [ ] Использует Ant Design классы, не Bootstrap.
- [ ] Адаптивность: `ant-col-xs-24 ant-col-md-12` и аналоги.
- [ ] Flash-сообщения через `components/flash_messages.html.twig`.
- [ ] Формы Symfony с `form_theme` → Ant Form layout.
- [ ] A11y: focus visible, `aria-label` на icon-only кнопках.
- [ ] `@media print` для отчётов.
- [ ] HTTP 200 на маршруте (curl smoke-test).
