import AppLayout from '@/layouts/app-layout';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

interface Alternativa {
    id: number;
    nombre: string;
    aplica_a: string;
    instrucciones: string;
}

interface Props {
    alternativas: Alternativa[];
    marcadas: number[];
}

const etiquetaAplica = (aplicaA: string) => {
    if (aplicaA === 'comida') {
        return 'Comidas';
    }
    return 'Necesidades';
};

export default function Alternativas({ alternativas, marcadas }: Props) {
    const { data, setData, put, processing } = useForm({
        alternativas: marcadas,
    });

    const guardarAlternativas: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('dueno.alternativas.guardar'));
    };

    return (
        <AppLayout>
            <Head title="Mis Alternativas" />
            <div className="mx-auto w-full max-w-5xl p-4">
                <div className="rounded-xl border bg-card p-6 shadow-sm">
                    <h1 className="mb-1 text-2xl font-bold">Alternativas en casa</h1>
                    <p className="mb-4 text-sm opacity-70">
                        Marca lo que tienes en casa. El sistema las usa cuando ni tú ni un contacto pueden cubrir un evento.
                    </p>

                    <form onSubmit={guardarAlternativas} className="flex flex-col gap-3">
                        {alternativas.map((alt) => (
                            <label key={alt.id} className="flex cursor-pointer gap-4 rounded-lg border bg-background p-4">
                                <input
                                    type="checkbox"
                                    className="mt-1"
                                    checked={data.alternativas.includes(alt.id)}
                                    onChange={(e) =>
                                        setData('alternativas', e.target.checked
                                            ? [...data.alternativas, alt.id]
                                            : data.alternativas.filter((id) => id !== alt.id)
                                        )
                                    }
                                />
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-semibold">{alt.nombre}</span>
                                        <span className="rounded-full bg-primary/20 px-3 py-0.5 text-xs">
                                            Aplica a: {etiquetaAplica(alt.aplica_a)}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-sm opacity-70">{alt.instrucciones}</p>
                                </div>
                            </label>
                        ))}

                        <button
                            disabled={processing}
                            className="w-fit rounded-md bg-primary px-4 py-2 text-primary-foreground"
                        >
                            Guardar selección
                        </button>
                    </form>

                    <div className="mt-6 rounded-lg border bg-background p-4">
                        <p className="mb-1 font-semibold">Cumplimiento automático</p>
                        <p className="text-sm opacity-70">
                            Los eventos cubiertos con una alternativa en casa se marcan como cumplidos automáticamente. Si el patio cubre una salida y ese día faltan minutos de paseo, se programa una salida cuando regreses. El catálogo de alternativas lo gestiona el administrador.
                        </p>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}