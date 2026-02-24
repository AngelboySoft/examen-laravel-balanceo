document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const errorDiv = document.getElementById('mensajeError');

    // Detectamos la URL base dinámicamente
    const currentPath = window.location.pathname.replace('index.html', '').replace(/\/$/, "");
    const API_URL = `${window.location.origin}/examen-laravel/public/api/login`;

    console.log("Sistema listo. Endpoint forzado en:", API_URL);

    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            console.log("Enviando credenciales...");

            const loginValue = document.getElementById('login').value;
            const passwordValue = document.getElementById('password').value;

            // Limpiamos errores previos
            errorDiv.classList.add('d-none');
            errorDiv.innerText = "";

            try {
                const response = await axios.post(API_URL, {
                    login: loginValue,
                    password: passwordValue
                });

                console.log("Respuesta del servidor:", response.data);

                if (response.data.res) {
                    sessionStorage.setItem('usuario', JSON.stringify(response.data.usuario));
                    sessionStorage.setItem('lastActivity', Date.now());
                    alert('¡Bienvenido!');
                    window.location.href = 'dashboard.html';
                }
            } catch (error) {
                console.error("Error detallado:", error);
                errorDiv.classList.remove('d-none');

                if (error.response) {
                    errorDiv.innerText = error.response.data.mensaje || "Error en el servidor";
                } else if (error.request) {
                    errorDiv.innerText = "No hay respuesta del servidor. Revisa si Apache está activo.";
                } else {
                    errorDiv.innerText = "Error al configurar la petición: " + error.message;
                }
            }
        });
    }
});