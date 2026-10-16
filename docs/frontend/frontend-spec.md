# Frontend Specification: Charity Organization Management System

## 1. Обзор архитектуры (Architecture Overview)

Фронтенд — классическое многостраничное приложение (MPA). Страницы генерируются на сервере (SSR) через **Twig**. JavaScript используется точечно: интерактив (модалки, query builder, графики, динамические поля форм), печать и экспорт.

**Основные принципы:** Mobile-first, доступность (A11y), DRY через наследование Twig и переиспользуемые компоненты, единая дизайн-система в духе **Apple (Human Interface)** поверх разметки Ant Design.

## 2. Стек технологий

| Слой | Технология |
|------|------------|
| Шаблонизатор | Twig (Symfony) |
| UI-kit | Разметка **Ant Design 5** (`ant-*` классы) + **Apple-inspired** визуальный слой |
| CSS | CSS custom properties в `assets/styles/` (дизайн-система проекта) |
| JavaScript | Vanilla JS / **Symfony Stimulus** (без React/Vue) |
| Иконки | **@ant-design/icons** (SVG inline или CDN) |
| Графики | Chart.js (дашборд менеджера) |
| Формы | Symfony Forms + разметка Ant Design Form |

> **MPA + Ant Design + Apple UI:** React-компоненты antd не монтируются напрямую. Используется **разметка и CSS-классы Ant Design** (`ant-btn`, `ant-table`, `ant-card`, …) + Stimulus для поведения (Modal, Message, динамические поля). Визуальный язык — **Apple HIG**: системная типографика SF, нейтральные поверхности, единственный синий акцент, pill-кнопки, мягкие тени и «матовое стекло» (backdrop blur) в навигации.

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

**Тема проекта (charity, Apple-inspired):**

| Токен | Значение | Назначение |
|-------|----------|------------|
| `colorPrimary` | `#0071e3` (hover `#0077ed`) | акцент, действие (Apple system blue) |
| `colorSuccess` | `#248a3d` | завершённые сборы |
| `colorWarning` | `#b25000` | предупреждения |
| `colorError` | `#e30000` | ошибки, деструктивные действия |
| `colorText` | `#1d1d1f` (secondary `#6e6e73`, tertiary `#86868b`) | текст |
| `colorBorder` | `#d2d2d7` (soft `#e8e8ed`) | разделители |
| `colorBgLayout` | `#f5f5f7` | фон макета |
| `borderRadius` | `12px` (карточки `18px`, кнопки pill `980px`) | скругления |
| `fontFamily` | `-apple-system, BlinkMacSystemFont, 'SF Pro Text', 'Helvetica Neue', …` | системная типографика SF |

Особенности визуального слоя: матовое стекло в шапке и сайдбаре (`backdrop-filter: saturate(180%) blur(20px)`), мягкие тени, увеличенные межбуквенные интервалы заголовков (`letter-spacing: -0.02em`), единственный синий акцент вместо палитры Ant Design. Разметка `ant-*` при этом сохраняется.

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
