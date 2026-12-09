import { useCallback, useState } from 'react';
import { api, mensajeDeError } from './api';
import { useSondeo } from './hooks';
import { Boton, Selector, Tabla, celda, filaClase, formatoHora, useAvisos } from './ui';

const URL = '/panel/api/medico';

/**
 * Panel del médico: solo "Llamar". Al llamar a un paciente, el anterior del mismo consultorio
 * pasa solo a facturar (lo hace el servidor), por eso no hay botones de facturar ni cancelar.
 */
export default function MedicoPage() {
    const avisar = useAvisos();
    const [turnos, setTurnos] = useState([]);
    const [consultorios, setConsultorios] = useState([]);
    const [consultorio, setConsultorio] = useState('');
    const [cargando, setCargando] = useState(true);
    const [llamando, setLlamando] = useState(null);

    const cargar = useCallback(async () => {
        const r = await api(`${URL}/turnos${consultorio ? `?fk_consultorio=${consultorio}` : ''}`);
        if (r.ok) {
            setTurnos(r.datos.data);
            setConsultorios(r.datos.consultorios);
        }
        setCargando(false);
    }, [consultorio]);

    // Misma frecuencia que el panel de Filament (cada 5 s).
    useSondeo(cargar, 5000, [consultorio]);

    const llamar = async (turno) => {
        setLlamando(turno.id);
        const r = await api(`${URL}/turnos/${turno.id}/llamar`, { method: 'POST' });
        setLlamando(null);

        if (r.ok) avisar(`Se llamó a ${turno.paciente}`);
        else avisar(mensajeDeError(r), 'error');
        cargar();
    };

    return (
        <section>
            <div className="mb-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-xl font-bold text-primario">Médico</h1>
                    <p className="text-submenu text-gray-500">Pacientes asignados a consultorio · se actualiza solo cada 5 segundos</p>
                </div>

                <div className="w-64">
                    <Selector valor={consultorio} onCambio={setConsultorio} vacio="Todos los consultorios" opciones={consultorios.map((c) => ({ valor: String(c.id), texto: c.nombre }))} />
                </div>
            </div>

            <Tabla
                columnas={['Paciente', 'Consultorio', 'Hora', 'Acciones']}
                cargando={cargando}
                vacio="No hay pacientes asignados."
                filas={turnos.map((t) => (
                    <tr key={t.id} className={filaClase}>
                        <td className={`${celda} font-semibold`}>{t.paciente}</td>
                        <td className={celda}>{t.consultorio ?? '-'}</td>
                        <td className={`${celda} whitespace-nowrap`}>{formatoHora(t.hora)}</td>
                        <td className={celda}>
                            <Boton pequeno disabled={llamando === t.id} onClick={() => llamar(t)}>
                                {llamando === t.id ? 'Llamando…' : 'Llamar'}
                            </Boton>
                        </td>
                    </tr>
                ))}
            />
        </section>
    );
}
