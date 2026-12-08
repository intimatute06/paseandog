<?php

namespace App\Http\Controllers\Dueno;

use App\Models\AgendaPerro;
use App\Http\Controllers\Controller;
use App\Models\ActividadCompensacion;
use App\Models\Agenda;
use App\Services\PlanificadorAgenda;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AgendaController extends Controller
{
    //el controlador no piensa: solo llama al core para que arme la agenda
    public function generar(Request $request, PlanificadorAgenda $planificador)
    {
        //si no hay hora de acostarse y hora de levantarse
        $usuario = $request->user();
        if(!$usuario->hora_acostarse || !$usuario->hora_levantarse){
            return back()->withErrors([
                'horas' => 'Configura tu hora de levantarse y de acostarse',
            ]);
        }
        //crea los eventos y los guarda en planificador
        $planificador->generarAgenda($request->user());
        return to_route('dueno.agenda.index');
    }

    

    public function index(Request $request)
    {
        
        $eventos =  $request->user() 
            ->agenda() //sus eventos
            ->where('fecha', '>=', today()->toDateString())
            ->with('agendaperro.perro', 'contacto', 'alternativa') //con sus perros, el contacto y la alternativa
            ->orderBy('fecha') //ordenados por dia y dentro del dia 
            ->orderBy('hora_inicio') //por hora
            ->get(); //trae la lista
        return Inertia::render('dueno/agenda', ['eventos' => $eventos]);
    }

    public function marcar(Request $request, AgendaPerro $registro)
    {
        if ($registro->agenda->user_id !== $request->user()->id) {
            abort(403);
        }
        $datos = $request->validate([
            'estado' => ['required', 'in:cumplido,incompleto,omitido'],
            'minutos_realizados' => ['nullable', 'integer', 'min:0'],
        ]);
        $registro->update($datos);
        return back();
    }

    public function evento(Request $request, Agenda $evento)
    {
        if ($evento->user_id !== $request->user()->id) {
            abort(403);
        }
        //traer a sus perros con el perro el contascto y la alternativa
        $evento->load('agendaperro.perro', 'contacto', 'alternativa');

        //la actividad que mas rinde para la compensacion
        $actividad = ActividadCompensacion::orderByDesc('factor_equivalencia')->first();

        return Inertia::render('dueno/evento', [
            'evento' => $evento,
            'actividad' => $actividad,
        ]);
    }

    //guarrdas como le fue a cada perro
    public function guardarEvento(Request $request, Agenda $evento)
    {
        if ($evento->user_id !== $request->user()->id) {
            abort(403);
        }

        //validar la lista de perros que llega
        $datos = $request->validate([
            'perros' => ['required', 'array'],
            'perros.*.id' => ['required', 'integer'],
            'perros.*.estado'             => ['required', 'in:pendiente,cumplido,incompleto,omitido'],
            'perros.*.minutos_realizados' => ['nullable', 'integer', 'min:0'],
        ]);

        $deficitPorPerro = [];

        foreach ($datos['perros'] as $fila) {
            //regresar el id de la agenda perro
            $registro = $evento->agendaperro()->find($fila['id']);
            if (! $registro) {
                continue;
            }


            //minutos realizados en paseo
            if ($evento->tipo !== 'paseo'){
                $minutos = null;
            }elseif($fila['estado'] === 'cumplido'){
                $minutos = $registro->minutos_requeridos;
            }elseif($fila['estado'] === 'omitido'){
                $minutos = 0;
            }else{
                $minutos = $fila['minutos_realizados']; //incompleto, lo que puso
            }

            $registro->update([
                'estado' => $fila['estado'],
                'minutos_realizados' => $minutos,
            ]);

            //paseo incompleto se calcula el deficit
            if ($evento->tipo === 'paseo' && $fila['estado'] === 'incompleto') {
                $deficit = $registro->minutos_requeridos - (int) $fila['minutos_realizados'];
                if ($deficit > 0) {
                    $deficitPorPerro[$registro->perro_id] = $deficit;//minutos que faltaron
                }
            }
        }
        
        $actividad = ActividadCompensacion::orderByDesc('factor_equivalencia')->first();

        //borra la compensacion que ya se habia creado para este paseo
        Agenda::where('compensa_agenda_id', $evento->id)->delete();

        if($deficitPorPerro && $actividad){
            $factor = (float) $actividad->factor_equivalencia;

            $compensacion = $request->user()->agenda()->create([
                'fecha' => $evento->fecha,
                'hora_inicio' => Carbon::parse($request->user()->hora_acostarse)->subMinutes(60)->format('H:i:s'),
                'duracion_min' => (int) ceil(max($deficitPorPerro)/ $factor),
                'tipo' => 'compensacion',
                'actividad_id' => $actividad->id,
                'compensa_agenda_id' => $evento->id,
            ]);
            //cuantos minutos le tocan a cada perro 
            foreach($deficitPorPerro as $perroId => $deficit){
                $compensacion->agendaperro()->create([
                    'perro_id' => $perroId,
                    'minutos_requeridos' => (int) ceil($deficit/$factor),
                ]);
            }
        }
        return to_route('dueno.agenda.index');
    }

}
