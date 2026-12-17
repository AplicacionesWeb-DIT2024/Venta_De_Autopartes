//Frontend del Login
import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import './Login.css'; // Archivo para estilos personalizados
import api from "../api"
import { FaEye, FaEyeSlash } from "react-icons/fa";
import Swal from "sweetalert2";
import { activarNotificaciones } from "../push";

const Login = () => {
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const navigate = useNavigate();
  const [errorMsg, setErrorMsg] = useState('');
  const [showPassword, setShowPassword] = useState(false);

  const handleLogin = async (e) => {
    e.preventDefault();

    setErrorMsg(''); // Limpiar mensajes de error anteriores
    setLoading(true); // Iniciar el estado de carga

    try {
      const response = await api.post('/login', {
        email: username,
        password
      });

      // Guardar el usuario y token en localStorage
      localStorage.setItem(
        'user',
        JSON.stringify({
          name: response.data.user.name,
          email: response.data.user.email,
          role: response.data.user.role
        })
      );

      // Guardar el token en localStorage
      localStorage.setItem('auth_token', response.data.token);

      const email = response.data.user.email;

      // Solo los Clientes reciben push. Si un Empleado inicia sesión en el
      //mismo navegador, no debe reemplpazar la suscripción del Cliente.
      if (response.data.user.role === 'Cliente') {
        const yaAcepto = localStorage.getItem(`push-ask-${email}`) === "1";

        if (!yaAcepto) {
          const { isConfirmed } = await Swal.fire({
            title: "Activar notificaciones?",
            text: "Te avisamos cuando haya novedades.",
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Activar",
            cancelButtonText: "Ahora no",
            preConfirm: () =>
              "Notification" in window
                ? Notification.requestPermission()
                : "denied",
          });

          if (isConfirmed) {
            try {
              const activada = await activarNotificaciones();
              localStorage.setItem(`push-ask-${email}`, activada ? "1" : "0");
            } catch (e) {
              console.error("No se pudieron activar las notificaciones:", e);
              localStorage.setItem(`push-ask-${email}`, "0");
            }
          } else {
            localStorage.setItem(`push-ask-${email}`, "0");
          }
        } else {
          // Ya aceptó antes: re-sincroniza por si la fila se borró en el backend.
          try {
            await activarNotificaciones();
          } catch (e) {
            console.error("No se pudieron sincronizar las notificaciones.", e);
          }
        }
      }

      navigate('/autoparts'); // Redirige a la página de autopartes después del login exitoso

    } catch (error) {
      console.error('ERROR LOGIN: ', error);
      console.error('RESPONSE: ', error.response);

      setErrorMsg(
        error.response?.data?.message ||
        error.message ||
        'Error al iniciar sesión'
      ); // Muestra un mensaje de error al usuario
    } finally {
      setLoading(false); // Finalizar el estado de carga
    }
  };

  return (
    <div className="login-container">
      <div className="login-card">


        <h2 className="login-title">Iniciar Sesión</h2>

        {errorMsg && <p className="login-error">{errorMsg}</p>}

        <form className="login-form" onSubmit={handleLogin}>
          <div className="login-input-group">
            <label>Correo Electrónico</label>
            <input
              type="email"
              value={username}
              onChange={(e) => setUsername(e.target.value)}
              required
            />
          </div>

          <div className="login-input-group">
            <label>Contraseña</label>
            <div className="password-container">
              <input
                type={showPassword ? "text" : "password"}
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
              />

              <button
                type="button"
                className="show-password-btn"
                onClick={() => setShowPassword(!showPassword)}
              >
                {showPassword
                  ? <FaEye /> // Icono de ojo abierto
                  : <FaEyeSlash /> // Icono de ojo cerrado
                }
              </button>
            </div>
          </div>


          <button
            type="submit"
            disabled={loading}
            className="login-button"
          >
            {loading ? (
              <>
                <span
                  className="spinner-border spinner-border-sm"
                  role="status"
                  aria-hidden="true"
                ></span>
                Iniciando Sesión...
              </>
            ) : (
              "Iniciar Sesión"
            )}
          </button>
        </form>

        <div className="login-footer">
          <p>
            ¿No tienes una cuenta?{" "}
            <Link
              to={loading ? "#" : "/register"}  // Si el login está en proceso, deshabilita el link; sino, el link está normal.
              onClick={(e) => {
                if (loading) {
                  e.preventDefault();
                }
              }}
              className={loading ? "disabled" : ""} //Aspecto de deshabilitación armado en el css
            >
              Regístrate aquí
            </Link>
          </p>
        </div>
      </div>
    </div >
  );
};

export default Login;
