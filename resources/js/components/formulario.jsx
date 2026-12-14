
import { useState } from "react";
import { useNavigate } from "react-router-dom";
import logo from "../../imagenes/logo.png";
import "../pages/kiosco.css";



export default function Formulario() {

  const [cargando, setCargando] = useState(false);
  const navigate = useNavigate();
  const [mostrarRegistro, setMostrarRegistro] = useState(false);


  const [paciente, setPaciente] = useState({
    nombre: "",
    apellido: "",
    tipo_documento: "",
    numero_documento: "",
    condicion_especial: "",

  });

  const [mensaje, setMensaje] = useState("");

  const handleBuscar = async () => {
    // El número de documento es obligatorio.
    if (!paciente.numero_documento.trim()) {
      setMensaje("El número de documento es obligatorio.");
      return;
    }

    setCargando(true);
    setMensaje("");

    try {
      const response = await fetch(`/api/pacientes/${paciente.numero_documento}`);

      if (response.status === 404) {
        // paciente NO existe → permitir registro
        setMensaje("Paciente no encontrado. Por favor regístrese.");
        setMostrarRegistro(true);
        setCargando(false);
        return;
      }

      if (!response.ok) throw new Error("Error en el servidor");

      const data = await response.json();

      // paciente existe → rellenar datos y navegar
      setPaciente({
        nombre: data.nombre || "",
        apellido: data.apellido || "",
        tipo_documento: data.tipo_documento || "",
        numero_documento: data.numero_documento || "",
        condicion_especial: data.condicion_especial || "",
      });

      navigate("/bienvenida", { state: { paciente: data } });

    } catch (error) {
      setMensaje("Error al conectar con el servidor ⚠️");
    } finally {
      setCargando(false);
    }
  };




  return (
    <div className="max-w-4xl mx-auto bg-white shadow-submenu rounded-2xl p-5 sm:p-10 font-asap">
      <h2 className="text-kiosco-titulo font-bold mb-8 text-center text-primario">
        Formulario de ingreso
      </h2>

      {/* CONTENEDOR PRINCIPAL: FORMULARIO IZQUIERDA / TECLADO DERECHA */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-10">

        {/* ---------------------- COLUMNA IZQUIERDA: FORMULARIO ---------------------- */}
        <div>
          {/* Tipo de documento */}
          <label className="block text-kiosco-menu font-bold mb-2 text-tinta">
            Seleccione su tipo de documento
          </label>
          <select
            value={paciente.tipo_documento}
            onChange={(e) =>
              setPaciente({ ...paciente, tipo_documento: e.target.value })
            }
            className="border-2 border-gray-300 focus:border-primario focus:outline-none rounded-cabecera p-4 w-full text-kiosco-cuerpo text-tinta mb-6"
          >
            <option value="">Seleccione...</option>
            <option value="CC">Cédula de ciudadanía</option>
            <option value="TI">Tarjeta de identidad</option>
            <option value="CE">Cédula de extranjería</option>
            <option value="PA">Pasaporte</option>
            <option value="RC">Registro Civil</option>
          </select>

          {/* Número documento */}
          <label className="block text-kiosco-menu font-bold mb-2 text-tinta">
            Número de documento <span className="text-red-600">*</span>
          </label>

          <input
            type="text"
            required
            aria-required="true"
            className="border-2 border-gray-300 focus:border-primario focus:outline-none rounded-cabecera p-4 w-full text-kiosco-cuerpo text-tinta mb-6"
            value={paciente.numero_documento}
            onChange={(e) => {
              const valor = e.target.value;
              if (/^\d*$/.test(valor)) {
                setPaciente({ ...paciente, numero_documento: valor });
              }
            }}
            placeholder="Escriba aquí su número"
          />

          {/* Botón */}
          <div className="flex flex-col gap-3 sm:flex-row sm:gap-4">
            <button
              type="button"
              onClick={handleBuscar}
              className="bg-primario text-white px-4 py-4 rounded-2xl hover:bg-primario-600 w-full text-kiosco-menu font-bold"
            >
              Ingresar
            </button>

            <button
              type="button"
              onClick={() => navigate("/registro")}
              className="bg-secundario text-white px-4 py-4 rounded-2xl hover:bg-secundario-600 w-full text-kiosco-menu font-bold"
            >
              Registrarse
            </button>
          </div>


          {/* Mensaje */}
          {mensaje && (
            <p className="mt-6 text-center text-kiosco-cuerpo text-red-600 font-bold">
              {mensaje}
            </p>
          )}

          {/* Cargando */}
          {cargando && (
            <div className="flex flex-col items-center justify-center mt-6 mb-8">
              <div className="relative">
                <div className="animate-spin rounded-full h-20 w-20 border-t-4 border-b-4 border-secundario"></div>
                <div className="absolute inset-0 flex items-center justify-center">
                  <img src={logo} alt="logo" className="w-10 h-10 object-contain" />
                </div>
              </div>
            </div>
          )}
        </div>

        {/* ---------------------- COLUMNA DERECHA: TECLADO NUMÉRICO ---------------------- */}
        <div className="flex justify-center">
          <div className="grid grid-cols-3 gap-4 w-60">

            {["1", "2", "3", "4", "5", "6", "7", "8", "9", "0"].map((num) => (
              <button
                key={num}
                className="bg-primario-claro text-primario active:bg-primario active:text-white text-kiosco-titulo font-bold py-6 rounded-xl shadow"
                onClick={() =>
                  setPaciente({
                    ...paciente,
                    numero_documento: paciente.numero_documento + num,
                  })
                }
              >
                {num}
              </button>
            ))}

            {/* Botón borrar */}
            <button
              className="col-span-3 bg-red-600 hover:bg-red-700 text-white text-kiosco-menu font-bold py-4 rounded-xl shadow"
              onClick={() =>
                setPaciente({
                  ...paciente,
                  numero_documento: paciente.numero_documento.slice(0, -1),
                })
              }
            >
              Borrar
            </button>
          </div>
        </div>

      </div>
    </div>
  );

}