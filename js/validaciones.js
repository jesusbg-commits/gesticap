// Esperar a que el documento esté listo
document.addEventListener("DOMContentLoaded", function() {
    
    // Buscar el formulario de registro
    const formulario = document.querySelector("#form-registro");

    if (formulario) {
        formulario.addEventListener("submit", function(event) {
            const nombre = document.querySelector('input[name="nombre"]').value;
            const password = document.querySelector('input[name="password"]').value;
            const email = document.querySelector('input[name="email"]').value;

            // 1. Validar que el nombre no sea solo espacios
            if (nombre.trim() === "") {
                alert("Por favor, escribe tu nombre completo.");
                event.preventDefault(); // Detiene el envío del formulario
                return;
            }

            // 2. Validar que la contraseña sea segura (mínimo 6 caracteres)
            if (password.length < 6) {
                alert("La contraseña debe tener al menos 6 caracteres por seguridad.");
                event.preventDefault();
                return;
            }

            // 3. Confirmación visual antes de enviar
            console.log("Formulario validado con éxito para: " + email);
        });
    }
});