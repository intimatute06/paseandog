<?php


namespace App\Services;


use App\Models\ActividadCompensacion;
use App\Models\Dieta;
use App\Models\Etapa;
use App\Models\User;
use Carbon\Carbon;

class PlanificadorAgenda
{
    //aqui va el metodo principal:el controlador
    public function generarAgenda(User $user): void
    {


        $fecha = Carbon::today();

        //fechas futuras con algo marcado
        $diasMarcados = $user->agenda()
            ->where('fecha', '>=', $fecha->toDateString())
            ->whereHas('agendaperro', function ($q) {
                $q->where('estado', '!=', 'pendiente');
            })
            ->pluck('fecha')
            ->map(function ($f) {
                return $f->toDateString();
            })
            ->unique()
            ->toArray();

        $user->agenda()
            ->where('fecha', '>=', $fecha->toDateString())
            ->whereNotIn('fecha',$diasMarcados)
            ->whereDoesntHave('agendaperro', function ($q) {
                $q->where('estado', '!=', 'pendiente');
            })->delete();

        // //borra solo los eventos futuros que no se han marcado
        // $user->agenda()->where('fecha', '>=', $fecha->toDateString())->whereDoesntHave('agendaperro', function ($q) {
        //     $q->where('estado', '!=', 'pendiente');
        // })->delete();


        //para los 2 perros
        $intervaloMenor = 24; //cualquier perro podria ganarlo


        $perrosQueComen = [];
        $perrosPaseo = [];

        //para la meta de paseos que cumplir
        $metaPaseo = 0;

        foreach ($user->perros as $perro) { //por cada perro de usuario

            //metodo de calcular etapa
            $etapa = $this->calcularEtapa($perro);
            if (!$etapa) {
                continue; //siguiente perro
            }
            $intervalo = $this->calcularIntervalo($perro, $etapa);
            $dieta = $this->buscarDieta($perro, $etapa);
            //si hay dieta se agrega
            if ($dieta) {
                $perrosQueComen[] = [
                    'perro'   => $perro,
                    'comidas' => $dieta->comidas_dia,
                    'porcion' => $this->calcularPorcion($perro, $dieta),
                ];
            }


            $perrosPaseo[] = [
                'perro' => $perro,
                'meta' => $perro->raza->minutos_paseo_dia,
                'intensidad' => $this->calcularIntensidad($perro),

            ];


            if ($intervalo < $intervaloMenor) {
                $intervaloMenor = $intervalo;
            }

            //para los paseos compartidos
            if ($perro->raza->minutos_paseo_dia > $metaPaseo) {
                $metaPaseo = $perro->raza->minutos_paseo_dia;
            }
        }

        //delegar
        $contacto = $user->contactos()->where('predeterminado', true)->first(); //solo puede haber un predeterminado
        //alternativas
        $altNecesidades = $user->alternativas()->where('aplica_a', 'necesidades')->first();
        $altComida      = $user->alternativas()->where('aplica_a', 'comida')->first();

        for ($i = 0; $i < 7; $i++) {
            //obtenemos el dia por cada vuelta fecha(dia)+1+2 y asi
            $dia = $fecha->copy()->addDays($i);

            if(in_array($dia->toDateString(),$diasMarcados)){
                continue;
            }

            //los huecos de ese día:dayOfWeekIso pasa la fecha a un numero
            $libres = $this->bloquesLibres($user, $dia->dayOfWeekIso);


            $candidatasPaseo = $this->ubicarNecesidades($user, $user->perros, $dia->toDateString(), $libres, $intervaloMenor, $contacto, $altNecesidades);

            $this->ubicarComidas($user, $perrosQueComen, $dia->toDateString(), $libres, $contacto, $altComida);

            // convertir en paseo las mejores candidatas hasta cumplir la meta
            $faltaPerro = $this->convertirEnPaseos($candidatasPaseo, $metaPaseo, $perrosPaseo);

            //compensacion
            $this->programarCompensacion($user, $dia->toDateString(), $libres, $faltaPerro, $perrosPaseo);
        }
    }


    //segun la edad, que etapa pertenece cada perro
    private function calcularEtapa($perro)
    {
        //se calcula la edad con la fecha actual menos la fecha de nacimiento
        $edadMeses = (int) $perro->fecha_nacimiento->diffInMonths(now());

        //traemos todas las etapas 
        $etapas = Etapa::all();

        //el primer foreach comparamos la edad una por una
        foreach ($etapas as $etapa) {
            if ($edadMeses >= $etapa->edad_min_meses && $edadMeses <= $etapa->edad_max_meses) {
                return $etapa;
            }
        }
        return null;
    }

    //intervalo de salidas entre etapas y enfermedades
    private function calcularIntervalo($perro, $etapa)
    {
        //intervalo maximo de las estapas
        $intervalo = $etapa->intervalo_max_horas;
        foreach ($perro->enfermedades as $registro) {
            if ($registro->activa && $registro->enfermedad->intervalo_max_horas !== null && $intervalo > $registro->enfermedad->intervalo_max_horas) {
                $intervalo = $registro->enfermedad->intervalo_max_horas;
            }
        }
        return (float) $intervalo;
    }

    //intensidad del paseo menos que el perro tenga enfermedad
    private function calcularIntensidad($perro)
    {
        $niveles = ['baja' => 1, 'media' => 2, 'alta' => 3]; //poder hacer la comparacion

        $intensidad = strtolower($perro->raza->nivel_energia);
        foreach ($perro->enfermedades as $registro) {
            if ($registro->activa && $registro->enfermedad->intensidad_max !== null) {
                $tope = $registro->enfermedad->intensidad_max;
                //entra el tope de la enfermedad
                if (isset($niveles[$tope])) {
                    $numeroTope = $niveles[$tope];
                } else {
                    $numeroTope = 3;
                }
                //entra el tope de la intensidad del perro
                if (isset($niveles[$intensidad])) {
                    $numeroActual = $niveles[$intensidad];
                } else {
                    $numeroActual = 3;
                }
                if ($numeroTope < $numeroActual) {
                    $intensidad = $tope;
                }
            }
        }
        return $intensidad;
    }




    //huecos libres del dia entre levantarse y acostarse menos los bloques ocupados
    private function bloquesLibres($usuario, $diaSemana)
    {
        //bloques ocupados del dueño ese día               
        $bloques = $usuario->horarios()->where('dia_semana', $diaSemana)->orderBy('hora_inicio')->get();

        //al principio vacia
        $libres = [];

        //arranca cuando se levanta 
        $cursor = $usuario->hora_levantarse;

        foreach ($bloques as $bloque) {

            //si el cursor es menor a la hora de inicio hay bloque libre
            if ($cursor < $bloque->hora_inicio) {

                //el hueco va desde el cursor hasta que empieza el bloque
                $libres[] = ['inicio' => $cursor, 'fin' => $bloque->hora_inicio];
            }

            //siempre salta al final del bloque para empezar la comparativa
            $cursor = $bloque->hora_fin;
        }

        //si hay chance de antes de la hora de acostarse
        if ($cursor < $usuario->hora_acostarse) {
            $libres[] = ['inicio' => $cursor, 'fin' => $usuario->hora_acostarse];
        }
        //regresa la lista con huecos del dia
        return $libres;
    }

    //esta libre 
    private function estaLibre($horaSalida, $libres)
    {
        foreach ($libres as $hueco) {
            if ($horaSalida >= $hueco['inicio'] && $horaSalida <= $hueco['fin']) {
                return true;  // cabe en este hueco sí está libre
            }
        }
        //no esta libre 
        return false;
    }

    //servira para saber cuanto tiempo hay
    private function buscarHueco($horaSalida, $libres)
    {
        foreach ($libres as $hueco) {
            if ($horaSalida >= $hueco['inicio'] && $horaSalida <= $hueco['fin']) {
                //devuelvo el hueco
                return $hueco;
            }
        }
        //no regresa nada
        return null;
    }

    //ubicar las salidas de necesidades segun el intervalo
    private function ubicarNecesidades($user, $perros, $fecha, $libres, $intervalo, $contacto, $altNecesidades)
    {

        $hora = Carbon::parse($user->hora_levantarse); //carbon para que la hora sea objeto que se pueda calcular
        $acostarse = Carbon::parse($user->hora_acostarse);

        //armar la lista de horas de salida segun el intervalo
        $horasSalida = [];

        while ($hora < $acostarse) {

            $horasSalida[] = $hora->copy();

            $hora->addMinutes($intervalo * 60);
        }

        //arreglo de la ultima salida debe salir antes de dormir
        $ultima = end($horasSalida);

        //diferencia
        if ($ultima->diffInMinutes($acostarse) > 60) {
            $horasSalida[] = $acostarse->copy()->subMinutes(15);
        }

        //candidatas que podrian ser paseo
        $candidatasPaseo = [];

        //para empezar a colocar las necesidades en los huecos libres
        foreach ($horasSalida as $horaSalidaCarbon) {
            // la hora en texto
            $horaSalida = $horaSalidaCarbon->format('H:i:s');

            //si no cae en un hueco moverla al borde mas cercano
            if (!$this->estaLibre($horaSalida, $libres)) {
                $nueva = $this->moverAlBorde($horaSalidaCarbon, $libres);
                if ($nueva) {
                    $horaSalidaCarbon = $nueva;
                    //formato texto
                    $horaSalida = $horaSalidaCarbon->format('H:i:s');
                }
            }

            //quedo libre moviendola?
            $libre = $this->estaLibre($horaSalida, $libres);

            //si no queda libre y hay un contacto predeterminado se delega
            $contactoId = null;
            $alternativaId = null;

            if (! $libre && $contacto) {
                $contactoId = $contacto->id;
                $alerta = 'Delegado a ' . $contacto->nombre;
            } elseif (! $libre && $altNecesidades) {
                $alternativaId = $altNecesidades->id;
                $alerta = 'Usar ' . $altNecesidades->nombre;
            } elseif (!$libre) {
                $alerta = 'Sin hueco libre: delegar o usar alternativa';
            } else {
                $alerta = null;
            }

            //guardar el evento 
            $evento = $user->agenda()->create([
                'fecha' => $fecha,
                'hora_inicio' => $horaSalida,
                'duracion_min' => 15,
                'tipo' => 'necesidades',
                'contacto_id' => $contactoId,
                'alternativa_id' => $alternativaId,
                'alerta' => $alerta,
            ]);

            //guardar a los perros participa en ese evento
            foreach ($perros as $perro) {

                $evento->agendaperro()->create([
                    'perro_id' => $perro->id,
                ]);
            }

            //si cae en un hueco, la anoto con los minutos que quedan hasta que termina
            $hueco = $this->buscarHueco($horaSalida, $libres);
            if ($hueco) {
                $candidatasPaseo[] = [
                    'evento' => $evento,
                    //entre salida hasta que termine
                    'disponible' => $horaSalidaCarbon->diffInMinutes(Carbon::parse($hueco['fin'])),
                ];
            }
        }
        return $candidatasPaseo;
    }

    //ver si tiene enfermedades con la dieta
    private function buscarDieta($perro, $etapa)
    {
        foreach ($perro->enfermedades as $registro) {
            //donde tiene enfermedad
            if ($registro->activa) {
                $dieta = Dieta::where('etapa_id', $etapa->id) //por cada enfermedad y registro
                    ->where('enfermedad_id', $registro->enfermedad_id)
                    //traer fila 
                    ->first();
                if ($dieta) {
                    return $dieta;
                }
            }
        }
        //dieta donde no tenga enfermedad
        return Dieta::where('etapa_id', $etapa->id)
            ->whereNull('enfermedad_id')
            ->first();
    }

    private function calcularPorcion($perro, $dieta)
    {
        $porcion_diaria = (float)$perro->peso_kg * (float)$dieta->porcion_por_kg;

        $porcion_por_comida = $porcion_diaria / $dieta->comidas_dia;

        //numero mas cercano
        return round($porcion_por_comida, 2);
    }

    //ubicar las comidas segun la dieta
    private function ubicarComidas($user, $perrosQueComen, $fecha, $libres, $contacto, $altComida)
    {
        //cuantas veces come el perro que mas come
        $maxComidas = 0;
        foreach ($perrosQueComen as $c) {

            if ($c['comidas'] > $maxComidas) {
                $maxComidas = $c['comidas'];
            }
        }


        //comida fija mañana noche
        $manana = Carbon::parse($user->hora_levantarse)->addMinutes(30);
        $noche = Carbon::parse($user->hora_acostarse)->subMinutes(45);

        //si hay un maximo se restan 2 fijas
        $extras = max(0, $maxComidas - 2);

        //minutos entre mañana y noche
        $minutosEntre = $manana->diffInMinutes($noche);

        //minutos que separan
        $paso = $minutosEntre / ($extras + 1);

        $listaComidas = [];

        //agrega la de lamñana
        $listaComidas[] = ['hora' => $manana, 'minimo' => 1];

        //comidas extras en el dia
        for ($j = 1; $j <= $extras; $j++) {
            $listaComidas[] = [
                //con las variables de arriba
                'hora'   => $manana->copy()->addMinutes($paso * $j),
                //extras
                'minimo' => 2 + $j,
            ];
        }

        //noeche va el perro que come al menos 2 veses
        $listaComidas[] = ['hora' => $noche, 'minimo' => 2];

        //guardar cada comida con los perros que aplican
        foreach ($listaComidas as $comida) {

            $horaComida = $comida['hora']->format('H:i:s');

            $libre = $this->estaLibre($horaComida, $libres);
            //lo mismo de arriba
            $contactoId = null;
            $alternativaId = null;

            if (! $libre && $contacto) {
                $contactoId = $contacto->id;
                $alerta = 'Delegado a ' . $contacto->nombre;
            } elseif (! $libre && $altComida) {
                $alternativaId = $altComida->id;
                $alerta = 'Usar ' . $altComida->nombre;
            } elseif (! $libre) {
                $alerta = 'Sin hueco libre: delegar o usar dispensador';
            } else {
                $alerta = null;
            }

            //hay perros que coman el minimo
            $hayPerros = false;
            foreach ($perrosQueComen as $c) {
                if ($c['comidas'] >= $comida['minimo']) {
                    $hayPerros = true;
                }
            }

            if ($hayPerros) {
                //evento de comida
                $evento = $user->agenda()->create([
                    'fecha'        => $fecha,
                    'hora_inicio'  => $horaComida,
                    'duracion_min' => 15,
                    'tipo'         => 'comida',
                    'contacto_id'  => $contactoId,
                    'alternativa_id' => $alternativaId,
                    'alerta'       => $alerta,
                ]);

                //crear la porcion que le toca
                foreach ($perrosQueComen as $c) {
                    //este perro come al menos las veces que pide esta comida
                    if ($c['comidas'] >= $comida['minimo']) {
                        $evento->agendaperro()->create([
                            'perro_id'  => $c['perro']->id,
                            'porcion_g' => $c['porcion'],
                        ]);
                    }
                }
            }
        }
    }



    //convertir salidas en paseos
    private function convertirEnPaseos($candidatasPaseo, $metaPaseo, $perrosPaseo)
    {
        //ordenar de mayor a menr
        usort($candidatasPaseo, fn($a, $b) => $b['disponible'] <=> $a['disponible']);

        //lo que falta por pasear arranca en la meta
        $falta = $metaPaseo;

        //lo que falta a cada perro segun su raza
        $faltaPerro = [];

        foreach ($perrosPaseo as $p) {
            //anotamos lo que le falta a cada perro
            $faltaPerro[$p['perro']->id] = $p['meta'];
        }


        //repartir
        foreach ($candidatasPaseo as $c) {
            if ($falta <= 0) {
                break;
            }
            //si no hay tiempo para un paseo de verdad, esta candidata no sirve
            if ($c['disponible'] < 20) {
                continue;
            }

            //lo que falta o lo que cabe, lo menor
            $minutos = min($falta, $c['disponible']); //ubicar necesidades

            //transformar la salida en paseo
            $c['evento']->update([
                'tipo' => 'paseo',
                'duracion_min' => $minutos,

            ]);

            foreach ($perrosPaseo as $p) {
                $id = $p['perro']->id;
                $minutosPerro = min($faltaPerro[$id], $minutos);
                //lo que falta a este perro, lo que dura este paseo para no caminar de mas

                $c['evento']->agendaperro()->where('perro_id', $id)->update([
                    'minutos_requeridos' => $minutosPerro,
                    'intensidad' => $p['intensidad'],
                ]);
                //le falta minutos al perro
                $faltaPerro[$id] = $faltaPerro[$id] - $minutosPerro;
            }

            //restar lo que ya asigne en cada vuelta
            $falta = $falta - $minutos;
        }

        return $faltaPerro;
    }

    //si algun perro le faltan minutos de paseo se programa una actividad de compensacion
    private function programarCompensacion($user, $fecha, $libres, $faltaPerro, $perrosPaseo)
    {
        //el que mas necesita 
        $maxFalta = 0;

        foreach ($faltaPerro as $falta) {
            if ($falta > $maxFalta) {
                $maxFalta = $falta;
            }
        }

        //nadie falta, no hay que compensar
        if ($maxFalta <= 0) {
            return;
        }

        //la actividad: la de mayor factor, rinde mas minutos
        $actividad = ActividadCompensacion::orderByDesc('factor_equivalencia')->first();
        if (!$actividad) {
            return;
        }

        //cuantos minutos de actividad ceil redondea
        $minutos = (int) ceil($maxFalta / (float) $actividad->factor_equivalencia);

        //cuando, al inicio del ultimo hueco libre del dia 
        $ultimoHueco = end($libres);
        if ($ultimoHueco) {
            $hora = $ultimoHueco['inicio'];
        } else {
            $hora = Carbon::parse($user->hora_acostarse)->subMinutes(60)->format('H:i:s');
        }

        //alerta
        $texalerta = 'Faltan ' . $maxFalta . ' min de paseo: Compensar con ' . $minutos . ' min';

        //guardar el evento
        $evento = $user->agenda()->create([
            'fecha' => $fecha,
            'hora_inicio' => $hora,
            'duracion_min' => $minutos,
            'tipo'  => 'compensacion',
            'actividad_id' => $actividad->id,
            'alerta' => $texalerta,
        ]);

        //cada perro con sus minutos
        foreach ($perrosPaseo as $p) {
            $id = $p['perro']->id;
            if ($faltaPerro[$id] > 0) {
                $evento->agendaperro()->create([
                    'perro_id' => $id,
                    'minutos_requeridos' => (int) ceil($faltaPerro[$id] / (float) $actividad->factor_equivalencia),

                ]);
            }
        }
    }


    //buscar el borde del hueco mas cercano
    private function moverAlBorde($horaCarbon, $libres)
    {
        $mejor = null; //mejor hora encontrada
        $menorDistancia = 61; //menor

        foreach ($libres as $hueco) {
            //adelantar al final del hueco a menos 15 minutos de la salida
            $antes = Carbon::parse($hueco['fin'])->subMinutes(15);
            $despues = Carbon::parse($hueco['inicio']);

            //si el borde esta antes de la salida
            if ($antes < $horaCarbon) {
                $distancia = $antes->diffInMinutes($horaCarbon);
                if ($distancia <= $menorDistancia) {
                    $menorDistancia = $distancia;
                    $mejor = $antes;
                }
            }

            //soolo si ese borde esta despues de la salida
            if ($despues > $horaCarbon) {
                $distancia = $horaCarbon->diffInMinutes($despues);
                if ($distancia < $menorDistancia) {
                    $menorDistancia = $distancia;
                    $mejor = $despues;
                }
            }
        }
        return $mejor;
    }
}
