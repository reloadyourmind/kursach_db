---
name: charity-page-layout
description: >-
  Implements Twig page layouts for the Charity Management System using Ant Design
  5 markup and project frontend-spec. Use when the user asks to layout, style,
  redesign, or implement a specific page, template, UI screen, or migrate from
  Bootstrap to Ant Design page-by-page per the course TZ.
---

# Charity Page Layout (Ant Design + Twig)

## Scope

Post-by-post frontend implementation for Symfony MPA `kursach`. Stack: **Twig SSR**, **Ant Design 5** (CSS classes + tokens, not React), Stimulus/Vanilla JS for behavior.

Read before coding:
- `docs/frontend/frontend-spec.md` — components per page, theme tokens
- `docs/backend/backend-spec.md` — routes, controller variables
- Controller + existing template for the target page
- [reference.md](reference.md) — page inventory and Ant component map

Design philosophy adapted from [Anthropic frontend-design skill](https://github.com/anthropics/skills/blob/main/skills/frontend-design/SKILL.md): distinctive, subject-grounded, one signature element per page — **not** generic AI dashboard templates.

## Subject grounding (charity)

**Audience:** donors, fund managers, admins in Belarus/RU locale.  
**Job of UI:** inspire trust, show impact (sums, progress), make donation/CRUD obvious.

**Signature motif:** progress toward a goal (`ant-progress`) as the recurring visual anchor — not decorative gradients.

**Avoid as default:** warm cream + terracotta serif, dark mode + acid green, newspaper broadsheet — unless spec explicitly requests.

## Design tokens (mandatory)

Use these in `assets/styles/ant-theme.css`; do not invent unrelated palettes per page.

| Token | Value |
|-------|-------|
| `--ant-color-primary` | `#2563eb` |
| `--ant-color-success` | `#16a34a` |
| `--ant-color-warning` | `#d97706` |
| `--ant-color-error` | `#dc2626` |
| `--ant-border-radius` | `6px` |
| `--charity-font-display` | `'DM Sans', system-ui, sans-serif` |
| `--charity-font-body` | `'Inter', system-ui, sans-serif` |

Tier badges: Gold → `ant-tag-gold`, Silver → default, Bronze → `ant-tag-default`.

## Workflow (one page per session)

Copy and track:

```
- [ ] 1. Pick page from reference.md; note route, template, controller vars
- [ ] 2. Read frontend-spec §4 row for required Ant components
- [ ] 3. Write mini design plan (5 lines): layout, hero block, signature, motion
- [ ] 4. Self-critique plan — remove generic/template choices
- [ ] 5. Choose layout: public | dashboard | auth (create if missing)
- [ ] 6. Implement/update Twig with ant-* markup (not Bootstrap)
- [ ] 7. Add/adjust CSS in ant-theme.css or app.css (scoped classes)
- [ ] 8. Wire Stimulus/JS only if page needs interactivity (spec §5)
- [ ] 9. Symfony form_theme for forms on this page
- [ ] 10. Smoke-test: curl -s -o /dev/null -w "%{http_code}" http://localhost:8090{path}
- [ ] 11. Mark page done in reference.md checklist
```

## Process: plan before code

**Step A — Mini design plan (output to user briefly):**

1. **Layout concept** — one sentence + ASCII wireframe (max 8 lines).
2. **Ant components** — list from spec table.
3. **Signature element** — one memorable block tied to charity (e.g. live progress ring on project show).
4. **Motion** — at most one: page-load fade OR chart animate; skip if clutter.

**Step B — Critique:** If plan could apply to any SaaS admin, revise before coding.

## Twig rules

- Extend `layouts/public.html.twig`, `layouts/dashboard.html.twig`, or `layouts/auth.html.twig` — not raw `base` unless layout is new.
- Reuse `components/page_header.html.twig`, `stat_card.html.twig`, `data_table.html.twig`.
- Tables: wrap in `ant-table-wrapper` → `table.ant-table`.
- Cards: `ant-card` + `ant-card-head-title`.
- Buttons: `ant-btn ant-btn-primary`, destructive → `ant-btn-danger`.
- Grid: `ant-row` / `ant-col ant-col-24 ant-col-md-8`.
- Empty state: `ant-empty`.
- Breadcrumb: `ant-breadcrumb` on detail pages.

### Symfony Forms → Ant Form

Create or use `templates/form/ant_form_theme.html.twig`:

```twig
{# form_row: ant-form-item + ant-form-item-label + ant-form-item-control #}
```

Set in `config/packages/twig.yaml`:
```yaml
form_themes: ['form/ant_form_theme.html.twig']
```

## Bootstrap → Ant migration

When updating an existing page:

1. Replace `btn btn-*` → `ant-btn ant-btn-*`.
2. Replace `card` → `ant-card`.
3. Replace `table table-striped` → `ant-table`.
4. Replace `alert alert-*` → `ant-alert ant-alert-*`.
5. Replace `navbar navbar-*` → `ant-layout-header` + `ant-menu`.
6. Remove Bootstrap from `importmap.php` / `app.js` only after **all** pages migrated.

## JavaScript patterns

| Need | Solution |
|------|----------|
| Delete confirm | `assets/js/ant-ui.js` → `confirmDelete(message, form)` |
| Flash toast | Server-rendered `ant-alert`; optional `message.success` |
| Donor type toggle | Stimulus `donor-type` controller |
| Query builder | Keep `assets/js/query-builder.js`; style results as `ant-table` |
| Charts | Chart.js inside `ant-card`; respect `prefers-reduced-motion` |

## Page priority order

1. `layouts/*`, `base.html.twig`, `navbar`, `flash_messages`
2. Public: home → charities list/show → projects list/show → donate
3. Auth: login, register
4. Dashboard (donor)
5. Manager: dashboard → projects CRUD → volunteers → events
6. Admin: hub → users → audit → backups → reports → query builder
7. Volunteer dashboard

Full inventory: [reference.md](reference.md)

## Quality floor

- Responsive down to 320px (`ant-col-xs-24`).
- Visible `:focus-visible` on interactive elements.
- `@media (prefers-reduced-motion: reduce)` disables animations.
- `@media print` hides nav/sidebar on report pages.
- Russian UI copy; sentence case; active voice on buttons («Сохранить», not «Submit»).
- No business logic in Twig — only display vars from controller.

## Common mistakes

- Importing React antd in MPA — use CSS + markup only.
- Mixing Bootstrap and Ant on same page.
- Inline styles instead of theme tokens.
- Skipping empty/error states (`ant-empty`, `ant-result`).
- New page without matching route in controller.
- Changing controller/service when task is layout-only.

## Additional resources

- Page inventory & checklist: [reference.md](reference.md)
- Ant Design components: https://ant.design/components/overview
- Project spec: `docs/frontend/frontend-spec.md`
