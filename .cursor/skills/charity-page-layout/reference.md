# Page Inventory — Charity Frontend

Mark `[x]` when page meets skill quality floor (Ant Design, layout, smoke-test 200).

## Layouts & shared components

| Done | File | Notes |
|------|------|-------|
| [x] | `templates/base.html.twig` | ant-layout shell, fonts, ant CSS |
| [x] | `templates/layouts/public.html.twig` | public wrapper |
| [x] | `templates/layouts/dashboard.html.twig` | sider + content for manager/admin |
| [ ] | `templates/layouts/auth.html.twig` | centered ant-card |
| [x] | `templates/components/navbar.html.twig` | ant-menu |
| [x] | `templates/components/footer.html.twig` | |
| [x] | `templates/components/flash_messages.html.twig` | ant-alert |
| [ ] | `templates/components/page_header.html.twig` | ant-page-header |
| [x] | `templates/components/stat_card.html.twig` | ant-statistic |
| [ ] | `templates/components/data_table.html.twig` | ant-table wrapper |
| [ ] | `templates/form/ant_form_theme.html.twig` | Symfony → Ant Form |
| [x] | `assets/styles/ant-theme.css` | CSS variables |

## Public

| Done | Route | Template | Controller vars |
|------|-------|----------|-----------------|
| [x] | `/` | `public/home/index.html.twig` | `stats`, `popularProjects` |
| [ ] | `/charities` | `public/charity/list.html.twig` | `charities`, `filterForm` |
| [ ] | `/charities/{id}` | `public/charity/show.html.twig` | `charity` |
| [ ] | `/projects` | `public/project/list.html.twig` | `projects`, `filterForm` |
| [ ] | `/projects/{id}` | `public/project/show.html.twig` | `project`, `completionPct`, `isActive` |
| [ ] | `/donate/{projectId}` | `public/project/donate.html.twig` | `project`, `form` |

**Ant focus:** Card grid, Progress, Statistic, inline Filter Form.

## Auth

| Done | Route | Template |
|------|-------|----------|
| [ ] | `/login` | `security/login.html.twig` |
| [ ] | `/register` | `security/register.html.twig` |
| [ ] | `/register/volunteer` | `volunteer/register.html.twig` |

**Ant focus:** `auth` layout, ant-card, ant-form, ant-input-password.

## Donor cabinet

| Done | Route | Template | Controller vars |
|------|-------|----------|-----------------|
| [ ] | `/dashboard` | `dashboard/index.html.twig` | `donor`, `donations`, `tier`, `totalDonated` |

**Ant focus:** Statistic row, Tag (tier), Table history.

## Manager

| Done | Route | Template |
|------|-------|----------|
| [x] | `/manager` | `manager/dashboard/index.html.twig` |
| [ ] | `/manager/projects` | `manager/project/index.html.twig` |
| [ ] | `/manager/projects/new` | `manager/project/form.html.twig` |
| [ ] | `/manager/projects/{id}/edit` | `manager/project/form.html.twig` |
| [ ] | `/manager/volunteers` | `manager/volunteer/index.html.twig` |
| [ ] | `/manager/volunteers/new` | `manager/volunteer/form.html.twig` |
| [ ] | `/manager/volunteers/{id}/edit` | `manager/volunteer/form.html.twig` |
| [ ] | `/manager/events` | `manager/event/index.html.twig` |
| [ ] | `/manager/events/new` | `manager/event/form.html.twig` |
| [ ] | `/manager/events/{id}/edit` | `manager/event/form.html.twig` |

**Ant focus:** dashboard sider menu, Chart in Card, Table + Popconfirm delete.

## Admin

| Done | Route | Template |
|------|-------|----------|
| [x] | `/admin` | `admin/dashboard/index.html.twig` |
| [ ] | `/admin/users` | `admin/user/index.html.twig` |
| [ ] | `/admin/users/{id}/edit` | `admin/user/edit.html.twig` |
| [ ] | `/admin/audit-logs` | `admin/audit_log/index.html.twig` |
| [ ] | `/admin/backups` | `admin/backup/index.html.twig` |
| [ ] | `/admin/reports` | `admin/report/index.html.twig` |
| [ ] | `/admin/query-builder` | `admin/query_builder/index.html.twig` |

**Ant focus:** Card hub, Table + Pagination, Popconfirm restore, print toolbar.

## Volunteer

| Done | Route | Template |
|------|-------|----------|
| [ ] | `/volunteer` | `volunteer/dashboard/index.html.twig` |

## Ant component cheat sheet

| Spec need | Ant class / component |
|-----------|----------------------|
| Primary action | `ant-btn ant-btn-primary` |
| Secondary | `ant-btn ant-btn-default` |
| Danger | `ant-btn ant-btn-primary ant-btn-danger` |
| Data list | `ant-table` |
| Filter bar | `ant-form ant-form-inline` |
| Metric | `ant-statistic` |
| Category | `ant-tag` |
| Fundraising progress | `ant-progress ant-progress-line` |
| Confirm delete | `Popconfirm` markup or Modal.confirm |
| No data | `ant-empty` |
| Page title | `ant-page-header` |
| Side nav | `ant-layout-sider` + `ant-menu ant-menu-inline` |

## Smoke-test commands

```bash
# Public
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/charities
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/projects

# Auth (expect 200)
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/login

# Protected (expect 302 without session)
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/dashboard
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/manager
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/admin
```
