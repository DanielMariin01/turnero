import React, { useState, useRef, useEffect, useLayoutEffect } from "react";
import { useNavigate } from "react-router-dom";
import Swal from "sweetalert2";
import { connectQZ, isQZConnected } from "../qzConfig";
import "./kiosco.css";



// Ícono de estado: círculo de color con el símbolo en blanco (verde = correcto, rojo = error, ámbar = aviso).
function IconoEstado({ tipo = "ok", className = "h-7 w-7" }) {
    const color = tipo === "ok" ? "#16A34A" : tipo === "error" ? "#DC2626" : "#D97706";
    const simbolo = tipo === "ok"
        ? "M7 12.5l3.2 3.2L17 9"
        : tipo === "error"
            ? "M8.5 8.5l7 7M15.5 8.5l-7 7"
            : "M12 7v6M12 16.5v.5";
    return (
        <svg className={`flex-shrink-0 ${className}`} viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="11" fill={color} />
            <path d={simbolo} stroke="#fff" strokeWidth="2.5" fill="none" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

// Check de línea (sin fondo): marca de campo diligenciado o de números que coinciden.
function CheckCampo({ derecha = "right-3", enLinea = false, tipo = "ok" }) {
    const color = tipo === "ok" ? "text-green-600" : "text-red-600";
    const posicion = enLinea ? "h-6 w-6" : `pointer-events-none absolute ${derecha} top-1/2 h-7 w-7 -translate-y-1/2`;
    return (
        <svg className={`${posicion} ${color}`} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="2.5"
                d={tipo === "ok"
                    ? "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                    : "M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"}
            />
        </svg>
    );
}

// Aviso "ya tiene un turno": muestra turno e ingreso y un contador (min:seg) que baja hasta poder pedir otro.
function formatoContador(segundos) {
    const m = Math.floor(segundos / 60);
    const s = segundos % 60;
    return `${String(m).padStart(2, "0")}:${String(s).padStart(2, "0")}`;
}

function mostrarTurnoExistente({ numero_turno, ingreso_consecutivo, restante_segundos }) {
    const finaliza = Date.now() + restante_segundos * 1000;
    let intervalo = null;

    return Swal.fire({
        icon: "info",
        title: "Usted ya tiene un turno",
        html: `
            <p>Turno: <b>${numero_turno ?? ""}</b></p>
            <p>Ingreso: <b>${ingreso_consecutivo ?? ""}</b></p>
            <p style="margin-top:12px">Podrá generar otro turno en:</p>
            <p id="contador-turno" style="font-size:2.5rem;font-weight:700">${formatoContador(restante_segundos)}</p>
            <p style="font-size:0.85rem">minutos : segundos</p>
        `,
        confirmButtonText: "Aceptar",
        allowOutsideClick: false,
        didOpen: () => {
            const el = document.getElementById("contador-turno");
            intervalo = setInterval(() => {
                const faltan = Math.max(0, Math.ceil((finaliza - Date.now()) / 1000));
                if (el) el.textContent = formatoContador(faltan);
                if (faltan <= 0) Swal.close();
            }, 250);
        },
        willClose: () => clearInterval(intervalo),
    });
}

export default function UrgenciasPage() {
    const navigate = useNavigate();
    const procesandoRef = useRef(false);

    const [paciente, setPaciente] = useState({
        nombre: "",
        apellido: "",
        tipo_documento: "",
        numero_documento: "",
        fecha_nacimiento: "",
        sexo: "",
    });

    const inputActivo = useRef(null);
    const [campoActivo, setCampoActivo] = useState("");
    const [abiertoSexo, setAbiertoSexo] = useState(false);
    const contenedorRef = useRef(null);
    const tarjetaRef = useRef(null);
    const [escala, setEscala] = useState(1);
    // El buffer del escáner es una referencia: una cédula trae cientos de caracteres y no debe redibujar la pantalla por cada uno.
    const scanBufferRef = useRef('');
    const procesarCedulaRef = useRef(null);
    const [mensajeEscaneo, setMensajeEscaneo] = useState('');
    const scanTimeoutRef = useRef(null);
    const [generando, setGenerando] = useState(false);
    const [mostrarFaltantes, setMostrarFaltantes] = useState(false); // tras pulsar "Generar Turno", resalta lo que falta
    const [fechaDia, setFechaDia] = useState('');
    const [fechaMes, setFechaMes] = useState('');
    const [fechaAnio, setFechaAnio] = useState('');
    const [textoDia, setTextoDia] = useState('');
    const [abiertoDia, setAbiertoDia] = useState(false);
    const [textoAnio, setTextoAnio] = useState('');
    const [abiertoAnio, setAbiertoAnio] = useState(false);
    const [confirmarNumeroDocumento, setConfirmarNumeroDocumento] = useState('');


    useEffect(() => {
        if (paciente.fecha_nacimiento) {
            const [anio, mes, dia] = paciente.fecha_nacimiento.split('-');
            setFechaAnio(anio || '');
            setFechaMes(mes || '');
            setFechaDia(dia || '');
        } else {
            setFechaAnio('');
            setFechaMes('');
            setFechaDia('');
        }
    }, [paciente.fecha_nacimiento]);

    const actualizarFecha = (dia, mes, anio) => {
        if (dia && mes && anio) {
            // Validar que el día exista en ese mes/año (ej. 31 de febrero)
            const diasEnMes = new Date(anio, mes, 0).getDate();
            const diaFinal = Math.min(parseInt(dia), diasEnMes);
            const fecha = `${anio}-${mes.padStart(2, '0')}-${String(diaFinal).padStart(2, '0')}`;
            handleChange('fecha_nacimiento', fecha);
        } else {
            handleChange('fecha_nacimiento', '');
        }
    };

    // ============================================
    // CONTRATO / EPS
    // ============================================
    const [contratos, setContratos] = useState([]);
    const [busquedaContrato, setBusquedaContrato] = useState('');
    const [contratoSeleccionado, setContratoSeleccionado] = useState(null);

    useEffect(() => {
        fetch('/api/contratos')
            .then(res => res.json())
            .then(data => setContratos(data))
            .catch(err => console.error('Error cargando contratos:', err));
    }, []);

    // Esta pantalla no lleva la cabecera de logo y hora.
    useEffect(() => {
        document.body.classList.add('sin-cabecera-kiosco');
        return () => document.body.classList.remove('sin-cabecera-kiosco');
    }, []);

    // El formulario nunca lleva scroll: si el alto de la pantalla no alcanza, se reduce para que quepa.
    useLayoutEffect(() => {
        const ajustar = () => {
            const contenedor = contenedorRef.current;
            const tarjeta = tarjetaRef.current;
            if (!contenedor || !tarjeta) return;
            const libre = contenedor.clientHeight - 8;
            const natural = tarjeta.offsetHeight;
            setEscala(natural > libre ? Math.max(0.5, libre / natural) : 1);
        };
        ajustar();
        const observador = new ResizeObserver(ajustar);
        observador.observe(contenedorRef.current);
        observador.observe(tarjetaRef.current);
        return () => observador.disconnect();
    }, []);

    useEffect(() => {
        connectQZ().catch(err => console.error("QZ no conectó al iniciar:", err));
    }, []);

    // ============================================
    // TIMER DE INACTIVIDAD (30 segundos)
    // ============================================
    useEffect(() => {
        let timer = setTimeout(() => navigate("/Urgencias"), 30000);

        const resetTimer = () => {
            clearTimeout(timer);
            timer = setTimeout(() => navigate("/Urgencias"), 30000);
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
            const elementoActivo = document.activeElement;
            const esInputManual = elementoActivo.tagName === 'INPUT' ||
                elementoActivo.tagName === 'TEXTAREA' ||
                elementoActivo.tagName === 'SELECT';

            if (esInputManual && inputActivo.current) {
                return;
            }

            if (e.key === 'Enter') {
                if (scanBufferRef.current.length > 5) {
                    e.preventDefault();
                    procesarCedulaRef.current(scanBufferRef.current);
                    scanBufferRef.current = '';
                }
                return;
            }

            if (e.key === 'Shift' || e.key === 'Control' || e.key === 'Alt' || e.key === 'Meta') {
                return;
            }

            if (!e.ctrlKey && !e.altKey && !e.metaKey) {
                let char = e.key;

                if (e.key === 'Tab') {
                    char = '\t';
                    e.preventDefault();
                } else if (e.key === ' ') {
                    char = ' ';
                    e.preventDefault();
                } else if (e.key.length === 1) {
                    e.preventDefault();
                }

                scanBufferRef.current += char;

                clearTimeout(scanTimeoutRef.current);
                scanTimeoutRef.current = setTimeout(() => {
                    scanBufferRef.current = '';
                }, 200);
            }
        };

        window.addEventListener('keydown', handleScan);
        return () => {
            window.removeEventListener('keydown', handleScan);
            clearTimeout(scanTimeoutRef.current);
        };
    }, []);

    // ============================================
    // MOSTRAR MENSAJE TEMPORAL
    // ============================================
    const mostrarMensaje = (mensaje, tipo) => {
        setMensajeEscaneo({ texto: mensaje, tipo });
        setTimeout(() => setMensajeEscaneo(''), 4000);
    };

    // ============================================
    // SONIDO DE ÉXITO
    // ============================================
    const playSuccessSound = () => {
        try {
            const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBTGH0fPTgjMGHm7A7+OZURE=');
            audio.volume = 0.3;
            audio.play().catch(() => { });
        } catch (e) { }
    };

    // ============================================
    // PROCESAR CÉDULA COLOMBIANA + VERIFICAR PACIENTE
    // ============================================
    const procesarCedulaColombia = async (codigoCompleto) => {
        try {
            let partes = [];
            let formatoDetectado = '';

            if (codigoCompleto.includes('\t')) {
                formatoDetectado = 'TAB';
                partes = codigoCompleto.split('\t');
            } else if (codigoCompleto.includes('  ')) {
                formatoDetectado = 'ESPACIOS MÚLTIPLES';
                partes = codigoCompleto.split(/\s{2,}/).map(p => p.trim()).filter(Boolean);
            } else if (codigoCompleto.includes('$')) {
                formatoDetectado = '$';
                partes = codigoCompleto.split('$');
            } else if (codigoCompleto.includes('|')) {
                formatoDetectado = '|';
                partes = codigoCompleto.split('|');
            } else if (codigoCompleto.includes('^')) {
                formatoDetectado = '^';
                partes = codigoCompleto.split('^');
            } else if (codigoCompleto.includes(' ')) {
                formatoDetectado = 'ESPACIO SIMPLE';
                partes = codigoCompleto.split(' ').filter(Boolean);
            } else {
                mostrarMensaje('⚠️ Formato de cédula no reconocido. Por favor use entrada manual.', 'warning');
                return;
            }

            let numeroDocumento, nombres, apellidos;
            let fechaNacimiento = '';
            let sexo = '';

            if (formatoDetectado === '$') {
                if (partes.length < 6) {
                    mostrarMensaje('⚠️ Código incompleto. Intente nuevamente.', 'warning');
                    return;
                }
                apellidos = [partes[2]?.trim(), partes[3]?.trim()].filter(Boolean).join(' ');
                nombres = [partes[4]?.trim(), partes[5]?.trim()].filter(Boolean).join(' ');
                numeroDocumento = (partes[1]?.trim() || '').replace(/^0+/, '');
            } else {
                if (partes.length < 5) {
                    mostrarMensaje('⚠️ Código de cédula incompleto. Intente nuevamente.', 'warning');
                    return;
                }
                apellidos = [partes[1]?.trim(), partes[2]?.trim()].filter(Boolean).join(' ');
                nombres = [partes[3]?.trim(), partes[4]?.trim()].filter(Boolean).join(' ');
                numeroDocumento = (partes[0]?.trim() || '').replace(/^0+/, '');

                // Extraer fecha de nacimiento y sexo, según el formato de cédula (antigua vs nueva)
                if (partes.length >= 8) {
                    // Cédula ANTIGUA: sexo en [5], fecha DDMMYYYY en [6]
                    sexo = (partes[5]?.trim() || '').toUpperCase();
                    const fechaRaw = partes[6]?.trim() || '';
                    if (fechaRaw.length === 8) {
                        const dia = fechaRaw.substring(0, 2);
                        const mes = fechaRaw.substring(2, 4);
                        const anio = fechaRaw.substring(4, 8);
                        fechaNacimiento = `${anio}-${mes}-${dia}`;
                    }
                } else if (partes.length === 7) {
                    // Cédula NUEVA: fecha AAMMDD en [5], sexo en [6]
                    const fechaRaw = partes[5]?.trim() || '';
                    sexo = (partes[6]?.trim() || '').toUpperCase();
                    if (fechaRaw.length === 6) {
                        const aa = parseInt(fechaRaw.substring(0, 2), 10);
                        const mes = fechaRaw.substring(2, 4);
                        const dia = fechaRaw.substring(4, 6);
                        const anioActual = new Date().getFullYear();
                        const siglo2000 = 2000 + aa;
                        const anio = siglo2000 > anioActual ? 1900 + aa : siglo2000;
                        fechaNacimiento = `${anio}-${mes}-${dia}`;
                    }
                }
            }

            if (!numeroDocumento || !nombres || !apellidos) {
                mostrarMensaje('⚠️ Datos incompletos en la cédula.', 'warning');
                return;
            }
            // Los datos de la cédula se muestran al instante; no se espera a la consulta del paciente.
            setPaciente({
                nombre: nombres,
                apellido: apellidos,
                tipo_documento: '',
                numero_documento: numeroDocumento,
                fecha_nacimiento: fechaNacimiento,
                sexo: sexo,
            });
            setConfirmarNumeroDocumento(numeroDocumento);
            mostrarMensaje('✅ Cédula escaneada. Seleccione el tipo de documento.', 'success');

            // En segundo plano: si el paciente ya existe, se completa el tipo de documento y sus datos.
            fetch(`/api/pacientes/${numeroDocumento}`)
                .then((response) => (response.ok ? response.json() : null))
                .then((data) => {
                    if (!data) return;
                    // Solo si el formulario sigue siendo de esta cédula (no la limpiaron ni escanearon otra).
                    setPaciente((prev) => prev.numero_documento !== numeroDocumento ? prev : {
                        ...prev,
                        nombre: data.nombre,
                        apellido: data.apellido,
                        tipo_documento: data.tipo_documento,
                    });
                    mostrarMensaje('✅ Paciente encontrado, datos cargados', 'success');
                })
                .catch(() => { /* sin conexión: queda con los datos de la cédula */ });

            playSuccessSound();
        } catch (error) {
            console.error('❌ Error procesando cédula:', error);
            mostrarMensaje('❌ Error al procesar la cédula. Intente nuevamente.', 'error');
        }
    };

    // La función se guarda en una referencia para que el detector de teclado siempre use la última versión.
    procesarCedulaRef.current = procesarCedulaColombia;

    // ============================================
    // BUSCAR PACIENTE SI EXISTE EN LA BASE DE DATOS CLINICA
    // ============================================

    const buscarPacienteClinica = async (documento) => {
        if (!documento || documento.length < 6) return;

        try {
            const response = await fetch(`/api/clinica/pacientes/${documento}`);
            if (response.ok) {
                const data = await response.json();
                setPaciente(prev => ({
                    ...prev,
                    nombre: data.nombre.toUpperCase(),
                    apellido: data.apellido.toUpperCase(),
                    tipo_documento: data.tipo_documento,
                    fecha_nacimiento: data.fecha_nacimiento
                        ? data.fecha_nacimiento.substring(0, 10)
                        : prev.fecha_nacimiento,
                    sexo: data.sexo || prev.sexo,
                }));

                // La EPS no se autocompleta: el paciente puede venir con otra distinta a la que tenía registrada.

                mostrarMensaje('✅ Paciente encontrado en la clínica, datos cargados', 'success');
            }
        } catch (err) {
            console.error('Error consultando paciente en la clínica:', err);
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
    // GENERAR TURNO
    // ============================================
    const preguntarPrioridadEspecial = () => {
        return Swal.fire({
            title: "¿Usted tiene alguna de estas condiciones?",
            html: `
    <div style="font-size: 2.6rem; line-height: 1.5; text-align: left; display: inline-block; margin: 12px 0;">
        <div>• Tiene <b>60 años o más</b></div>
        <div>• Es <b>menor de 10 años</b></div>
        <div>• Está en <b>embarazo</b></div>
        <div>• Tiene una <b>discapacidad</b></div>
    </div>
`,
            width: "60rem",
            showConfirmButton: true,
            showDenyButton: true,
            confirmButtonText: "SÍ",
            denyButtonText: "NO",
            confirmButtonColor: "#5564A8",
            denyButtonColor: "#6b7280",
            allowOutsideClick: false,
            allowEscapeKey: false,
            customClass: {
                title: "swal-prioridad-titulo",
                confirmButton: "swal-prioridad-boton",
                denyButton: "swal-prioridad-boton",
            },
            didOpen: () => {
                const titulo = Swal.getTitle();
                if (titulo) titulo.style.fontSize = "3.2rem";
                [Swal.getConfirmButton(), Swal.getDenyButton()].forEach((boton) => {
                    if (boton) {
                        boton.style.fontSize = "3rem";
                        boton.style.padding = "0.6em 2.5em";
                        boton.style.minWidth = "12rem";
                    }
                });
            },
        });
    };

    const handleGuardar = async () => {
        setMostrarFaltantes(true);
        if (!paciente.nombre.trim()) {
            Swal.fire({ title: "Campo requerido", text: "Por favor ingrese el nombre del paciente", icon: "warning", confirmButtonText: "Aceptar" });
            return;
        }
        if (!paciente.apellido.trim()) {
            Swal.fire({ title: "Campo requerido", text: "Por favor ingrese el apellido del paciente", icon: "warning", confirmButtonText: "Aceptar" });
            return;
        }
        if (!paciente.tipo_documento) {
            Swal.fire({ title: "Campo requerido", text: "Por favor seleccione el tipo de documento", icon: "warning", confirmButtonText: "Aceptar" });
            return;
        }
        if (!paciente.numero_documento.trim()) {
            Swal.fire({ title: "Campo requerido", text: "Por favor ingrese el número de documento", icon: "warning", confirmButtonText: "Aceptar" });
            return;
        }
        if (!paciente.fecha_nacimiento) {
            Swal.fire({ title: "Campo requerido", text: "Por favor ingrese la fecha de nacimiento", icon: "warning", confirmButtonText: "Aceptar" });
            return;
        }
        if (!paciente.sexo) {
            Swal.fire({ title: "Campo requerido", text: "Por favor seleccione el sexo", icon: "warning", confirmButtonText: "Aceptar" });
            return;
        }
        if (!contratoSeleccionado) {
            Swal.fire({ title: "Campo requerido", text: "Por favor busque y seleccione su EPS, SOAT o Particular", icon: "warning", confirmButtonText: "Aceptar" });
            return;
        }
        if (paciente.numero_documento !== confirmarNumeroDocumento) {
            Swal.fire({
                title: "Los números de documento no son iguales",
                html: `
    <p style="font-size: 1.1rem;">
        Escribió dos números distintos. Por favor compárelos:
    </p>
    <div style="font-size: 1.2rem; text-align: left; display: inline-block; margin: 8px 0;">
        <div><b>Número de documento:</b> ${paciente.numero_documento}</div>
        <div><b>Confirmación:</b> ${confirmarNumeroDocumento}</div>
    </div>
    <p style="font-size: 1.1rem;">
        Deben ser <b>exactamente iguales</b>. Corrija el que esté mal e intente de nuevo.
    </p>
`,
                icon: "warning",
                confirmButtonText: "Corregir",
                confirmButtonColor: "#f59e0b"
            });
            return;
        }
        const tiposConEdadExacta = ['CN', 'RC', 'TI', 'CC'];
        const tiposConEdadGenerica = ['AS', 'MS'];

        if (tiposConEdadExacta.includes(paciente.tipo_documento)) {
            const edad = calcularEdad(paciente.fecha_nacimiento);
            const tiposPermitidos = tiposDocumentoPermitidosPorEdad(edad);
            if (tiposPermitidos && !tiposPermitidos.includes(paciente.tipo_documento)) {
                const nombresEsperados = tiposPermitidos
                    .map(t => NOMBRES_TIPO_DOCUMENTO[t])
                    .join(' o ');
                Swal.fire({
                    title: "Tipo de documento incorrecto",
                    text: `Según la fecha de nacimiento, el paciente tiene ${edad} años y debería tener ${nombresEsperados}, no ${NOMBRES_TIPO_DOCUMENTO[paciente.tipo_documento]}.`,
                    icon: "error",
                    confirmButtonText: "Corregir"
                });
                return;
            }
        } else if (tiposConEdadGenerica.includes(paciente.tipo_documento)) {
            const edad = calcularEdad(paciente.fecha_nacimiento);
            if (tipoDocumentoEsIncompatibleConEdad(paciente.tipo_documento, edad)) {
                Swal.fire({
                    title: "Tipo de documento incorrecto",
                    text: `Según la fecha de nacimiento, el paciente tiene ${edad} años, lo cual no es compatible con "${NOMBRES_TIPO_DOCUMENTO[paciente.tipo_documento]}".`,
                    icon: "error",
                    confirmButtonText: "Corregir"
                });
                return;
            }
        }

        if (procesandoRef.current) return;

        const respuestaPrioridad = await preguntarPrioridadEspecial();

        if (!respuestaPrioridad.isConfirmed && !respuestaPrioridad.isDenied) return;
        const prioridadEspecial = respuestaPrioridad.isConfirmed;

        procesandoRef.current = true;
        setGenerando(true);

        Swal.fire({
            title: "Generando turno...",
            text: "Por favor espere",
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
        });

        let turnoCreado = null;

        try {
            const datosMayus = {
                nombre: paciente.nombre.toUpperCase(),
                apellido: paciente.apellido.toUpperCase(),
                tipo_documento: paciente.tipo_documento,
                numero_documento: paciente.numero_documento,
                fecha_nacimiento: paciente.fecha_nacimiento,
                sexo: paciente.sexo,
                contrato_nit: contratoSeleccionado.nit,
                contrato_nombre: contratoSeleccionado.nombre,
                prioridad_especial: prioridadEspecial,
            };

            const response = await fetch("/api/turno/urgencias", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(datosMayus),
            });

            const data = await response.json();

            if (response.status === 409 && data.turno_existente) {
                await mostrarTurnoExistente(data.turno_existente);
                procesandoRef.current = false;
                setGenerando(false);
                return;
            }

            if (!response.ok) {
                throw new Error(data.message || "Error al generar el turno");
            }

            turnoCreado = data.turno;
        } catch (error) {
            console.error("Error creando turno:", error);
            Swal.fire({
                title: "Error",
                text: error.message || "No se pudo generar el turno.",
                icon: "error",
                confirmButtonText: "Cerrar",
            });
            procesandoRef.current = false;
            setGenerando(false);
            return;
        }

        if (turnoCreado?.id_turno) {
            try {
                const printResponse = await fetch(`/api/turnos/${turnoCreado.id_turno}/imprimir`);
                if (!printResponse.ok) throw new Error(`Error del servidor: ${printResponse.status}`);

                const printData = await printResponse.json();

                if (printData.ok && printData.comandos) {
                    if (!isQZConnected()) await connectQZ();
                    const config = window.qz.configs.create("TurneroPrinter");
                    const data_print = [{ type: 'raw', format: 'base64', data: printData.comandos }];
                    await window.qz.print(config, data_print);
                }
            } catch (printError) {
                console.error("Error imprimiendo:", printError);

                try {
                    await fetch(`/api/turno/urgencias/${turnoCreado.id_turno}/revertir`, { method: 'POST' });
                } catch (revertError) {
                    console.error("Error revirtiendo turno:", revertError);
                }

                await Swal.fire({
                    icon: "error",
                    title: "No se pudo imprimir su turno",
                    text: "Por seguridad, cancelamos el proceso. Por favor verifique la impresora e intente de nuevo.",
                    confirmButtonColor: "#d33",
                });
                procesandoRef.current = false;
                setGenerando(false);
                limpiarFormulario();
                navigate("/Urgencias");
                return;
            }
        }

        await Swal.fire({
            title: "¡Turno creado!",
            text: `Tu turno de urgencias fue registrado: ${turnoCreado?.numero_turno ?? ''}`,
            icon: "success",
            confirmButtonText: "Aceptar",
        });

        procesandoRef.current = false;
        setGenerando(false);
        limpiarFormulario();
        navigate("/Urgencias");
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
            fecha_nacimiento: "",
            sexo: "",
        });
        setMensajeEscaneo('');
        setConfirmarNumeroDocumento('');
        inputActivo.current = null;
        setCampoActivo("");
        setBusquedaContrato('');
        setContratoSeleccionado(null);
        setFechaDia('');
        setFechaMes('');
        setFechaAnio('');
        setTextoDia('');
        setTextoAnio('');
        setAbiertoDia(false);
        setAbiertoAnio(false);
        setAbiertoSexo(false);
        setMostrarFaltantes(false);
    };
    // Día y año: se escribe y la lista flota debajo, igual que el buscador de EPS.
    const SelectBuscador = ({ opciones, valor, placeholder, onSeleccionar, onFocusCampo, texto, setTexto, abierto, setAbierto, nombreCampo, alinear = "left" }) => {
        const etiquetaSeleccionada = opciones.find((o) => o.value === valor)?.label || "";
        const filtradas = opciones
            .filter((o) => o.label.includes(texto) || o.value.includes(texto))
            .sort((a, b) => (b.label.startsWith(texto) ? 1 : 0) - (a.label.startsWith(texto) ? 1 : 0));
        const mostradas = filtradas.slice(0, 5);

        return (
            <div className="relative">
                <input
                    type="text"
                    inputMode="numeric"
                    placeholder={placeholder}
                    className={campoClase(nombreCampo)}
                    value={abierto ? texto : etiquetaSeleccionada}
                    onFocus={(e) => {
                        setTexto("");
                        setAbierto(true);
                        onFocusCampo?.(e);
                    }}
                    onBlur={() => setAbierto(false)}
                    onChange={(e) => setTexto(e.target.value.replace(/\D/g, ""))}
                />
                {abierto && texto.length > 0 && (
                    <div
                        className={`absolute top-full z-20 mt-1 w-72 overflow-hidden rounded-cabecera border-2 border-primario bg-white shadow-submenu ${alinear === "right" ? "right-0" : "left-0"}`}
                        onPointerDown={(e) => e.preventDefault()}
                    >
                        <p className="bg-primario-claro px-4 py-2 text-kiosco-nota font-bold text-primario">
                            {filtradas.length === 0
                                ? "No hay resultados."
                                : filtradas.length > mostradas.length
                                    ? `${mostradas.length} de ${filtradas.length}. Escriba más números.`
                                    : `${filtradas.length} ${filtradas.length === 1 ? "resultado" : "resultados"}. Toque uno.`}
                        </p>
                        {mostradas.map((o) => (
                            <button
                                key={o.value}
                                type="button"
                                className="flex min-h-[3.25rem] w-full items-center border-t border-primario-claro px-4 py-2 text-left text-kiosco-cuerpo text-tinta active:bg-primario active:text-white"
                                onClick={() => { onSeleccionar(o.value); setTexto(""); setAbierto(false); }}
                            >
                                <span>{resaltar(o.label, [texto])}</span>
                            </button>
                        ))}
                    </div>
                )}
            </div>
        );
    };

    // ============================================
    // TECLADO EN PANTALLA: igual que el del registro (teclas grandes,
    // orden de celular y colores de la paleta). En día y año solo
    // se pueden escribir números.
    // ============================================
    const TecladoMovil = ({ onClickTecla, onBorrar, soloNumeros, hayCampo }) => {
        const numeros = "1234567890".split("");
        const fila1 = "QWERTYUIOP".split("");
        const fila2 = "ASDFGHJKLÑ".split("");
        const fila3 = "ZXCVBNM".split("");

        const tecla =
            "h-[clamp(2.5rem,5.4vh,4.25rem)] min-w-0 flex-1 rounded-xl text-[clamp(1.25rem,3.4vh,2rem)] font-bold shadow-[0_3px_0_rgba(0,0,0,0.35)] transition-all active:translate-y-0.5 active:scale-95 active:shadow-none";
        const teclaLetra = `${tecla} border-2 border-white bg-white text-tinta active:bg-primario active:text-white disabled:cursor-not-allowed disabled:border-primario-700 disabled:bg-primario-700 disabled:text-white/40 disabled:shadow-none`;
        const teclaNumero = `${tecla} border-2 border-acento-claro bg-acento-claro text-primario-800 active:bg-primario active:text-white`;

        return (
            <div
                className="w-full bg-primario-800 px-3 pb-2 pt-1 shadow-submenu"
                onPointerDown={(e) => e.preventDefault()}
            >
                <div className="mx-auto flex max-w-6xl flex-col gap-1">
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

        if (campo.name === 'busqueda_contrato') {
            setBusquedaContrato(prev => prev + tecla);
            setContratoSeleccionado(null);
            return;
        }
        if (campo.name === 'dia_nacimiento') {
            setTextoDia(prev => (prev + tecla).replace(/\D/g, ''));
            return;
        }
        if (campo.name === 'anio_nacimiento') {
            setTextoAnio(prev => (prev + tecla).replace(/\D/g, ''));
            return;
        }
        if (campo.name === 'confirmar_numero_documento') {
            const regla = REGLAS_DOCUMENTO[paciente.tipo_documento];
            const maxLen = regla?.maxLength || 20;
            if (confirmarNumeroDocumento.length >= maxLen) {
                return;
            }
            setConfirmarNumeroDocumento(prev => prev + tecla);
            return;
        }

        setPaciente((prev) => ({ ...prev, [campo.name]: prev[campo.name] + tecla }));
    };

    const borrarTecla = () => {
        if (!inputActivo.current) return;
        const campo = inputActivo.current;

        if (campo.name === 'busqueda_contrato') {
            setBusquedaContrato(prev => prev.slice(0, -1));
            setContratoSeleccionado(null);
            return;
        }
        if (campo.name === 'dia_nacimiento') {
            setTextoDia(prev => prev.slice(0, -1));   // ⬅️ corregido: quita el último carácter
            return;
        }
        if (campo.name === 'anio_nacimiento') {
            setTextoAnio(prev => prev.slice(0, -1));   // ⬅️ corregido: quita el último carácter
            return;
        }
        if (campo.name === 'confirmar_numero_documento') {
            setConfirmarNumeroDocumento(prev => prev.slice(0, -1));
            return;
        }

        setPaciente((prev) => ({ ...prev, [campo.name]: prev[campo.name].slice(0, -1) }));
    };

    const calcularEdad = (fechaNacimiento) => {
        if (!fechaNacimiento) return null;
        const hoy = new Date();
        const nacimiento = new Date(fechaNacimiento);
        let edad = hoy.getFullYear() - nacimiento.getFullYear();
        const diferenciaMes = hoy.getMonth() - nacimiento.getMonth();
        if (diferenciaMes < 0 || (diferenciaMes === 0 && hoy.getDate() < nacimiento.getDate())) {
            edad--;
        }
        return edad;
    };

    const tiposDocumentoPermitidosPorEdad = (edad) => {
        if (edad === null) return null;
        if (edad < 1) return ['CN', 'RC'];   // ← ahora permite CN y RC
        if (edad < 7) return ['RC'];
        if (edad < 18) return ['TI'];
        return ['CC'];
    };

    // ⬇️ NUEVO: agrega esta función aquí
    const tipoDocumentoEsIncompatibleConEdad = (tipoDocumento, edad) => {
        if (edad === null) return false;
        if (tipoDocumento === 'AS' && edad < 18) return true;
        if (tipoDocumento === 'MS' && edad >= 18) return true;
        return false;
    };

    const SEXOS = { M: 'Masculino', F: 'Femenino' };

    const NOMBRES_TIPO_DOCUMENTO = {
        CC: 'Cédula de ciudadanía',
        TI: 'Tarjeta de identidad',
        CE: 'Cédula de extranjería',
        PA: 'Pasaporte',
        RC: 'Registro civil de nacimiento',
        AS: 'Adulto sin identificación',   // ⬅️ NUEVO
        CN: 'Certificado de nacido vivo',  // ⬅️ NUEVO
        MS: 'Menor sin identificación',    // ⬅️ NUEVO
    };



    const REGLAS_DOCUMENTO = {
        CC: { maxLength: 10, soloNumeros: true },
        TI: { maxLength: 11, soloNumeros: true },
        CE: { maxLength: 7, soloNumeros: true },
        PA: { maxLength: 16, soloNumeros: false },
        RC: { maxLength: 10, soloNumeros: true },
        CN: { maxLength: 10, soloNumeros: true },
        NIT: { maxLength: 10, soloNumeros: true },
        PE: { maxLength: 15, soloNumeros: true },
        PT: { maxLength: 15, soloNumeros: true },
        TE: { maxLength: 7, soloNumeros: true },
        CD: { maxLength: 16, soloNumeros: false },
        DE: { maxLength: 16, soloNumeros: false },
        SC: { maxLength: 16, soloNumeros: false },
        AS: { maxLength: 15, soloNumeros: false },
        MS: { maxLength: 15, soloNumeros: false },
        SI: { maxLength: 15, soloNumeros: false },
    };


    const opcionesDia = Array.from({ length: 31 }, (_, i) => ({
        value: String(i + 1).padStart(2, "0"),
        label: String(i + 1),
    }));

    const opcionesAnio = Array.from(
        { length: new Date().getFullYear() - 1900 + 1 },
        (_, i) => {
            const a = String(new Date().getFullYear() - i);
            return { value: a, label: a };
        }
    );
    // ============================================
    // AYUDAS VISUALES DEL RENDER
    // ============================================
    // Todos los campos con borde de color; el que se está escribiendo se resalta.
    // Confirmación del documento en vivo: coincide / no coincide / todavía escribiendo.
    const estadoConfirmacion = !confirmarNumeroDocumento
        ? ""
        : confirmarNumeroDocumento === paciente.numero_documento
            ? "ok"
            : paciente.numero_documento.startsWith(confirmarNumeroDocumento) ? "escribiendo" : "mal";

    // Tipo de documento contra la edad (misma regla que valida al generar el turno, pero avisando antes).
    const avisoTipoEdad = (() => {
        const tipo = paciente.tipo_documento;
        if (!tipo || !paciente.fecha_nacimiento) return "";
        const edad = calcularEdad(paciente.fecha_nacimiento);
        if (["CN", "RC", "TI", "CC"].includes(tipo)) {
            const permitidos = tiposDocumentoPermitidosPorEdad(edad);
            if (permitidos && !permitidos.includes(tipo)) {
                return `Con ${edad} años el documento debería ser: ${permitidos.map((p) => NOMBRES_TIPO_DOCUMENTO[p]).join(" o ")}.`;
            }
        } else if (["AS", "MS"].includes(tipo) && tipoDocumentoEsIncompatibleConEdad(tipo, edad)) {
            return `Con ${edad} años no corresponde "${NOMBRES_TIPO_DOCUMENTO[tipo]}".`;
        }
        return "";
    })();

    const erroresCampo = {
        confirmar_numero_documento: estadoConfirmacion === "mal",
        tipo_documento: Boolean(avisoTipoEdad),
    };

    // Resumen para guiar: qué falta, qué está mal o si ya se puede generar el turno.
    const faltantes = [
        !paciente.tipo_documento && "tipo de documento",
        !paciente.numero_documento && "número de documento",
        !confirmarNumeroDocumento && "confirmación del número",
        !paciente.nombre.trim() && "nombre",
        !paciente.apellido.trim() && "apellido",
        !paciente.fecha_nacimiento && "fecha de nacimiento",
        !paciente.sexo && "sexo",
        !contratoSeleccionado && "EPS o seguro",
    ].filter(Boolean);
    const problemas = [
        estadoConfirmacion === "mal" ? "Los números de documento no coinciden." : "",
        avisoTipoEdad,
    ].filter(Boolean);

    // Un campo lleno se ve distinto (borde verde y valor en negrita) para ubicar rápido lo que ya se escribió y corregirlo.
    const valoresCampo = {
        tipo_documento: paciente.tipo_documento,
        numero_documento: paciente.numero_documento,
        confirmar_numero_documento: confirmarNumeroDocumento,
        nombre: paciente.nombre,
        apellido: paciente.apellido,
        sexo: paciente.sexo,
        dia_nacimiento: fechaDia,
        mes_nacimiento: fechaMes,
        anio_nacimiento: fechaAnio,
        busqueda_contrato: contratoSeleccionado ? "seleccionado" : "",
    };
    // Campos vacíos que se resaltan después de pulsar "Generar Turno" (solo cambia el aspecto, no la validación).
    const vacios = {
        tipo_documento: !paciente.tipo_documento,
        numero_documento: !paciente.numero_documento,
        confirmar_numero_documento: !confirmarNumeroDocumento,
        nombre: !paciente.nombre.trim(),
        apellido: !paciente.apellido.trim(),
        dia_nacimiento: !fechaDia,
        mes_nacimiento: !fechaMes,
        anio_nacimiento: !fechaAnio,
        sexo: !paciente.sexo,
        busqueda_contrato: !contratoSeleccionado,
    };
    const campoClase = (nombre) => {
        const lleno = Boolean(valoresCampo[nombre]);
        const error = Boolean(erroresCampo[nombre]);
        const falta = mostrarFaltantes && Boolean(vacios[nombre]);
        const borde = falta
            ? (campoActivo === nombre ? "border-amber-600 ring-4 ring-amber-600/30" : "border-amber-600 campo-falta")
            : campoActivo === nombre
                ? (error ? "border-red-600 ring-4 ring-red-600/30" : "border-primario ring-4 ring-primario/30")
                : error ? "border-red-600" : "border-primario/50";
        const texto = lleno ? "font-bold text-primario-800" : "text-tinta";
        return `w-full rounded-cabecera border-2 px-3 py-[clamp(0.5rem,1.1vh,0.9rem)] text-kiosco-cuerpo ${texto} ${lleno && !error ? "bg-primario-claro" : "bg-white"} focus:outline-none transition-all ${borde}`;
    };

    const CAMPOS_CON_TECLADO = ["numero_documento", "confirmar_numero_documento", "nombre", "apellido", "busqueda_contrato", "dia_nacimiento", "anio_nacimiento"];
    // Solo la fecha (día y año) se escribe con números; el documento admite letras (pasaporte, etc.).
    const tecladoSoloNumeros = ["dia_nacimiento", "anio_nacimiento"].includes(campoActivo);

    // Búsqueda de EPS: sin tildes ni mayúsculas, cada palabra escrita debe aparecer en el nombre.
    const normalizar = (s) => String(s || "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
    const listaContratos = Array.isArray(contratos) ? contratos : [];
    const palabrasEps = normalizar(busquedaContrato).split(/\s+/).filter(Boolean);
    const coincidenciasEps = listaContratos
        .filter((c) => {
            const n = normalizar(c.nombre);
            return palabrasEps.every((p) => n.includes(p));
        })
        .sort((a, b) => {
            const na = normalizar(a.nombre);
            const nb = normalizar(b.nombre);
            const pa = palabrasEps[0] && na.startsWith(palabrasEps[0]) ? 0 : 1;
            const pb = palabrasEps[0] && nb.startsWith(palabrasEps[0]) ? 0 : 1;
            return pa - pb || na.localeCompare(nb);
        });
    const mostradasEps = coincidenciasEps.slice(0, 5);
    // "Más comunes": los contratos más elegidos en los turnos de urgencias (consulta a la base, sep–dic 2026),
    // de mayor a menor. Se buscan por NIT en la lista actual; si alguno ya no existe, simplemente no se muestra.
    const FRECUENTES = [
        { nit: "STOTALEVENTO", etiqueta: "Salud Total" },
        { nit: "EPS010-2025", etiqueta: "Sura EPS" },
        { nit: "EPS-002", etiqueta: "Sanitas" },
        { nit: "37209", etiqueta: "Póliza Sura", contiene: "POLIZA" },
        { nit: "IPS-FOMAG", etiqueta: "FOMAG (Magisterio)" },
        { nit: "IPS-007", etiqueta: "Colsanitas" },
        { nit: "IPS002PGP", etiqueta: "SOS", contiene: "SERVICIO OCCIDENTAL" },
        { nit: "PARTICULARES", etiqueta: "Particular" },
    ];
    const opcionesFrecuentes = FRECUENTES
        .map((f) => {
            const delNit = listaContratos.filter((c) => String(c.nit).trim() === f.nit);
            const contrato = delNit.find((c) => f.contiene && normalizar(c.nombre).includes(normalizar(f.contiene))) || delNit[0];
            return contrato ? { ...f, contrato } : null;
        })
        .filter(Boolean);

    const elegirContrato = (c) => {
        setContratoSeleccionado(c);
        setBusquedaContrato(c.nombre);
    };

    // Marca en el nombre las letras que el usuario ya escribió.
    const resaltar = (nombre, palabras = palabrasEps) => {
        const n = normalizar(nombre);
        if (n.length !== nombre.length || palabras.length === 0) return nombre;
        const marcas = new Array(nombre.length).fill(false);
        palabras.forEach((p) => {
            let i = n.indexOf(p);
            while (i !== -1) {
                for (let k = i; k < i + p.length; k++) marcas[k] = true;
                i = n.indexOf(p, i + p.length);
            }
        });
        const partes = [];
        let ini = 0;
        for (let k = 1; k <= nombre.length; k++) {
            if (k === nombre.length || marcas[k] !== marcas[ini]) {
                partes.push({ texto: nombre.slice(ini, k), marcado: marcas[ini] });
                ini = k;
            }
        }
        return partes.map((p, i) =>
            p.marcado
                ? <mark key={i} className="rounded bg-primario-claro px-0.5 font-bold text-primario">{p.texto}</mark>
                : <span key={i}>{p.texto}</span>
        );
    };

    // ============================================
    // RENDER
    // ============================================
    return (
        <div className="mx-auto flex h-screen w-[1200px] max-w-full flex-col overflow-hidden font-asap">
            <div ref={contenedorRef} className="flex min-h-0 flex-1 p-2">
                <div
                    ref={tarjetaRef}
                    className="m-auto w-full max-w-5xl rounded-2xl bg-white p-3 shadow-submenu"
                    style={{ transform: `scale(${escala})`, transformOrigin: "top center" }}
                >
                    <h1 className="relative mb-2 flex items-center justify-center gap-3 text-kiosco-titulo font-bold text-primario">
                        Escanee su cédula
                        <svg className="h-9 w-9 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                        <span className="absolute right-0 text-kiosco-nota font-bold text-tinta">
                            <span className="text-red-600">*</span> Campo obligatorio
                        </span>
                    </h1>

                    {mensajeEscaneo && (
                        <p className="mb-2 flex items-center gap-2 text-kiosco-cuerpo font-bold text-tinta">
                            <IconoEstado tipo={mensajeEscaneo.tipo === 'success' ? 'ok' : mensajeEscaneo.tipo === 'warning' ? 'aviso' : 'error'} />
                            {String(mensajeEscaneo.texto).replace(/^[^\p{L}\p{N}]+/u, '')}
                        </p>
                    )}
                    <div className="mb-2 grid grid-cols-2 gap-x-4 gap-y-1.5">
                        <div>
                            <label className="mb-1 block text-kiosco-nota font-bold text-tinta">
                                SELECCIONE SU TIPO DE DOCUMENTO <span className="text-red-600" aria-label="obligatorio">*</span>
                            </label>
                            <div className="relative">
<select
                                name="tipo_documento"
                                className={`${campoClase("tipo_documento")} pr-14`}
                                value={paciente.tipo_documento}
                                onFocus={() => { inputActivo.current = null; setCampoActivo("tipo_documento"); }}
                                onChange={(e) => handleChange("tipo_documento", e.target.value)}
                            >
                                <option value="" className="text-2xl text-gray-900">Tipo de documento</option>
                                <option value="CC" className="text-2xl text-gray-900">Cédula de ciudadanía</option>
                                <option value="TI" className="text-2xl text-gray-900">Tarjeta de identidad</option>
                                <option value="CE" className="text-2xl text-gray-900">Cédula de extranjería</option>
                                <option value="PA" className="text-2xl text-gray-900">Pasaporte</option>
                                <option value="RC" className="text-2xl text-gray-900">Registro civil de nacimiento</option>
                                <option value="AS" className="text-2xl text-gray-900">Adulto sin identificación</option>
                                <option value="CD" className="text-2xl text-gray-900">Carné diplomático</option>
                                <option value="CN" className="text-2xl text-gray-900">Certificado de nacido vivo</option>
                                <option value="DE" className="text-2xl text-gray-900">Documento extranjero</option>
                                <option value="MS" className="text-2xl text-gray-900">Menor sin identificación</option>
                                <option value="NIT" className="text-2xl text-gray-900">NIT</option>
                                <option value="PE" className="text-2xl text-gray-900">Permiso especial de permanencia</option>
                                <option value="PT" className="text-2xl text-gray-900">Permiso por protección temporal</option>
                                <option value="SC" className="text-2xl text-gray-900">Salvoconducto de permanencia</option>
                                <option value="SI" className="text-2xl text-gray-900">Sin identificación</option>
                                <option value="TE" className="text-2xl text-gray-900">Tarjeta de extranjería</option>
                            </select>
{valoresCampo.tipo_documento && !erroresCampo.tipo_documento && <CheckCampo derecha="right-9" />}
</div>
                        </div>
                        <div>
                            <label className="mb-1 block text-kiosco-nota font-bold text-tinta">
                                DIGITE SU NÚMERO DE DOCUMENTO <span className="text-red-600" aria-label="obligatorio">*</span>
                            </label>
                            <div className="relative">
<input
                                type="text"
                                name="numero_documento"
                                value={paciente.numero_documento}
                                maxLength={REGLAS_DOCUMENTO[paciente.tipo_documento]?.maxLength || 20}
                                onChange={(e) => {
                                    const valor = e.target.value;
                                    handleChange("numero_documento", valor);
                                }}
                                onFocus={(e) => { inputActivo.current = e.target; setCampoActivo(e.target.name); }}
                                onBlur={() => buscarPacienteClinica(paciente.numero_documento)}
                                className={`${campoClase("numero_documento")} pr-12`}
                                placeholder="Número de documento"
                            />

{valoresCampo.numero_documento && !erroresCampo.numero_documento && <CheckCampo derecha="right-3" />}
</div>                        </div>
                        <div>
                            <label className="mb-1 flex items-center justify-between text-kiosco-nota font-bold text-tinta">
                                <span>CONFIRME SU NÚMERO DE DOCUMENTO <span className="text-red-600" aria-label="obligatorio">*</span></span>
                                {estadoConfirmacion === "ok" && <span className="text-tinta">Coinciden</span>}
                                {estadoConfirmacion === "mal" && <span className="text-red-600">No coinciden</span>}
                            </label>
                            <div className="relative">
                                <input
                                    type="text"
                                    name="confirmar_numero_documento"
                                    value={confirmarNumeroDocumento}
                                    maxLength={REGLAS_DOCUMENTO[paciente.tipo_documento]?.maxLength || 20}
                                    onChange={(e) => {
                                        const valor = e.target.value;
                                        setConfirmarNumeroDocumento(valor);
                                    }}
                                    onFocus={(e) => { inputActivo.current = e.target; setCampoActivo(e.target.name); }}
                                    className={`${campoClase("confirmar_numero_documento")} pr-12`}
                                    placeholder="Confirme el número de documento"
                                />
                                {estadoConfirmacion === "ok" && <CheckCampo />}
                                {estadoConfirmacion === "mal" && <CheckCampo tipo="error" />}
                            </div>
                        </div>

                        <div>
                            <label className="mb-1 block text-kiosco-nota font-bold text-tinta">
                                INGRESE SU NOMBRE <span className="text-red-600" aria-label="obligatorio">*</span>
                            </label>
                            <div className="relative">
<input
                                type="text"
                                name="nombre"
                                placeholder="Nombre"
                                className={`${campoClase("nombre")} pr-12`}
                                value={paciente.nombre}
                                onFocus={(e) => { inputActivo.current = e.target; setCampoActivo(e.target.name); }}
                                onChange={(e) => handleChange("nombre", e.target.value)}
                            />

{valoresCampo.nombre && !erroresCampo.nombre && <CheckCampo derecha="right-3" />}
</div>                        </div>

                        <div>
                            <label className="mb-1 block text-kiosco-nota font-bold text-tinta">
                                INGRESE SU APELLIDO <span className="text-red-600" aria-label="obligatorio">*</span>
                            </label>
                            <div className="relative">
<input
                                type="text"
                                name="apellido"
                                placeholder="Apellido"
                                className={`${campoClase("apellido")} pr-12`}
                                value={paciente.apellido}
                                onFocus={(e) => { inputActivo.current = e.target; setCampoActivo(e.target.name); }}
                                onChange={(e) => handleChange("apellido", e.target.value)}
                            />

{valoresCampo.apellido && !erroresCampo.apellido && <CheckCampo derecha="right-3" />}
</div>                        </div>
                        <div>
                            <label className="mb-1 flex items-center justify-between text-kiosco-nota font-bold text-tinta">
                                <span>SELECCIONE SU FECHA DE NACIMIENTO <span className="text-red-600" aria-label="obligatorio">*</span></span>
                                {fechaDia && fechaMes && fechaAnio && <CheckCampo enLinea />}
                            </label>
                            <div className="grid grid-cols-3 gap-2">
                                <SelectBuscador
                                    placeholder="Día"
                                    valor={fechaDia}
                                    opciones={opcionesDia}
                                    texto={textoDia}
                                    setTexto={setTextoDia}
                                    abierto={abiertoDia}
                                    setAbierto={setAbiertoDia}
                                    nombreCampo="dia_nacimiento"
                                    onFocusCampo={() => { inputActivo.current = { name: 'dia_nacimiento' }; setCampoActivo('dia_nacimiento'); }}
                                    onSeleccionar={(v) => {
                                        setFechaDia(v);
                                        actualizarFecha(v, fechaMes, fechaAnio);
                                    }}
                                />

                                <select
                                    className={campoClase("mes_nacimiento")}
                                    value={fechaMes}
                                    onFocus={() => { inputActivo.current = null; setCampoActivo("mes_nacimiento"); }}
                                    onChange={(e) => {
                                        setFechaMes(e.target.value);
                                        actualizarFecha(fechaDia, e.target.value, fechaAnio);
                                    }}
                                >
                                    <option value="" className="text-2xl text-gray-900">Mes</option>
                                    {[
                                        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                                        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
                                    ].map((nombreMes, i) => (
                                        <option key={i} value={String(i + 1).padStart(2, '0')} className="text-2xl text-gray-900">{nombreMes}</option>
                                    ))}
                                </select>

                                <SelectBuscador
                                    placeholder="Año"
                                    valor={fechaAnio}
                                    opciones={opcionesAnio}
                                    texto={textoAnio}
                                    setTexto={setTextoAnio}
                                    abierto={abiertoAnio}
                                    setAbierto={setAbiertoAnio}
                                    nombreCampo="anio_nacimiento"
                                    alinear="right"
                                    onFocusCampo={() => { inputActivo.current = { name: 'anio_nacimiento' }; setCampoActivo('anio_nacimiento'); }}
                                    onSeleccionar={(v) => {
                                        setFechaAnio(v);
                                        actualizarFecha(fechaDia, fechaMes, v);
                                    }}
                                />
                            </div>
                        </div>
                        <div>
                            <label className="mb-1 block text-kiosco-nota font-bold text-tinta">
                                SELECCIONE SU SEXO <span className="text-red-600" aria-label="obligatorio">*</span>
                            </label>
                            <div className="relative">
                                <input
                                    type="text"
                                    readOnly
                                    inputMode="none"
                                    name="sexo"
                                    placeholder="Sexo"
                                    className={`${campoClase("sexo")} cursor-pointer pr-12`}
                                    value={SEXOS[paciente.sexo] || ""}
                                    onFocus={() => { inputActivo.current = null; setCampoActivo("sexo"); setAbiertoSexo(true); }}
                                    onClick={() => setAbiertoSexo(true)}
                                    onBlur={() => setAbiertoSexo(false)}
                                />
                                {paciente.sexo && !abiertoSexo && <CheckCampo />}
                                {abiertoSexo && (
                                    <div
                                        className="absolute left-0 top-full z-20 mt-1 w-full overflow-hidden rounded-cabecera border-2 border-primario bg-white shadow-submenu"
                                        onPointerDown={(e) => e.preventDefault()}
                                    >
                                        <p className="bg-primario-claro px-4 py-2 text-kiosco-nota font-bold text-primario">
                                            Seleccione una opción.
                                        </p>
                                        {Object.entries(SEXOS).map(([valor, etiqueta]) => (
                                            <button
                                                key={valor}
                                                type="button"
                                                className="flex min-h-[3.25rem] w-full items-center justify-between border-t border-primario-claro px-4 py-2 text-left text-kiosco-cuerpo text-tinta active:bg-primario active:text-white"
                                                onClick={() => { handleChange("sexo", valor); setAbiertoSexo(false); }}
                                            >
                                                <span>{etiqueta}</span>
                                                {paciente.sexo === valor && <span className="font-bold text-green-700">✓</span>}
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>
                        <div className="col-span-2">
                            <label className="mb-1 block text-kiosco-nota font-bold text-tinta">
                                ¿ CON QUÉ EPS O SEGURO VIENE? <span className="text-red-600" aria-label="obligatorio">*</span>
                            </label>

                            {/* Los resultados flotan sobre el campo: así la pantalla nunca se alarga ni lleva scroll */}
                            <div className="relative">
                                <input
                                    type="text"
                                    name="busqueda_contrato"
                                    placeholder="Escriba el nombre de su EPS, SOAT o Particular"
                                    className={`${campoClase("busqueda_contrato")} pr-14`}
                                    value={busquedaContrato}
                                    onFocus={(e) => { inputActivo.current = e.target; setCampoActivo(e.target.name); }}
                                    onChange={(e) => {
                                        setBusquedaContrato(e.target.value);
                                        setContratoSeleccionado(null);
                                    }}
                                />

                                {contratoSeleccionado && (
                                    <IconoEstado tipo="ok" className="pointer-events-none absolute right-3 top-1/2 h-8 w-8 -translate-y-1/2" />
                                )}

                                {busquedaContrato && !contratoSeleccionado && (
                                    <div
                                        className="absolute bottom-full left-0 right-0 z-20 mb-1 overflow-hidden rounded-cabecera border-2 border-primario bg-white shadow-submenu"
                                        onPointerDown={(e) => e.preventDefault()}
                                    >
                                        <p className="bg-primario-claro px-4 py-2 text-kiosco-nota font-bold text-primario">
                                            {coincidenciasEps.length === 0
                                                ? "No encontramos resultados. Revise lo que escribió."
                                                : coincidenciasEps.length > mostradasEps.length
                                                    ? `Mostrando ${mostradasEps.length} de ${coincidenciasEps.length}. Escriba más letras para acotar.`
                                                    : `${coincidenciasEps.length} ${coincidenciasEps.length === 1 ? "resultado" : "resultados"}. Toque el suyo.`}
                                        </p>
                                        {mostradasEps.map((c) => (
                                            <button
                                                key={c.nit}
                                                type="button"
                                                onClick={() => elegirContrato(c)}
                                                className="flex min-h-[3.25rem] w-full items-center border-t border-primario-claro px-4 py-2 text-left text-kiosco-cuerpo text-tinta active:bg-primario active:text-white"
                                            >
                                                <span>{resaltar(c.nombre)}</span>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>

                            {!busquedaContrato && !contratoSeleccionado && opcionesFrecuentes.length > 0 && (
                                <div className="mt-1 flex flex-wrap items-center gap-2">
                                    <span className="text-kiosco-nota font-bold text-tinta">Más comunes:</span>
                                    {opcionesFrecuentes.map((f) => (
                                        <button
                                            key={f.nit + f.etiqueta}
                                            type="button"
                                            onClick={() => elegirContrato(f.contrato)}
                                            title={f.contrato.nombre}
                                            className="rounded-full border-2 border-primario bg-white px-4 py-1 text-kiosco-nota font-bold text-primario active:bg-primario active:text-white"
                                        >
                                            {f.etiqueta}
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>


                    <p className={`mt-1 flex items-center gap-2 text-kiosco-nota font-bold ${problemas.length ? "text-red-700" : mostrarFaltantes && faltantes.length ? "text-amber-700" : "text-tinta"}`}>
                        {problemas.length === 0 && faltantes.length === 0 && <IconoEstado tipo="ok" className="h-6 w-6" />}
                        {problemas.length
                            ? problemas.join(" ")
                            : faltantes.length
                                ? `Falta${faltantes.length > 1 ? "n" : ""} ${faltantes.length}: ${faltantes.join(", ")}.`
                                : "Todo listo. Presione “Generar Turno”."}
                    </p>

                    <div className="mt-2 flex gap-4">
                        <button
                            className="flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-primario bg-primario px-6 py-2 text-kiosco-menu font-bold text-white shadow-cabecera transition-all active:scale-95 disabled:opacity-50"
                            onClick={handleGuardar}
                            disabled={generando}
                        >
                            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Generar Turno
                        </button>

                        <button
                            className="flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-primario bg-white px-6 py-2 text-kiosco-menu font-bold text-primario shadow-cabecera transition-all active:scale-95 disabled:opacity-50"
                            onClick={limpiarFormulario}
                            disabled={generando}
                        >
                            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Limpiar
                        </button>
                    </div>
                </div>
            </div>

            <TecladoMovil onClickTecla={escribirTecla} onBorrar={borrarTecla} soloNumeros={tecladoSoloNumeros} hayCampo={CAMPOS_CON_TECLADO.includes(campoActivo)} />
        </div>
    );
}