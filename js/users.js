const toggleForms = document.querySelectorAll(".toggle-form");

toggleForms.forEach(function (form) {

    form.addEventListener("submit", function (event) {

        const confirmed = confirm(
            "Are you sure you want to change this account's status?"
        );

        if (!confirmed) {
            event.preventDefault();
        }

    });

});