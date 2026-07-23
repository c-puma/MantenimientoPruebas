const formLogin = document.getElementById("formLogin");
const btnLogin = document.getElementById("btnLogin");
const btnEye = document.getElementById("btnEye");
const inputPassword = document.getElementById("password");
const inputUsuario = document.getElementById("usuario");

btnEye.addEventListener("click", () => {
    const icon = btnEye.querySelector("i");

    if (inputPassword.type === "password") {
        inputPassword.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        inputPassword.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
});

formLogin.addEventListener("submit", (e) => {
    const usuario = inputUsuario.value.trim();
    const password = inputPassword.value.trim();

    if (usuario === "" || password === "") {
        e.preventDefault();
        alert("Completa usuario/DNI y contraseña.");
        return;
    }

    btnLogin.classList.add("loading");
    btnLogin.innerHTML = `
        <span>Validando...</span>
        <i class="fa-solid fa-spinner"></i>
    `;
});