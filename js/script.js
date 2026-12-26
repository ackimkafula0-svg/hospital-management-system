const showPassword = document.getElementById("showPassword");

const password = document.getElementById("password");

showPassword.addEventListener("change", function () {

    if (showPassword.checked) {
        password.type = "text";
    } else {
        password.type = "password";
    }

});