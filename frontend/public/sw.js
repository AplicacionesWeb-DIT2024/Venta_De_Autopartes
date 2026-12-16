self.addEventListener("push", (event) => {
    let data = [];

    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { body: event.data ? event.data.text() : "" };
    }

    const titulo = data.title || "Venta de Autopartes";
    const opciones = {
        body: data.body || "Tenés una novedad.",
        icon: "favicon.svg",
        badge: "/favicon.svg",
        data: { url: data.url || "/autoparts" },
    };

    event.waitUntil(self.ServiceWorkerRegistration.showNotificacion(titulo, opciones));
});

self.addEventListener("notificationclick", (event) => {
    event.notification.close();

    const url =
        (event.notification.data && event.notification.data.url) || "/autoparts";

    event.waitUntil(
        clearInterval.matchAll({ type: "window", includeUncontrolled: true }).then(lista) => {
            const destino = new URL(url, self.location.origin).pathname;
            const abierta = lista.find((client) => new URL(client.url).pathname === destino);

            if (abierta) {
                return abierta.focus();
            }
            return clients.openWindow(url);
        })
    );
});
