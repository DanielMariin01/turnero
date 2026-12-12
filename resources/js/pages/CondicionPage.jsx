import { Navigate, useLocation, useNavigate } from "react-router-dom";
import Swal from "sweetalert2";
import OpcionKiosco from "../components/OpcionKiosco";
import PantallaKiosco from "../components/PantallaKiosco";
import useVolverAlInicio from "../hooks/useVolverAlInicio";
import { MODO_PRUEBA } from "../modoPrueba";
import gestante from "../../imagenes/gestante.png";
import movilidadReducida from "../../imagenes/movilidad_reducida1.png";
import adultoMayor from "../../imagenes/adulto_mayor.png";
import adultoNino from "../../imagenes/adulto_niño.png";
import ninguna from "../../imagenes/kiosco/ninguna.svg";

// `condicion` es el valor que se guarda en el turno: no cambiarlo al editar el título.
const OPCIONES = [
  { titulo: "Gestante", condicion: "gestante", imagen: gestante },
  { titulo: "Movilidad Reducida", condicion: "movilidad_reducida", imagen: movilidadReducida },
  { titulo: "Adulto Mayor", condicion: "adulto_mayor", imagen: adultoMayor },
  { titulo: "Acompañado por un menor", condicion: "acompañado_con_un_menor", imagen: adultoNino },
  { titulo: "No tengo", condicion: "ninguna", imagen: ninguna },
];

export default function CondicionPage() {
  const location = useLocation();
  const navigate = useNavigate();

  const paciente = location.state?.paciente;
  const motivo = location.state?.motivo || null;

  useVolverAlInicio();

  // Sin paciente (por ejemplo, al recargar o escribir la ruta) se vuelve al ingreso.
  if (!paciente) return <Navigate to="/" replace />;

  const generarYGuardarTurno = async (condicion) => {
    Swal.fire({
      html: `
    <div style="display: flex; flex-direction: column; align-items: center;">
      
      <div class="loader-hospital"></div>

      <h2 style="font-size: 55px; font-weight: bold; color: #5B6BB1; margin-top: 20px;">
        Generando tu turno
      </h2>

      <p style="font-size: 30px; color: #444; margin-top: 10px;">
        Por favor espera un momento
      </p>
    </div>
  `,
      width: "40rem",
      background: "#ffffff",
      showConfirmButton: false,
      allowOutsideClick: false,
      allowEscapeKey: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    // Prueba: no se llama al servidor; se muestra un turno de ejemplo.
    if (MODO_PRUEBA) {
      await new Promise((listo) => setTimeout(listo, 800));
      Swal.close();
      navigate("/turno", { state: { turno: { numero_turno: "PRUEBA", motivo, condicion, paciente } } });
      return;
    }

    try {
      const payload = {
        fk_paciente: paciente.id_paciente ?? null,           // si usas id en BD local
        motivo: motivo,
        condicion: condicion,
      };

      const res = await fetch("/api/turno", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      const data = await res.json();

      if (!res.ok) {
        Swal.close();
        Swal.fire({
          icon: "error",
          title: "Error",
          text: data.message || "Error al generar el turno",
        });
        return;
      }

      Swal.close();

      navigate("/turno", { state: { turno: data.turno } });
    } catch (error) {
      console.error(error);
      // Reemplaza el aviso de "Generando tu turno" para que no quede bloqueando el kiosco.
      Swal.fire({
        icon: "error",
        title: "Error",
        text: "Error de conexión con el servidor",
      });
    }
  };

  return (
    <PantallaKiosco
      titulo="¿Presenta alguna condición especial?"
      indicacion="Toque una opción para generar su turno"
      textoVolver="Volver"
      onVolver={() => navigate("/bienvenida", { state: { paciente } })}
    >
      <div className="mx-auto grid w-full max-w-sm gap-6 sm:max-w-3xl sm:grid-cols-2 desk:max-w-none desk:grid-cols-5">
        {OPCIONES.map((opcion, indice) => (
          <OpcionKiosco
            key={opcion.condicion}
            titulo={opcion.titulo}
            imagen={opcion.imagen}
            orden={indice}
            esIcono
            onClick={() => generarYGuardarTurno(opcion.condicion)}
          />
        ))}
      </div>
    </PantallaKiosco>
  );
}
