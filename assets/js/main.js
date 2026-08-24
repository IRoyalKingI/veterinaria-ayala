// ============================================================
// assets/js/main.js
// Scripts generales del sistema Veterinaria Ayala
// ============================================================

/**
 * Cierra automÃ¡ticamente las alertas despuÃ©s de 5 segundos
 */
document.addEventListener('DOMContentLoaded', function () {

    // Auto-cierre de alertas
    const alertas = document.querySelectorAll('.alerta');
    alertas.forEach(function (alerta) {
        setTimeout(function () {
            alerta.style.transition = 'opacity 0.5s ease';
            alerta.style.opacity = '0';
            setTimeout(function () {
                alerta.remove();
            }, 500);
        }, 5000);
    });

    // Resaltar enlace activo del sidebar basado en la URL actual
    const enlacesSidebar = document.querySelectorAll('.sidebar-enlace');
    const rutaActual = window.location.pathname;

    enlacesSidebar.forEach(function (enlace) {
        if (enlace.getAttribute('href') === rutaActual) {
            enlace.classList.add('activo');
        }
    });

    // Control de Sidebar en mÃ³viles
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.add('abierto');
        });
    }

    if (closeBtn && sidebar) {
        closeBtn.addEventListener('click', function () {
            sidebar.classList.remove('abierto');
        });
    }

});


