// ==========================================
// DUARTE SMART TECHNOLOGY
// Interações do painel administrativo
// ==========================================

document.addEventListener("DOMContentLoaded", function () {

    const dropdowns = document.querySelectorAll(
        ".dropdown-toggle"
    );

    dropdowns.forEach(function (botao) {

        botao.addEventListener("click", function () {

            const menu = this.closest(".menu-dropdown");

            if (!menu) return;

            const estavaAberto = menu.classList.contains("open");

            // Fechar os outros menus
            document.querySelectorAll(".menu-dropdown")
                .forEach(function (item) {

                    item.classList.remove("open");

                    const toggle = item.querySelector(
                        ".dropdown-toggle"
                    );

                    if (toggle) {
                        toggle.setAttribute("aria-expanded", "false");
                    }

                });

            // Abrir o menu selecionado
            if (!estavaAberto) {

                menu.classList.add("open");

                this.setAttribute("aria-expanded", "true");

            }

        });

    });

});