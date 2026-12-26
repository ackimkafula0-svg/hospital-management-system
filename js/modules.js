// Confirmation is a usability feature; all security checks are still done by PHP.
document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Check date inputs when a browser supports built-in form validation.
document.querySelectorAll('input[type="date"]').forEach(function (input) {
    input.addEventListener("change", function () {
        input.setCustomValidity("");
        if (input.max && input.value > input.max) {
            input.setCustomValidity("Choose a date on or before " + input.max + ".");
        } else if (input.min && input.value < input.min) {
            input.setCustomValidity("Choose a date on or after " + input.min + ".");
        }
    });
});
