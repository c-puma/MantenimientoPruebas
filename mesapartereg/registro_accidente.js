document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formAccidente");
    const btnGuardar = document.getElementById("btnGuardar");

    const dni = document.getElementById("dni");
    const ruc = document.getElementById("ruc");
    const nombres = document.getElementById("nombres_apellidos");
    const empresa = document.getElementById("empresa");
    const lugar = document.getElementById("lugar_accidente");
    const descripcion = document.getElementById("descripcion_accidente");
    const contadorDescripcion = document.getElementById("contadorDescripcion");

    const uploadBox = document.getElementById("uploadBox");
    const archivo = document.getElementById("archivo_formulario");
    const fileName = document.getElementById("fileName");

    function soloNumeros(input, max) {
        input.addEventListener("input", () => {
            input.value = input.value.replace(/\D/g, "").slice(0, max);
        });
    }

    function mayusculas(input) {
        input.addEventListener("input", () => {
            const start = input.selectionStart;
            const end = input.selectionEnd;
            input.value = input.value.toUpperCase();
            input.setSelectionRange(start, end);
        });
    }

    function marcarError(input, condicion) {
        if (condicion) {
            input.classList.add("invalid");
            return true;
        }

        input.classList.remove("invalid");
        return false;
    }

    soloNumeros(dni, 8);
    soloNumeros(ruc, 11);

    mayusculas(nombres);
    mayusculas(empresa);
    mayusculas(lugar);

    function actualizarContador() {
        contadorDescripcion.textContent = descripcion.value.length;
    }

    descripcion.addEventListener("input", actualizarContador);
    actualizarContador();

    archivo.addEventListener("change", () => {
        if (archivo.files.length > 0) {
            const file = archivo.files[0];
            const sizeMB = file.size / 1024 / 1024;

            if (sizeMB > 8) {
                alert("El archivo supera los 8 MB.");
                archivo.value = "";
                fileName.textContent = "Ningún archivo seleccionado";
                return;
            }

            fileName.textContent = file.name;
        } else {
            fileName.textContent = "Ningún archivo seleccionado";
        }
    });

    ["dragenter", "dragover"].forEach(eventName => {
        uploadBox.addEventListener(eventName, (e) => {
            e.preventDefault();
            uploadBox.classList.add("dragover");
        });
    });

    ["dragleave", "drop"].forEach(eventName => {
        uploadBox.addEventListener(eventName, (e) => {
            e.preventDefault();
            uploadBox.classList.remove("dragover");
        });
    });

    form.addEventListener("submit", (e) => {
        let hayError = false;

        hayError = marcarError(dni, dni.value.trim().length !== 8) || hayError;
        hayError = marcarError(ruc, ruc.value.trim().length !== 11) || hayError;
        hayError = marcarError(nombres, nombres.value.trim() === "") || hayError;
        hayError = marcarError(empresa, empresa.value.trim() === "") || hayError;
        hayError = marcarError(descripcion, descripcion.value.trim() === "") || hayError;

        if (hayError) {
            e.preventDefault();
            alert("Revisa los campos obligatorios. Hay datos incompletos.");
            return;
        }

        btnGuardar.classList.add("loading");
        btnGuardar.innerHTML = `
            <i class="fa-solid fa-spinner"></i>
            Guardando...
        `;
    });
});