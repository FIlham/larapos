import * as bootstrap from 'bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    // Initialize all dropdowns
    document.querySelectorAll('.dropdown-toggle').forEach(element => {
        new bootstrap.Dropdown(element);
    });
});
