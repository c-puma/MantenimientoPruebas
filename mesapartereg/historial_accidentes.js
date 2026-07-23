document.addEventListener("DOMContentLoaded", () => {
    const modal = document.getElementById("modalDetalle");
    const btnCerrarModal = document.getElementById("btnCerrarModal");
    const btnCerrarModal2 = document.getElementById("btnCerrarModal2");
    const botonesDetalle = document.querySelectorAll(".btn-detail");

    const modalCodigo = document.getElementById("modalCodigo");
    const modalRecepcion = document.getElementById("modalRecepcion");
    const modalEstado = document.getElementById("modalEstado");
    const modalDni = document.getElementById("modalDni");
    const modalNombres = document.getElementById("modalNombres");
    const modalEmpresa = document.getElementById("modalEmpresa");
    const modalRuc = document.getElementById("modalRuc");
    const modalFechaAccidente = document.getElementById("modalFechaAccidente");
    const modalHoraAccidente = document.getElementById("modalHoraAccidente");
    const modalLugar = document.getElementById("modalLugar");
    const modalDescripcion = document.getElementById("modalDescripcion");
    const modalCreado = document.getElementById("modalCreado");
    const modalFechaRegistro = document.getElementById("modalFechaRegistro");
    const modalArchivo = document.getElementById("modalArchivo");

    function abrirModal() {
        modal.classList.add("show");
        document.body.style.overflow = "hidden";
    }

    function cerrarModal() {
        modal.classList.remove("show");
        document.body.style.overflow = "";
    }

    botonesDetalle.forEach(btn => {
        btn.addEventListener("click", () => {
            modalCodigo.textContent = btn.dataset.codigo || "0000";
            modalRecepcion.textContent = btn.dataset.recepcion || "-";
            modalEstado.textContent = btn.dataset.estado || "-";
            modalDni.textContent = btn.dataset.dni || "-";
            modalNombres.textContent = btn.dataset.nombres || "-";
            modalEmpresa.textContent = btn.dataset.empresa || "-";
            modalRuc.textContent = btn.dataset.ruc || "-";
            modalFechaAccidente.textContent = btn.dataset.fechaAccidente || "-";
            modalHoraAccidente.textContent = btn.dataset.horaAccidente || "-";
            modalLugar.textContent = btn.dataset.lugar || "-";
            modalDescripcion.textContent = btn.dataset.descripcion || "-";
            modalCreado.textContent = btn.dataset.creado || "-";
            modalFechaRegistro.textContent = btn.dataset.fechaRegistro || "-";

            const archivo = btn.dataset.archivo || "";

            if (archivo.trim() !== "") {
                modalArchivo.href = archivo;
                modalArchivo.classList.remove("disabled");
                modalArchivo.innerHTML = `
                    <i class="fa-solid fa-file-lines"></i>
                    Ver archivo
                `;
            } else {
                modalArchivo.href = "#";
                modalArchivo.classList.add("disabled");
                modalArchivo.innerHTML = `
                    <i class="fa-solid fa-ban"></i>
                    Sin archivo
                `;
            }

            abrirModal();
        });
    });

    btnCerrarModal.addEventListener("click", cerrarModal);
    btnCerrarModal2.addEventListener("click", cerrarModal);

    modal.addEventListener("click", (e) => {
        if (e.target === modal) {
            cerrarModal();
        }
    });

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && modal.classList.contains("show")) {
            cerrarModal();
        }
    });

    const q = document.getElementById("q");

    if (q) {
        q.addEventListener("input", () => {
            q.value = q.value.toUpperCase();
        });
    }
});