"use strict";
const button = document.querySelector(".pilota-nav-toggle");
const navigation = document.getElementById("pilota-nav");
if (button && navigation) {
    button.addEventListener("click", () => {
        const open = button.getAttribute("aria-expanded") !== "true";
        button.setAttribute("aria-expanded", String(open));
        navigation.classList.toggle("is-open", open);
    });
    document.addEventListener("keydown", event => {
        if (event.key === "Escape" && button.getAttribute("aria-expanded") === "true") {
            button.setAttribute("aria-expanded", "false");
            navigation.classList.remove("is-open");
            button.focus();
        }
    });
}
