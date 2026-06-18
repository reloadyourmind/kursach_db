const appRoot = document.getElementById('query-builder-app');
const builderForm = document.getElementById('query-builder-form');
const rawForm = document.getElementById('query-raw-form');
const conditionsContainer = document.getElementById('conditions-container');
const addConditionButton = document.getElementById('add-condition');
const resultsContainer = document.getElementById('query-results');
const resultsSection = document.getElementById('query-results-section');
const executeUrl = appRoot?.dataset.executeUrl ?? '/admin/query-builder/execute';

const operators = ['=', '>', '<', 'LIKE'];

function createConditionRow() {
    const row = document.createElement('div');
    row.className = 'query-condition-row condition-row';
    row.innerHTML = `
        <input type="text" class="admin-form-item input" placeholder="Поле" data-field="column" style="height:40px;padding:0 12px;border:1px solid #d9d9d9;border-radius:10px;">
        <select data-field="operator" style="height:40px;padding:0 12px;border:1px solid #d9d9d9;border-radius:10px;">
            ${operators.map((op) => `<option value="${op}">${op}</option>`).join('')}
        </select>
        <input type="text" placeholder="Значение" data-field="value" style="height:40px;padding:0 12px;border:1px solid #d9d9d9;border-radius:10px;">
        <button type="button" class="ant-btn ant-btn-default ant-btn-sm" data-action="remove" aria-label="Удалить условие">&times;</button>
    `;

    row.querySelector('[data-action="remove"]')?.addEventListener('click', () => row.remove());

    return row;
}

function renderResults(payload, responseOk) {
    resultsSection.hidden = false;

    if (!responseOk) {
        resultsContainer.innerHTML = `<div class="ant-alert ant-alert-error">${payload.error ?? 'Ошибка запроса'}</div>`;
        return;
    }

    if (!payload.rows?.length) {
        resultsContainer.innerHTML = '<div class="ant-empty">Нет данных.</div>';
        return;
    }

    const headers = Object.keys(payload.rows[0]);
    resultsContainer.innerHTML = `
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr>${headers.map((h) => `<th>${escapeHtml(h)}</th>`).join('')}</tr></thead>
                <tbody>
                    ${payload.rows.map((row) => `<tr>${headers.map((h) => `<td>${escapeHtml(String(row[h] ?? ''))}</td>`).join('')}</tr>`).join('')}
                </tbody>
            </table>
        </div>
        <p style="font-size:13px;color:var(--ant-color-text-tertiary);margin:12px 0 0;">Строк: ${payload.rows.length}</p>
    `;
}

function escapeHtml(value) {
    return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

async function postQuery(body) {
    const response = await fetch(executeUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    });

    const payload = await response.json();
    renderResults(payload, response.ok);
}

addConditionButton?.addEventListener('click', () => {
    conditionsContainer?.appendChild(createConditionRow());
});

builderForm?.addEventListener('submit', async (event) => {
    event.preventDefault();

    const table = document.getElementById('query-table')?.value ?? '';
    const conditions = [...conditionsContainer.querySelectorAll('.condition-row')].map((row) => ({
        column: row.querySelector('[data-field="column"]')?.value ?? '',
        operator: row.querySelector('[data-field="operator"]')?.value ?? '=',
        value: row.querySelector('[data-field="value"]')?.value ?? '',
    }));

    await postQuery({ table, conditions });
});

rawForm?.addEventListener('submit', async (event) => {
    event.preventDefault();

    const sql = document.getElementById('query-sql')?.value ?? '';
    await postQuery({ sql });
});

appRoot?.querySelectorAll('[data-tab]').forEach((tabButton) => {
    tabButton.addEventListener('click', () => {
        const tab = tabButton.dataset.tab;

        appRoot.querySelectorAll('[data-tab]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.tab === tab);
            btn.setAttribute('aria-selected', btn.dataset.tab === tab ? 'true' : 'false');
        });

        appRoot.querySelectorAll('[data-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.panel !== tab;
        });
    });
});

if (conditionsContainer && conditionsContainer.childElementCount === 0) {
    conditionsContainer.appendChild(createConditionRow());
}
