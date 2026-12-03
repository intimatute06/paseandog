import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

interface Bloque {
    id: number;
    dia_semana: number;
    hora_inicio: string;
    hora_fin: string;
    tipo: string;
}

interface Props {
    usuario: { hora_levantarse: string | null; hora_acostarse: string | null };
    bloques: Bloque[];
}

const DIAS = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
const NUMEROS_DIA = [1, 2, 3, 4, 5, 6, 7];
const botonPrimario = 'rounded-md bg-primary px-4 py-2 text-primary-foreground';

const etiquetaTipo = (tipo: string) => {
    if (tipo === 'trabajo') {
        return 'Trabajo';
    }
    if (tipo === 'estudio') {
        return 'Estudio';
    }
    return 'Otro';
};

export default function Horario({ usuario, bloques }: Props) {
    const [mostrarForm, setMostrarForm] = useState(false);

    const horas = useForm({
        hora_levantarse: usuario.hora_levantarse?.slice(0, 5) ?? '',
        hora_acostarse: usuario.hora_acostarse?.slice(0, 5) ?? '',
    });
    const bloque = useForm({
        dia_semana: '',
        hora_inicio: '',
        hora_fin: '',
        tipo: '',
    });

    const guardarHoras: FormEventHandler = (e) => {
        e.preventDefault();
        horas.put(route('dueno.horario.horas'));
    };

    const agregarBloques: FormEventHandler = (e) => {
        e.preventDefault();
        bloque.post(route('dueno.horario.store'), {
            onSuccess: () => {
                bloque.reset();
                setMostrarForm(false);
            },
        });
    };

    return (
        <AppLayout>
            <Head title="Mi horario" />
            <div className="mx-auto w-full max-w-5xl p-4">
                <div className="rounded-xl border bg-card p-6 shadow-sm">
                    <h1 className="mb-1 text-2xl font-bold">Horario semanal</h1>
                    <p className="mb-6 text-sm opacity-70">
                        La agenda se genera a partir de tu horario. Si lo cambias, se vuelve a generar desde ese momento en adelante.
                    </p>

                    <form onSubmit={guardarHoras} className="mb-6 flex flex-wrap items-end gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="hora_levantarse">Hora a la que te levantas</Label>
                            <Input
                                id="hora_levantarse"
                                type="time"
                                value={horas.data.hora_levantarse}
                                onChange={(e) => horas.setData('hora_levantarse', e.target.value)}
                            />
                            <InputError message={horas.errors.hora_levantarse} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="hora_acostarse">Hora a la que te acuestas</Label>
                            <Input
                                id="hora_acostarse"
                                type="time"
                                value={horas.data.hora_acostarse}
                                onChange={(e) => horas.setData('hora_acostarse', e.target.value)}
                            />
                            <InputError message={horas.errors.hora_acostarse} />
                        </div>

                        <button disabled={horas.processing} className={botonPrimario}>
                            Guardar
                        </button>
                    </form>

                    <div className="mb-2 flex items-center justify-between">
                        <div>
                            <h2 className="text-xl font-bold">Bloques ocupados</h2>
                            <p className="text-sm opacity-70">Trabajo, universidad u otras actividades en las que no estás en casa.</p>
                        </div>
                        <button type="button" onClick={() => setMostrarForm(!mostrarForm)} className={botonPrimario}>
                            + Agregar bloque
                        </button>
                    </div>

                    {mostrarForm && (
                        <form onSubmit={agregarBloques} className="my-4 flex flex-col gap-4 rounded-lg border bg-background p-4">
                            <div className="grid gap-2">
                                <Label htmlFor="dia_semana">Día</Label>
                                <select
                                    id="dia_semana"
                                    className="rounded-md border p-2"
                                    value={bloque.data.dia_semana}
                                    onChange={(e) => bloque.setData('dia_semana', e.target.value)}
                                >
                                    <option value="">Elige un día</option>
                                    {NUMEROS_DIA.map((dia) => (
                                        <option key={dia} value={dia}>
                                            {DIAS[dia]}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={bloque.errors.dia_semana} />
                            </div>

                            <div className="flex gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="hora_inicio">Desde</Label>
                                    <Input
                                        id="hora_inicio"
                                        type="time"
                                        value={bloque.data.hora_inicio}
                                        onChange={(e) => bloque.setData('hora_inicio', e.target.value)}
                                    />
                                    <InputError message={bloque.errors.hora_inicio} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="hora_fin">Hasta</Label>
                                    <Input
                                        id="hora_fin"
                                        type="time"
                                        value={bloque.data.hora_fin}
                                        onChange={(e) => bloque.setData('hora_fin', e.target.value)}
                                    />
                                    <InputError message={bloque.errors.hora_fin} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="tipo">Tipo</Label>
                                <select
                                    id="tipo"
                                    className="rounded-md border p-2"
                                    value={bloque.data.tipo}
                                    onChange={(e) => bloque.setData('tipo', e.target.value)}
                                >
                                    <option value="">Elige un tipo</option>
                                    <option value="trabajo">Trabajo</option>
                                    <option value="estudio">Estudio</option>
                                    <option value="otro">Otro</option>
                                </select>
                                <InputError message={bloque.errors.tipo} />
                            </div>

                            <button disabled={bloque.processing} className={`${botonPrimario} w-fit`}>
                                Agregar bloque
                            </button>
                        </form>
                    )}

                    <div className="mt-4 flex flex-col gap-6">
                        {NUMEROS_DIA.map((dia) => {
                            const delDia = bloques.filter((b) => b.dia_semana === dia);
                            if (delDia.length === 0) {
                                return null;
                            }

                            return (
                                <div key={dia}>
                                    <h3 className="mb-1 font-bold uppercase">{DIAS[dia]}</h3>
                                    {delDia.map((b) => (
                                        <div key={b.id} className="flex items-center gap-4 border-b py-2">
                                            <span>
                                                {b.hora_inicio.slice(0, 5)} – {b.hora_fin.slice(0, 5)}
                                            </span>
                                            <span>{etiquetaTipo(b.tipo)}</span>
                                            <Link
                                                href={route('dueno.horario.destroy', b.id)}
                                                method="delete"
                                                as="button"
                                                onBefore={() => confirm('¿Quitar este bloque?')}
                                            >
                                                Quitar
                                            </Link>
                                        </div>
                                    ))}
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}