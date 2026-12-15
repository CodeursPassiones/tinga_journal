/* Administration - design v2 (issue #16).
 * Remplace, sans Bootstrap, select2, Summernote ni FilePond, les comportements dont
 * dependaient les vues admin d'origine, avec les memes hooks :
 *  - modales      : data-toggle="modal" data-target="#id" / data-dismiss="modal"
 *  - menu mobile  : #tgAdminMenuBtn / #tg-ad-side
 *  - metadonnees  : #articleMetadataForm / #articleMetadataBtn (equivaut a app-js/admin/article/metadata.js)
 *  - fichiers     : #articleFilesForm / #articleFilesBtn (equivaut a app-js/admin/article/files.js)
 * Les formulaires CRUD (#modelAddForm, .modelUpdateForm, .modelDeleteBtn) restent geres par app-js/crud/*.js. */
"use strict";

(function () {
    document.body.classList.add("tg-js");

    /* ---------- Barre laterale repliable (mobile) ---------- */
    var menuBtn = document.getElementById("tgAdminMenuBtn");
    var side = document.getElementById("tg-ad-side");
    function setMenu(open) {
        if (!menuBtn || !side) return;
        side.classList.toggle("is-open", open);
        menuBtn.setAttribute("aria-expanded", open ? "true" : "false");
    }
    if (menuBtn && side) {
        menuBtn.addEventListener("click", function () {
            setMenu(menuBtn.getAttribute("aria-expanded") !== "true");
        });
        // Échap ferme le menu, que le focus soit sur le bouton ou dans le menu
        // (une modale ouverte garde la priorité).
        document.addEventListener("keydown", function (e) {
            if (
                e.key === "Escape" &&
                side.classList.contains("is-open") &&
                !document.body.classList.contains("tg-modal-open") &&
                !document.querySelector(".swal2-container")
            ) {
                setMenu(false);
                menuBtn.focus();
            }
        });
    }

    /* ---------- Modales ---------- */
    var FOCUSABLE =
        'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    var openModal = null;
    var lastTrigger = null;

    function showModal(modal, trigger) {
        if (!modal) return;
        if (openModal) hideModal(openModal, false);
        lastTrigger = trigger || null;
        modal.hidden = false;
        document.body.classList.add("tg-modal-open");
        openModal = modal;
        var first = modal.querySelector(
            "input:not([type=hidden]):not([disabled]), select, textarea"
        );
        (first || modal).focus();
    }
    function hideModal(modal, restore) {
        modal.hidden = true;
        document.body.classList.remove("tg-modal-open");
        openModal = null;
        if (restore !== false && lastTrigger) lastTrigger.focus();
    }

    document.addEventListener("click", function (e) {
        var opener = e.target.closest('[data-toggle="modal"]');
        if (opener) {
            var target = opener.getAttribute("data-target");
            var modal = target ? document.querySelector(target) : null;
            if (modal) {
                e.preventDefault();
                showModal(modal, opener);
            }
            return;
        }
        var closer = e.target.closest('[data-dismiss="modal"]');
        if (closer) {
            e.preventDefault();
            var m = closer.closest(".tg-modal");
            if (m) hideModal(m);
            return;
        }
        if (e.target.classList && e.target.classList.contains("tg-modal")) {
            hideModal(e.target);
        }
    });

    document.addEventListener("keydown", function (e) {
        if (!openModal) return;
        if (e.key === "Escape") {
            hideModal(openModal);
            return;
        }
        if (e.key === "Tab") {
            var items = Array.prototype.filter.call(
                openModal.querySelectorAll(FOCUSABLE),
                function (el) {
                    return el.offsetParent !== null;
                }
            );
            if (!items.length) return;
            var first = items[0];
            var last = items[items.length - 1];
            if (e.shiftKey && (document.activeElement === first || document.activeElement === openModal)) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    /* ---------- Article : metadonnees ---------- */
    document.addEventListener("DOMContentLoaded", function () {
        var metaForm = document.querySelector("#articleMetadataForm");
        if (metaForm) {
            var metaBtn = metaForm.querySelector("#articleMetadataBtn");
            metaBtn.addEventListener("click", function (e) {
                e.preventDefault();
                AppModules.submitFromBtn(
                    metaBtn,
                    new FormData(metaForm),
                    metaForm.getAttribute("data-store-url"),
                    function () {
                        window.location.href = metaForm.getAttribute("data-next-url");
                    }
                );
            });
        }

        /* ---------- Article : fichiers ---------- */
        var filesForm = document.querySelector("#articleFilesForm");
        if (filesForm) {
            var filesBtn = filesForm.querySelector("#articleFilesBtn");
            filesBtn.addEventListener("click", function (e) {
                e.preventDefault();
                var data = new FormData(filesForm);
                // Un champ fichier vide envoie une entree sans nom : on l'ecarte.
                ["image", "files[]"].forEach(function (name) {
                    var kept = data.getAll(name).filter(function (f) {
                        return !(f instanceof File) || f.size > 0 || f.name !== "";
                    });
                    data.delete(name);
                    kept.forEach(function (f) {
                        data.append(name, f);
                    });
                });
                AppModules.submitFromBtn(
                    filesBtn,
                    data,
                    filesForm.getAttribute("data-store-url"),
                    function () {
                        window.location.reload();
                    }
                );
            });
        }
    });
})();
