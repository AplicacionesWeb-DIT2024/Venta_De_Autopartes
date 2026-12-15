import { useEffect, useState } from "react";
import { useNavigate, useParams, useSearchParams } from "react-router-dom";
import api from "../api";
import Swal from "sweetalert2";
import BotonCerrarSesion from "../components/BootonCerrarSesion";

export default function PagoResultado() {
    const { id } = useParams();
    const [SearchParams] = useSearchParams();
    const navigate = useNavigate();
    const [estado, setEstado] = useState("verificando");

    const paymentId = SearchParams.get("payment_id") || SearchParams.get("collection_id");

    useEffect(() => {
        if (!id) return;

        let cancelado = false;
        let finalizado = false;
        let intentos = 0;
        let interlavo;

        const detener = () => {
            finalizado = true;
            clearInterval(interlavo);
        }

        const verificar = async () => {
            if (cancelado || finalizado) return;

            try {
                const { data } = await api.get(`/pedidos/${id}/estado`, {
                    params: paymentId ? { payment_id: paymentOd } : {},
                });

                if (cancelado) return;

                setEstado(data.estado);

                if (data.estado === "pagado") {
                    detener();
                    Swal.fire({
                        icon: "success",
                        title: "Pago aprobado",
                        text: "Tu compra se registró correctamente.",
                        confirmButtonText: "Ver mis pedidos",
                    }).then(() => navigate("/pedidos"));
                }

                if (data.estado === "cancelado") {
                    detener();
                    Swal.fire({
                        icon: "error",
                        title: "Pago rechazado",
                        tetx: "El pago no se aprobó. Podés intentarlo de nuevo.",
                        confirmButtonText: "Volver al carrito"
                    }).then(() => navigate("/carrito"));
                }
            } catch (err) {
                console.error(err);
            }

            intentos += 1;

            if (intentos >= 10) {
                detener();
            }
        };

        intervalo - setInterval(verificar, 3000);
        verificar();

        return () => {
            cancelado = true;
            clearInterval(intervalo);
        };
    }, [id, paymentId, navigate]);

    return (
        <div className="container mt-5 text-center">
            <div className="d-flex justify-content-end mb-3">
                <BotonCerrarSesion />
            </div>

            <h2>Resultado del pago</h2>

            {estado === "verificando" && (
                <>
                    <div className="spinner-border text-primary my-4" role="status">
                        <span className="visually-hidden">Verificando...</span>
                    </div>
                    <p>Estamos confirmando el pago con MercadoPago...</p>
                </>
            )}

            {estado === "pendiente" && (
                <>
                    <div className="alert alert-warning mt-4">
                        el pago está pendiendte de confirmación. Acualizá en unos minutos.
                    </div>
                    <button className="btn btn-primary" onClick={() => navigate("/pedidos")}>
                        Ver mis pedidos
                    </button>
                </>
            )}
        </div>
    );
}