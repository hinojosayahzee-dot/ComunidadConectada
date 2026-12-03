// =====================================================
// FUNCIONES JS GENERALES DEL SITIO
// =====================================================

// Carpeta donde está instalado el sitio (funciona en la raíz o en una subcarpeta)
var BASE = document.currentScript.src.replace(/\/js\/funciones\.js.*$/, "");

document.addEventListener("DOMContentLoaded", function () {

    var botonMenu = document.getElementById("menuMovil");
    var menu = document.getElementById("menu");

    if (botonMenu && menu) {
        botonMenu.addEventListener("click", function () {
            var abierto = menu.classList.toggle("abierto");
            botonMenu.setAttribute("aria-expanded", abierto);
        });
    }

    // Estrellas de calificación
    document.querySelectorAll(".calificar-estrellas").forEach(function (contenedor) {
        var oculto = document.getElementById(contenedor.dataset.inputId);
        var estrellas = contenedor.querySelectorAll("span");
        estrellas.forEach(function (estrella, indice) {
            estrella.addEventListener("click", function () {
                if (oculto) oculto.value = indice + 1;
                estrellas.forEach(function (e, i) { e.classList.toggle("activa", i <= indice); });
            });
        });
    });
});

// Advertencia flotante
function mostrarAdvertencia(mensaje) {
    var anterior = document.querySelector(".aviso-flotante");
    if (anterior) anterior.remove();
    var aviso = document.createElement("div");
    aviso.className = "aviso-flotante";
    aviso.setAttribute("role", "alert");
    var texto = document.createElement("span");
    texto.textContent = "⚠️ " + mensaje;
    var cerrar = document.createElement("button");
    cerrar.type = "button";
    cerrar.textContent = "✕";
    cerrar.setAttribute("aria-label", "Cerrar aviso");
    cerrar.onclick = function () { aviso.remove(); };
    aviso.append(texto, cerrar);
    document.body.appendChild(aviso);
    setTimeout(function () { aviso.remove(); }, 6000);
}

// Agregar al carrito sin recargar la página
function agregarAlCarrito(formulario) {

    var boton = formulario.querySelector("button[type=submit]");
    boton.disabled = true;

    fetch(BASE + "/carrito/agregar.php", { method: "POST", body: new FormData(formulario) })
        .then(function (r) { return r.json(); })
        .then(function (r) {
            if (r.error) {
                mostrarAdvertencia(r.error);
                if (r.redirigir) setTimeout(function () { window.location.href = r.redirigir; }, 2000);
                return;
            }
            document.querySelectorAll("[data-contador-carrito]").forEach(function (contador) {
                contador.textContent = r.totalCarrito;
                contador.style.display = r.totalCarrito > 0 ? "flex" : "none";
            });
            boton.textContent = "¡Agregado!";
            setTimeout(function () { boton.textContent = "Agregar"; }, 1200);
        })
        .catch(function () { mostrarAdvertencia("No fue posible agregar el producto. Intenta nuevamente."); })
        .finally(function () { boton.disabled = false; });

    return false;
}

// Favoritos guardados en este dispositivo
function leerFavoritos() {
    try { return JSON.parse(localStorage.getItem("favoritos")) || []; } catch (e) { return []; }
}

document.addEventListener("DOMContentLoaded", function () {
    // Icono del sitio e instalación en el celular
    [["icon", "/img/logo.svg"], ["manifest", "/manifest.webmanifest"]].forEach(function (par) {
        var enlace = document.createElement("link");
        enlace.rel = par[0];
        enlace.href = BASE + par[1];
        document.head.appendChild(enlace);
    });

    // Mostrar u ocultar contraseña
    document.querySelectorAll("input[type=password]").forEach(function (campo) {
        var boton = document.createElement("button");
        boton.type = "button";
        boton.className = "ver-contrasena";
        boton.textContent = "Mostrar contraseña";
        boton.addEventListener("click", function () {
            var oculta = campo.type === "password";
            campo.type = oculta ? "text" : "password";
            boton.textContent = oculta ? "Ocultar contraseña" : "Mostrar contraseña";
        });
        campo.insertAdjacentElement("afterend", boton);
    });

    // Botón de favorito en la página del negocio
    document.querySelectorAll("[data-favorito]").forEach(function (boton) {
        var slug = boton.dataset.favorito;
        function pintar() {
            var es = leerFavoritos().indexOf(slug) >= 0;
            boton.textContent = es ? "♥ En favoritos" : "♡ Guardar en favoritos";
            boton.setAttribute("aria-pressed", es);
        }
        boton.addEventListener("click", function () {
            var lista = leerFavoritos(), i = lista.indexOf(slug);
            if (i >= 0) lista.splice(i, 1); else lista.push(slug);
            try { localStorage.setItem("favoritos", JSON.stringify(lista)); }
            catch (e) { mostrarAdvertencia("Tu navegador no permite guardar favoritos."); }
            pintar();
        });
        pintar();
    });
});
// Evita enviar dos veces el mismo formulario (doble clic)
document.addEventListener("submit", function (e) {
    var formulario = e.target;
    if (e.defaultPrevented || formulario.method !== "post") return;
    if (formulario.dataset.enviando) { e.preventDefault(); return; }
    formulario.dataset.enviando = "1";
});

// Al regresar con "atrás" se recarga desde el servidor (respeta el cierre de sesión)
window.addEventListener("pageshow", function (e) {
    if (e.persisted) window.location.reload();
});
// Filtrar el catálogo por categoría
document.addEventListener("click", function (e) {
    var boton = e.target.closest("[data-filtro]");
    if (!boton) return;
    var filtro = boton.dataset.filtro;
    document.querySelectorAll("[data-filtro]").forEach(function (b) { b.setAttribute("aria-pressed", b === boton); });
    document.querySelectorAll(".producto-card[data-categoria]").forEach(function (tarjeta) {
        tarjeta.hidden = filtro !== "" && tarjeta.dataset.categoria !== filtro;
    });
});
// Carrusel de publicidad
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".publicidad").forEach(function (bloque) {
        var pista = bloque.querySelector(".publicidad-lista");
        var total = pista.children.length;
        if (total < 2) return;

        var actual = 0, detenido = false, encima = false;
        var sinMovimiento = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        var controles = document.createElement("div");
        controles.className = "carrusel-controles";

        function boton(texto, etiqueta, accion) {
            var b = document.createElement("button");
            b.type = "button";
            b.textContent = texto;
            b.setAttribute("aria-label", etiqueta);
            b.addEventListener("click", accion);
            controles.appendChild(b);
            return b;
        }
        function ir(i) {
            actual = (i + total) % total;
            pista.scrollTo({ left: actual * (pista.clientWidth + 12), behavior: "auto" });
            if (!sinMovimiento && pista.children[actual].animate) { // entrada del nuevo anuncio
                pista.children[actual].animate([{ opacity: 0, transform: "translateX(40px)" }, { opacity: 1, transform: "none" }], { duration: 450, easing: "ease-out" });
            }
            puntos.forEach(function (p, n) { p.setAttribute("aria-current", n === actual); });
        }

        boton("‹", "Anuncio anterior", function () { ir(actual - 1); });
        var puntos = [];
        for (var i = 0; i < total; i++) {
            (function (n) {
                var p = boton("", "Ver anuncio " + (n + 1), function () { ir(n); });
                p.className = "punto";
                puntos.push(p);
            })(i);
        }
        boton("›", "Anuncio siguiente", function () { ir(actual + 1); });
        var pausa = boton("❚❚", "Pausar anuncios", function () {
            detenido = !detenido;
            pausa.textContent = detenido ? "▶" : "❚❚";
            pausa.setAttribute("aria-label", detenido ? "Reanudar anuncios" : "Pausar anuncios");
        });
        if (sinMovimiento) pausa.hidden = true;
        bloque.appendChild(controles);

        // Se detiene mientras se está leyendo o tocando
        ["mouseenter", "focusin", "touchstart"].forEach(function (e) { bloque.addEventListener(e, function () { encima = true; }, { passive: true }); });
        ["mouseleave", "focusout", "touchend", "touchcancel"].forEach(function (e) { bloque.addEventListener(e, function () { encima = false; }, { passive: true }); });

        // Si se desliza con el dedo, los puntos lo siguen
        pista.addEventListener("scroll", function () {
            var n = Math.round(pista.scrollLeft / (pista.clientWidth + 12));
            if (n >= 0 && n < total) puntos.forEach(function (p, k) { p.setAttribute("aria-current", k === n); });
        }, { passive: true });
        pista.addEventListener("scrollend", function () { actual = Math.round(pista.scrollLeft / (pista.clientWidth + 12)); });

        ir(0);
        if (!sinMovimiento) setInterval(function () {
            if (!detenido && !encima && !document.hidden) ir(actual + 1);
        }, 4000);
    });
});