import AppLayout from '../../../layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';

interface Perro { nombre: string }
interface AgendaPerro {
    id: number;
    estado: string;
    minutos_requeridos: number | null;
    minutos_realizados: number | null;
    intensidad: string | null;
    porcion_g: string | null;
    perro: Perro;
}
interface Evento {
    id: number;
    fecha: string;
    hora_inicio: string;
    duracion_min: number;
    tipo: string;
    contacto: { nombre: string } | null;
    alternativa: { nombre: string } | null;
    agendaperro: AgendaPerro[];
}
interface Actividad { nombre: string; factor_equivalencia: string }

export default function EventoPage({ evento, actividad }: { evento: Evento; actividad: Actividad | null }) {
    // el formulario: una fila por perro con su estado y minutos reales
    const { data, setData, put, processing } = useForm({
        perros: evento.agendaperro.map((ap) => ({
            id: ap.id,
            estado: ap.estado,
            minutos_realizados: ap.minutos_realizados ?? ap.minutos_requeridos ?? 0,
        })),
    });

    // cambiar un dato de UN perro dentro de la lista
    function cambiar(i: number, campo: 'estado' | 'minutos_realizados', valor: string | number) {
        const copia = [...data.perros];
        copia[i] = { ...copia[i], [campo]: valor };
        setData('perros', copia);
    }

    // quién cubre el evento
    const cubiertoPor = evento.contacto?.nombre ?? evento.alternativa?.nombre ?? 'Tú';
    const esPaseo = evento.tipo === 'paseo';

    return (
        <AppLayout>
            <Head title="Marcar evento" />
            <div className="mx-auto max-w-3xl p-4">
                <h1 className="text-2xl font-bold capitalize">
                    {evento.tipo} · {evento.fecha.slice(0, 10)}, {evento.hora_inicio.slice(0, 5)}
                </h1>
                <p className="mb-4 opacity-70">Registra cómo se cumplió el evento para cada perro.</p>

                {/* datos del evento */}
                <div className="mb-4 grid grid-cols-4 gap-3 text-sm">
                    <div><b>Tipo</b><br /><span className="capitalize">{evento.tipo}</span></div>
                    <div><b>Hora</b><br />{evento.hora_inicio.slice(0, 5)}</div>
                    <div><b>Duración</b><br />{evento.duracion_min} min</div>
                    <div><b>Cubierto por</b><br />{cubiertoPor}</div>
                </div>

                {/* una tarjeta por perro */}
                {evento.agendaperro.map((ap, i) => {
                    const fila = data.perros[i];
                    const deficit = esPaseo && ap.minutos_requeridos
                        ? ap.minutos_requeridos - Number(fila.minutos_realizados)
                        : 0;

                    return (
                        <div key={ap.id} className="mb-3 rounded border p-3">
                            <h2 className="font-bold">{ap.perro.nombre}</h2>
                            <p className="text-sm opacity-70">
                                {ap.intensidad ? `intensidad ${ap.intensidad} · ` : ''}
                                {ap.minutos_requeridos ? `requiere ${ap.minutos_requeridos} min` : ''}
                                {ap.porcion_g ? `porción ${ap.porcion_g} g` : ''}
                            </p>

                            <div className="mt-2 flex items-end gap-4">
                                {/* 3 botones de estado */}
                                <div className="flex">
                                    {['cumplido', 'incompleto', 'omitido'].map((est) => (
                                        <button
                                            key={est}
                                            type="button"
                                            onClick={() => cambiar(i, 'estado', est)}
                                            className={`border px-3 py-1 capitalize ${fila.estado === est ? 'bg-black text-white' : ''}`}
                                        >
                                            {est}
                                        </button>
                                    ))}
                                </div>

                                {/* minutos realizados: solo en paseos */}
                                {esPaseo && (
                                    <label className="text-sm">
                                        Minutos realizados
                                        <input
                                            type="number"
                                            min={0}
                                            value={fila.minutos_realizados}
                                            onChange={(e) => cambiar(i, 'minutos_realizados', e.target.value)}
                                            className="ml-2 w-20 rounded border px-2"
                                        />
                                    </label>
                                )}
                            </div>

                            {/* compensación propuesta si el paseo quedó incompleto */}
                            {fila.estado === 'incompleto' && deficit > 0 && actividad && (
                                <div className="mt-2 rounded border border-green-600 p-2 text-sm">
                                    Compensación propuesta: déficit {ap.minutos_requeridos} − {fila.minutos_realizados} = {deficit} min ·{' '}
                                    {actividad.nombre} · {Math.ceil(deficit / Number(actividad.factor_equivalencia))} min
                                </div>
                            )}
                        </div>
                    );
                })}

                {/* botones */}
                <div className="mt-4 flex gap-3">
                    <button
                        disabled={processing}
                        onClick={() => put(route('dueno.agenda.guardar', evento.id))}
                        className="rounded bg-orange-500 px-4 py-2 text-white"
                    >
                        Guardar
                    </button>
                    <Link href={route('dueno.agenda.index')} className="rounded border px-4 py-2">
                        Cancelar
                    </Link>
                </div>
            </div>
        </AppLayout>
    );
}