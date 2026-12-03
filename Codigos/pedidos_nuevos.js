// Revisa cada 20 segundos si llegó un pedido nuevo al negocio.
(function () {
    var url = document.currentScript.src.replace(/\/js\/pedidos_nuevos\.js.*$/, "") + "/comerciante/avisos.php";
    var ultimo = null;

    var audio = null;
    var activo = localStorage.getItem("sonidoPedidos") !== "no";

    // El navegador solo permite sonido después de que se toca la página
    function preparar() {
        if (!audio && window.AudioContext) audio = new AudioContext();
        if (audio && audio.state === "suspended") audio.resume();
    }
    document.addEventListener("click", preparar);

    function sonar() {
        preparar();
        if (!activo || !audio) return;
        [0, 0.25, 0.5].forEach(function (espera) { // tres pitidos
            var tono = audio.createOscillator(), volumen = audio.createGain(), inicio = audio.currentTime + espera;
            volumen.gain.value = 0.3;
            tono.frequency.value = 880;
            tono.connect(volumen).connect(audio.destination);
            tono.start(inicio);
            tono.stop(inicio + 0.18);
        });
        if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
    }

    var menu = document.querySelector(".panel-menu");
    if (menu) {
        var boton = document.createElement("button");
        boton.type = "button";
        boton.className = "btn-sonido";
        function pintar() { boton.textContent = activo ? "🔔 Sonido activado" : "🔕 Sonido apagado"; }
        boton.addEventListener("click", function () {
            activo = !activo;
            localStorage.setItem("sonidoPedidos", activo ? "si" : "no");
            pintar();
            sonar(); // al activarlo suena como prueba
        });
        pintar();
        menu.appendChild(boton);
    }

    function revisar() {
        fetch(url)
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (r) {
                if (!r) return;
                if (ultimo !== null && r.ultimo > ultimo) {
                    mostrarAdvertencia("¡Llegó un pedido nuevo! Revísalo en Pedidos.");
                    document.title = "(Nuevo pedido) " + document.title.replace("(Nuevo pedido) ", "");
                    sonar();
                }
                ultimo = r.ultimo;
            })
            .catch(function () {});
    }

    revisar();
    setInterval(revisar, 20000);
})();