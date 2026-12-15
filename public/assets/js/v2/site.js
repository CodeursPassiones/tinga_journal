/* Design v2 : menu mobile accessible au clavier (bouton, aria-expanded, Echap). */
(function () {
    "use strict";

    document.body.classList.add("tg-js");

    var button = document.querySelector("[data-tg-burger]");
    var nav = document.getElementById("tg-nav");
    if (!button || !nav) {
        return;
    }

    function setOpen(open) {
        nav.classList.toggle("is-open", open);
        button.setAttribute("aria-expanded", open ? "true" : "false");
        button.textContent = open ? "Fermer" : "Menu";
    }

    button.addEventListener("click", function () {
        setOpen(button.getAttribute("aria-expanded") !== "true");
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && button.getAttribute("aria-expanded") === "true") {
            setOpen(false);
            button.focus();
        }
    });

    // Un lien du menu ouvert referme le menu (navigation interne a la page).
    nav.addEventListener("click", function (event) {
        if (event.target.closest("a")) {
            setOpen(false);
        }
    });
})();
