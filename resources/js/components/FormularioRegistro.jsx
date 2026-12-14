import React, { useState, useRef, useEffect } from "react";
import { useNavigate, useLocation } from "react-router-dom";
import Swal from "sweetalert2";
import "../pages/kiosco.css";

export default function FormularioRegistro() {
  const navigate = useNavigate();
  const location = useLocation();

  // Estado del paciente
  const [paciente, setPaciente] = useState({
    nombre: "",
    apellido: "",
    tipo_documento: "",
    numero_documento: "",
  });

  // Referencias y estados para el escáner
  const inputActivo = useRef(null);
  const [campoActivo, setCampoActivo] = useState("");
  const [scanBuffer, setScanBuffer] = useState('');
  const [mensajeEscaneo, setMensajeEscaneo] = useState('');
  const scanTimeoutRef = useRef(null);

  // ============================================
  // TIMER DE INACTIVIDAD (20 segundos)
  // ============================================
  useEffect(() => {
    let timer = setTimeout(() => {
      navigate("/");
    }, 20000);

    const resetTimer = () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        navigate("/");
      }, 20000);
    };

    window.addEventListener("mousemove", resetTimer);
    window.addEventListener("keydown", resetTimer);
    window.addEventListener("click", resetTimer);
    window.addEventListener("touchstart", resetTimer);

    return () => {
      clearTimeout(timer);
      window.removeEventListener("mousemove", resetTimer);
      window.removeEventListener("keydown", resetTimer);
      window.removeEventListener("click", resetTimer);
      window.removeEventListener("touchstart", resetTimer);
    };
  }, [navigate]);

  // ============================================
  // DETECTOR DE ESCANEO DE CÓDIGO DE BARRAS
  // ============================================
  useEffect(() => {
    const handleScan = (e) => {
      // IMPORTANTE: Solo procesar si NO hay un input del teclado en pantalla activo
      const elementoActivo = document.activeElement;
      const esInputManual = elementoActivo.tagName === 'INPUT' ||
        elementoActivo.tagName === 'TEXTAREA' ||
        elementoActivo.tagName === 'SELECT';

      // Si hay un input activo del teclado en pantalla, permitir escritura normal
      if (esInputManual && inputActivo.current) {
        return;
      }

      // Detectar Enter (fin de escaneo)
      // Detectar Enter (fin de escaneo)
      if (e.key === 'Enter') {
        if (scanBuffer.length > 5) {
          e.preventDefault();
          procesarCedulaColombia(scanBuffer);
          setScanBuffer('');
        }
        return;
      }

      // ⭐ IGNORAR teclas modificadoras
      if (e.key === 'Shift' || e.key === 'Control' || e.key === 'Alt' || e.key === 'Meta') {
        return; // NO capturar Shift, Control, Alt, Meta
      }

      // Acumular TODOS los caracteres del escaneo (incluyendo espacios, tabs, etc)
      if (!e.ctrlKey && !e.altKey && !e.metaKey) {
        let char = e.key;

        // Casos especiales
        if (e.key === 'Tab') {
          char = '\t';
          e.preventDefault();
        } else if (e.key === ' ') {
          char = ' ';
          e.preventDefault();
        } else if (e.key.length === 1) {
          e.preventDefault();
        }

      
        setScanBuffer(prev => prev + char);

        // Limpiar buffer después de 200ms de inactividad (aumentado para dar más tiempo)
        clearTimeout(scanTimeoutRef.current);
        scanTimeoutRef.current = setTimeout(() => {
          if (scanBuffer.length > 0 && scanBuffer.length < 10) {
            console.log('⏱️ Timeout - Buffer limpiado:', scanBuffer);
          }
          setScanBuffer('');
        }, 200);
      }
    };

    window.addEventListener('keydown', handleScan);
    return () => {
      window.removeEventListener('keydown', handleScan);
      clearTimeout(scanTimeoutRef.current);
    };
  }, [scanBuffer]);

  // ============================================
  // PROCESAR CÉDULA COLOMBIANA
  // ============================================
  const procesarCedulaColombia = (codigoCompleto) => {
    

    // Mostrar cada carácter y su código
  
    for (let i = 0; i < Math.min(codigoCompleto.length, 150); i++) {
      const char = codigoCompleto[i];
      const code = codigoCompleto.charCodeAt(i);
      const desc = code === 9 ? '(TAB)' : code === 32 ? '(SPACE)' : '';
      
    }
   
    try {
      let partes = [];
      let formatoDetectado = '';
      let separador = '';

      // Detectar el separador usado
      if (codigoCompleto.includes('\t')) {
        separador = '\t';
        formatoDetectado = 'TAB';
        partes = codigoCompleto.split('\t');
      } else if (codigoCompleto.includes('  ')) {
        // Espacios múltiples (2 o más espacios seguidos)
        separador = /\s{2,}/; // Regex: 2 o más espacios
        formatoDetectado = 'ESPACIOS MÚLTIPLES';
        partes = codigoCompleto.split(/\s{2,}/).map(p => p.trim()).filter(Boolean);
      } else if (codigoCompleto.includes('$')) {
        separador = '$';
        formatoDetectado = '$';
        partes = codigoCompleto.split('$');
      } else if (codigoCompleto.includes('|')) {
        separador = '|';
        formatoDetectado = '|';
        partes = codigoCompleto.split('|');
      } else if (codigoCompleto.includes('^')) {
        separador = '^';
        formatoDetectado = '^';
        partes = codigoCompleto.split('^');
      } else if (codigoCompleto.includes(' ')) {
        // Espacios simples como último recurso
        separador = ' ';
        formatoDetectado = 'ESPACIO SIMPLE';
        partes = codigoCompleto.split(' ').filter(Boolean);
      } else {
        // Sin separador detectado - mostrar info de debug
       
        mostrarMensaje('⚠️ Formato de cédula no reconocido. Por favor use entrada manual.', 'warning');
        return;
      }

  

      // Procesar según el formato
      if (formatoDetectado === '$') {
        // FORMATO CARNET INSTITUCIONAL: 0$DOC$AP1$AP2$NOM1$NOM2$...
        if (partes.length < 6) {
          console.warn('Partes insuficientes para formato $');
          mostrarMensaje('⚠️ Código incompleto. Intente nuevamente.', 'warning');
          return;
        }

        const tipoInicial = partes[0]?.trim() || '';
        const numero_Documento = partes[1]?.trim() || '';
        const apellido1 = partes[2]?.trim() || '';
        const apellido2 = partes[3]?.trim() || '';
        const nombre1 = partes[4]?.trim() || '';
        const nombre2 = partes[5]?.trim() || '';

        const apellidos = [apellido1, apellido2].filter(Boolean).join(' ');
        const nombres = [nombre1, nombre2].filter(Boolean).join(' ');
        const numeroDocumento = numero_Documento.replace(/^0+/, '');
         

        if (!numeroDocumento || !nombres || !apellidos) {
          mostrarMensaje('⚠️ Datos incompletos.', 'warning');
          return;
        }

        setPaciente({
          nombre: nombres,
          apellido: apellidos,
          tipo_documento: 'CC',
          numero_documento: numeroDocumento,
        });

        mostrarMensaje(`✅ Carnet escaneado correctamente`, 'success');
        playSuccessSound();

      } else {
        // FORMATO CÉDULA COLOMBIANA: DOC[SEP]AP1[SEP]AP2[SEP]NOM1[SEP]NOM2[SEP]...
        // Formato esperado: DOCUMENTO APELLIDO1 APELLIDO2 NOMBRE1 NOMBRE2 SEXO? FECHA? TIPOSANGRE?
        if (partes.length < 5) {
          console.warn('Partes insuficientes para formato cédula');
          console.warn('Se esperaban al menos 5 partes, se recibieron:', partes.length);
          mostrarMensaje('⚠️ Código de cédula incompleto. Intente nuevamente.', 'warning');
          return;
        }

        const numero_Documento = partes[0]?.trim() || '';
        const apellido1 = partes[1]?.trim() || '';
        const apellido2 = partes[2]?.trim() || '';
        const nombre1 = partes[3]?.trim() || '';
        const nombre2 = partes[4]?.trim() || '';
        // partes[5] = sexo o fecha
        // partes[6] = fecha o tipo sangre
        // partes[7] = tipo sangre

        const apellidos = [apellido1, apellido2].filter(Boolean).join(' ');
        const nombres = [nombre1, nombre2].filter(Boolean).join(' ');
        const numeroDocumento = numero_Documento.replace(/^0+/, '');
      

        if (!numeroDocumento || !nombres || !apellidos) {
          console.warn('Validación fallida:', { numeroDocumento, apellidos, nombres });
          mostrarMensaje('⚠️ Datos incompletos en la cédula.', 'warning');
          return;
        }

        setPaciente({
          nombre: nombres,
          apellido: apellidos,
          tipo_documento: 'CC',
          numero_documento: numeroDocumento,
        });

      
        mostrarMensaje(`✅ Cédula escaneada correctamente`, 'success');
        playSuccessSound();
      }

    } catch (error) {
      console.error('❌ Error procesando cédula:', error);
      console.error('Stack:', error.stack);
      mostrarMensaje('❌ Error al procesar la cédula. Intente nuevamente.', 'error');
    }
  };

  // ============================================
  // MOSTRAR MENSAJE TEMPORAL
  // ============================================
  const mostrarMensaje = (mensaje, tipo) => {
    setMensajeEscaneo({ texto: mensaje, tipo });
    setTimeout(() => setMensajeEscaneo(''), 4000);
  };

  // ============================================
  // SONIDO DE ÉXITO (OPCIONAL)
  // ============================================
  const playSuccessSound = () => {
    try {
      const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBTGH0fPTgjMGHm7A7+OZURE=');
      audio.volume = 0.3;
      audio.play().catch(() => { }); // Ignorar errores si el navegador bloquea el audio
    } catch (e) {
      // Ignorar errores de audio
    }
  };

  // ============================================
  // MANEJO DE CAMBIOS EN FORMULARIO
  // ============================================
  const handleChange = (campo, valor) => {
    setPaciente((prev) => ({
      ...prev,
      [campo]: valor,
    }));
  };

  // ============================================
  // GUARDAR PACIENTE
  // ============================================
  const handleGuardar = async () => {
    // Validaciones básicas
    if (!paciente.nombre.trim()) {
      Swal.fire({
        title: "Campo requerido",
        text: "Por favor ingrese el nombre del paciente",
        icon: "warning",
        confirmButtonText: "Aceptar",
      });
      return;
    }

    if (!paciente.apellido.trim()) {
      Swal.fire({
        title: "Campo requerido",
        text: "Por favor ingrese el apellido del paciente",
        icon: "warning",
        confirmButtonText: "Aceptar",
      });
      return;
    }

    if (!paciente.tipo_documento) {
      Swal.fire({
        title: "Campo requerido",
        text: "Por favor seleccione el tipo de documento",
        icon: "warning",
        confirmButtonText: "Aceptar",
      });
      return;
    }

    if (!paciente.numero_documento.trim()) {
      Swal.fire({
        title: "Campo requerido",
        text: "Por favor ingrese el número de documento",
        icon: "warning",
        confirmButtonText: "Aceptar",
      });
      return;
    }

    try {
      Swal.fire({
        title: "Creando registro...",
        text: "Por favor espere",
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
          Swal.showLoading();
        },
      });

      const datosMayus = {
        nombre: paciente.nombre.toUpperCase(),
        apellido: paciente.apellido.toUpperCase(),
        tipo_documento: paciente.tipo_documento,
        numero_documento: paciente.numero_documento,
      };

      const response = await fetch("/api/pacientes", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(datosMayus),
      });

      const data = await response.json();

      if (!response.ok) {
        // Manejar error de documento duplicado
        if (response.status === 422 && data.errors?.numero_documento) {
          throw new Error("Este número de documento ya está registrado");
        }
        throw new Error(data.message || "Error al registrar");
      }

      Swal.fire({
        title: "¡Registro exitoso!",
        text: "El paciente fue registrado correctamente.",
        icon: "success",
        confirmButtonText: "Aceptar",
      }).then(() => navigate("/bienvenida", { state: { paciente: data } }));
    } catch (error) {
      Swal.fire({
        title: "Error",
        text: error.message || "Hubo un problema al registrar el paciente.",
        icon: "error",
        confirmButtonText: "Cerrar",
      });
    }
  };

  // ============================================
  // LIMPIAR FORMULARIO
  // ============================================
  const limpiarFormulario = () => {
    setPaciente({
      nombre: "",
      apellido: "",
      tipo_documento: "",
      numero_documento: "",
    });
    setMensajeEscaneo('');
    inputActivo.current = null;
    setCampoActivo("");
  };

  // ============================================
  // TECLADO EN PANTALLA: teclas grandes y de alto contraste, pensado
  // para personas mayores. Con el campo de documento activo solo
  // se pueden escribir números.
  // ============================================
  const TecladoMovil = ({ onClickTecla, onBorrar, soloNumeros, hayCampo }) => {
    const numeros = "1234567890".split("");
    const fila1 = "QWERTYUIOP".split("");
    const fila2 = "ASDFGHJKLÑ".split("");
    const fila3 = "ZXCVBNM".split("");

    const tecla =
      "h-[clamp(2.75rem,6vh,4.25rem)] min-w-0 flex-1 rounded-xl text-kiosco-titulo font-bold shadow-[0_3px_0_rgba(0,0,0,0.35)] transition-all active:translate-y-0.5 active:scale-95 active:shadow-none";
    const teclaLetra = `${tecla} border-2 border-white bg-white text-tinta active:bg-primario active:text-white disabled:cursor-not-allowed disabled:border-primario-700 disabled:bg-primario-700 disabled:text-white/40 disabled:shadow-none`;
    const teclaNumero = `${tecla} border-2 border-acento-claro bg-acento-claro text-primario-800 active:bg-primario active:text-white`;

    return (
      <div
        className="w-full bg-primario-800 px-3 pb-2 pt-1 shadow-submenu"
        onPointerDown={(e) => e.preventDefault()}
      >
        <div className="mx-auto flex max-w-6xl flex-col gap-1.5">
          <p className="text-center text-kiosco-nota font-bold text-white">
            {!hayCampo
              ? "Toque un campo para empezar a escribir"
              : soloNumeros
                ? "Escriba solo números"
                : "Escriba con el teclado"}
          </p>

          <div className="flex gap-2">
            {numeros.map((n) => (
              <button key={n} type="button" onClick={() => onClickTecla(n)} className={teclaNumero}>
                {n}
              </button>
            ))}
          </div>

          {[fila1, fila2].map((fila, idx) => (
            <div key={idx} className="flex gap-2">
              {fila.map((letra) => (
                <button key={letra} type="button" disabled={soloNumeros} onClick={() => onClickTecla(letra)} className={teclaLetra}>
                  {letra}
                </button>
              ))}
            </div>
          ))}

          {/* Como en el celular: la última fila de letras va centrada y con la tecla de borrar a la derecha */}
          <div className="flex gap-2">
            <span className="min-w-0 flex-[1.5]" aria-hidden="true" />
            {fila3.map((letra) => (
              <button key={letra} type="button" disabled={soloNumeros} onClick={() => onClickTecla(letra)} className={teclaLetra}>
                {letra}
              </button>
            ))}
            <button
              type="button"
              onClick={onBorrar}
              aria-label="Borrar"
              className={`${tecla} flex-[1.5] border-2 border-red-600 bg-red-600 text-white active:bg-red-700`}
            >
              ⌫
            </button>
          </div>

          <button
            type="button"
            disabled={soloNumeros}
            onClick={() => onClickTecla(" ")}
            className={`${tecla} mx-auto w-3/5 flex-none border-2 border-secundario bg-secundario-600 text-white active:bg-secundario disabled:cursor-not-allowed disabled:opacity-40 disabled:shadow-none`}
          >
            ESPACIO
          </button>
        </div>
      </div>
    );
  };

  const escribirTecla = (tecla) => {
    if (!inputActivo.current) return;
    const campo = inputActivo.current;
    setPaciente((prev) => ({ ...prev, [campo.name]: prev[campo.name] + tecla }));
  };

  const borrarTecla = () => {
    if (!inputActivo.current) return;
    const campo = inputActivo.current;
    setPaciente((prev) => ({ ...prev, [campo.name]: prev[campo.name].slice(0, -1) }));
  };

  // ============================================
  // RENDER
  // ============================================
  const campoClase = (nombre) =>
    `w-full rounded-cabecera border-2 px-3 py-2 text-kiosco-cuerpo text-tinta focus:outline-none ${campoActivo === nombre ? "border-primario ring-4 ring-primario/30" : "border-gray-300"}`;
  const estiloEtiqueta = "block text-kiosco-menu font-bold text-tinta";
  const estiloBoton =
    "flex w-full items-center justify-center gap-2 rounded-2xl border-2 px-6 py-2 text-kiosco-menu font-bold shadow-cabecera transition-all active:scale-95";

  return (
    <div className="flex h-screen w-full flex-col pt-[max(8vh,3.5rem)] font-asap">
      {/* FORMULARIO - PARTE SUPERIOR */}
      <div className="flex flex-1 overflow-auto p-2">
        {/* m-auto: centra sin cortar la parte de arriba cuando no cabe */}
        <div className="m-auto w-full max-w-5xl rounded-2xl bg-white px-5 py-2 shadow-submenu">
          <h1 className="text-center text-kiosco-titulo font-bold text-primario">Registro de Paciente</h1>

          {/* INSTRUCCIONES DE ESCANEO */}
          <div className="mt-1 flex items-center gap-3 rounded-cabecera bg-primario-claro px-4 py-1">
            <svg className="h-6 w-6 flex-shrink-0 text-primario" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
            </svg>
            <p className="text-kiosco-cuerpo text-tinta">
              <strong className="text-primario">Escaneo rápido:</strong> pase el código de barras del{" "}
              <strong>reverso de la cédula</strong>.
            </p>
          </div>

          {/* MENSAJE DE ESTADO DE ESCANEO (el texto ya trae su ícono) */}
          {mensajeEscaneo && (
            <p
              className={`mt-3 rounded-cabecera border-l-4 px-4 py-2 text-kiosco-cuerpo font-bold ${mensajeEscaneo.tipo === 'success'
                ? 'border-green-600 bg-verde-claro text-green-700'
                : mensajeEscaneo.tipo === 'warning'
                  ? 'border-amber-600 bg-ambar-claro text-amber-700'
                  : 'border-red-600 bg-red-50 text-red-700'
                }`}
            >
              {mensajeEscaneo.texto}
            </p>
          )}

          {/* CAMPOS */}
          <div className="mt-2 grid grid-cols-1 gap-x-4 gap-y-2 sm:grid-cols-2">
            <label>
              <span className={estiloEtiqueta}>Nombre</span>
              <input
                type="text"
                name="nombre"
                className={campoClase("nombre")}
                value={paciente.nombre}
                onFocus={(e) => { inputActivo.current = e.target; setCampoActivo(e.target.name); }}
                onChange={(e) => handleChange("nombre", e.target.value)}
              />
            </label>

            <label>
              <span className={estiloEtiqueta}>Apellido</span>
              <input
                type="text"
                name="apellido"
                className={campoClase("apellido")}
                value={paciente.apellido}
                onFocus={(e) => { inputActivo.current = e.target; setCampoActivo(e.target.name); }}
                onChange={(e) => handleChange("apellido", e.target.value)}
              />
            </label>

            <label>
              <span className={estiloEtiqueta}>Tipo de documento</span>
              <select
                name="tipo_documento"
                className={`${campoClase("tipo_documento")} bg-white`}
                value={paciente.tipo_documento}
                onFocus={() => { inputActivo.current = null; setCampoActivo(""); }}
                onChange={(e) => handleChange("tipo_documento", e.target.value)}
              >
                <option value="">Seleccione...</option>
                <option value="CC">Cédula de ciudadanía</option>
                <option value="TI">Tarjeta de identidad</option>
                <option value="CE">Cédula de extranjería</option>
                <option value="PA">Pasaporte</option>
                <option value="RC">Registro Civil</option>
              </select>
            </label>

            <label>
              <span className={estiloEtiqueta}>Número de documento</span>
              <input
                type="text"
                name="numero_documento"
                className={campoClase("numero_documento")}
                value={paciente.numero_documento}
                onFocus={(e) => { inputActivo.current = e.target; setCampoActivo(e.target.name); }}
                onChange={(e) =>
                  handleChange("numero_documento", e.target.value.replace(/\D/g, ""))
                }
              />
            </label>
          </div>

          {/* BOTONES DE ACCIÓN */}
          <div className="mt-2 flex flex-col gap-3 sm:flex-row">
            <button type="button" className={`${estiloBoton} border-primario bg-primario text-white`} onClick={handleGuardar}>
              Guardar registro
            </button>
            <button type="button" className={`${estiloBoton} border-primario bg-white text-primario`} onClick={limpiarFormulario}>
              Limpiar
            </button>
            <button type="button" className={`${estiloBoton} border-red-600 bg-white text-red-600`} onClick={() => navigate(-1)}>
              Cancelar
            </button>
          </div>
        </div>
      </div>

      {/* TECLADO - PARTE INFERIOR */}
      <TecladoMovil onClickTecla={escribirTecla} onBorrar={borrarTecla} soloNumeros={campoActivo === "numero_documento"} hayCampo={Boolean(campoActivo)} />
    </div>
  );
}
