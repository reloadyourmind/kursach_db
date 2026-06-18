import './stimulus_bootstrap.js';
import 'bootstrap/dist/css/bootstrap.min.css';
import './styles/ant-theme.css';
import './styles/dashboard.css';
import './styles/app.css';
import 'bootstrap';
import './js/dashboard-charts.js';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });
});
