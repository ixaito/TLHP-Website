
document.addEventListener("DOMContentLoaded", function () {
    const loginTab = document.getElementById("loginTab");
    const registerTab = document.getElementById("registerTab");
    const loginForm = document.getElementById("loginForm");
    const registerForm = document.getElementById("registerForm");

    if (!loginTab || !registerTab || !loginForm || !registerForm) return;

    loginTab.addEventListener("click", () => {
        loginForm.classList.remove("d-none");
        registerForm.classList.add("d-none");

        loginTab.classList.add("btn-dark-custom");
        loginTab.classList.remove("btn-outline-dark");
        registerTab.classList.remove("btn-dark-custom");
        registerTab.classList.add("btn-outline-dark");
    });

    registerTab.addEventListener("click", () => {
        registerForm.classList.remove("d-none");
        loginForm.classList.add("d-none");

        registerTab.classList.add("btn-dark-custom");
        registerTab.classList.remove("btn-outline-dark");
        loginTab.classList.remove("btn-dark-custom");
        loginTab.classList.add("btn-outline-dark");
    });
});
