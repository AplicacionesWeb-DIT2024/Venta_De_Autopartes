import api from "./api"

const VAPID_PUBLIC_KEY = import.meta.env.VITE_VAPID_PUBLIC_KEY;

function urlBase64ToUint8Array(base64String) {
    const padding = "=".repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding)
        .replace(/\-/g, "+")
        .replace(/_/g, "/");
    const rawData = atob(base64);

    return Uint8Array.from([...rawData].map((char) => char.charCodeAt(0)));
}

export async function activarNotificaciones() {
    if (!("serviceWorker" in navigator) || !("PushManager" in window)) {
        throw new Error("Este navegador no soporta notificaciones push");
    }
    if (!VAPID_PUBLIC_KEY) {
        throw new Error("Falta VITE_VAPID_PUBLIC_KEY");
    }

    const permiso =
        "Notification" in window && Notification.permission === "granted"
            ? "granted"
            : await Notification.requestPermission();

    if (permiso !== "granted") {
        return false;
    }

    // La suscripción anterior puede ser vieja (otra VAPID) o estar huérfana.
    //La damos de baja y creamos una nueva con la clave vigente.
    try {
        await desactivarNotificaciones();
    } catch (e) {
        console.warn("No se pudo limpiar la suscripción anterior:", e)
    }

    const registro = await navigator.serviceWorker.register("/sw.js");
    const suscripcion = await registro.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
    })

    await api.post("/push/subscribe", suscripcion.toJSON());
    return true;
}

export async function desactivarNotificaciones() {
    if (!("serviceWorker" in navigator)) return;

    const registro = await navigator.serviceWorker.getRegistration("/sw.js");
    if (!registro) return;

    const suscripcion = await registro.pushManager.getSubscription();
    if (!suscripcion) return;

    try {
        await api.delete("/push/subscribe", {
            data: { endpoint: suscripcion.endpoint },
        });
    } finally {
        await suscripcion.unsubscribe();
    }
}
