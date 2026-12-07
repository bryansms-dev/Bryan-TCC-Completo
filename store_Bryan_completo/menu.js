(function () {
    const botao = document.querySelector(".menu-toggle");
    const nav = document.querySelector("header nav");

    /
    if (!botao || !nav) return;

    function abrirMenu() {
        nav.classList.add("open");
        botao.setAttriburia-expanded", "true");
        botao.setAttribute("aria-label", "Fechar menu");
        botao.textContent = "✕";
    }

    function fecharMenu() {
        nav.classList.remove("open");
        botao.setAttribute("aria-expanded", "false");
        botao.setAttribute("aria-label", "Abrir menu");
        botao.textContent = "☰";
    }

    
    botao.addEventListener("click", () => {
        if (nav.classList.contains("open")) {
            fecharMenu();
        } else {
            abrirMenu();
        }
    });

    
    nav.querySelectorAll("a").forEach(link => {
        link.addEventListener("click", fecharMenu);
    });

    
    document.addEventListener("keydown", evento => {
        if (evento.key === "Escape") fecharMenu();
    });


    window.addEventListener("resize", () => {
        if (window.innerWidth > 900) fecharMenu();
    });
})();


document.addEventListener("submit", evento => {
    const mensagem = evento.target && evento.target.dataset ? evento.target.dataset.confirm : "";
    if (mensagem && !window.confirm(mensagem)) {
        evento.preventDefault();
    }
});
