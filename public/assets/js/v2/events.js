/* Événements (#48) : lignes répétables (ajout, retrait, ordre), sans dépendance. */
"use strict";
(function () {
    document.querySelectorAll("[data-repeat]").forEach(function (box) {
        var list = box.querySelector("[data-rows]");
        var tpl = box.querySelector("template[data-template]");
        var counter = list.children.length + 100;

        box.querySelector("[data-add]").addEventListener("click", function () {
            var html = tpl.innerHTML.replace(/__i__/g, String(counter++));
            var holder = document.createElement("ul");
            holder.innerHTML = html;
            var row = holder.firstElementChild;
            list.appendChild(row);
            var first = row.querySelector("input");
            if (first) first.focus();
        });

        list.addEventListener("click", function (e) {
            var btn = e.target.closest("button");
            if (!btn) return;
            var row = btn.closest("[data-row]");
            if (!row) return;
            if (btn.hasAttribute("data-remove")) {
                var next = row.nextElementSibling || row.previousElementSibling;
                row.remove();
                if (next) { var f = next.querySelector("input"); if (f) f.focus(); }
            } else if (btn.hasAttribute("data-up") && row.previousElementSibling) {
                list.insertBefore(row, row.previousElementSibling);
                btn.focus();
            } else if (btn.hasAttribute("data-down") && row.nextElementSibling) {
                list.insertBefore(row.nextElementSibling, row);
                btn.focus();
            }
        });
    });
})();
