<?php

namespace App\Http\Controllers;

use App\Models\Sesiones;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controlador para la gestión de juegos
 * 
 * Este controlador maneja la visualización de la página de juegos
 * y el sistema de desbloqueo progresivo basado en completitud.
 * 
 * @package App\Http\Controllers
 * @author Math League Team
 * @version 1.0.0
 */
class JuegosController extends Controller
{
    /**
     * Muestra la página principal de juegos con el sistema de desbloqueo
     * 
     * Este método recupera la sesión del usuario autenticado y determina
     * qué juegos han sido completados para mostrar el sistema de desbloqueo
     * progresivo. El primer juego siempre está disponible, y los siguientes
     * se desbloquean al completar el anterior.
     * 
     * @return \Illuminate\View\View Vista de juegos con datos de juegos disponibles y completados
     * 
     * @see \App\Models\Sesiones
     * @see \App\Models\Juegos_Sesion
     */
    public function index()
    {
        $juegosCompletados = [];
        $juegos = [
            ['fondos' => 'mathbus.png', 'ruta' => 'mathbus', 'idJuego' => 1],
            ['fondos' => 'manolo.png', 'ruta' => 'cortacesped', 'idJuego' => 2],
            ['fondos' => 'mathmatch.png', 'ruta' => 'mathmatch', 'idJuego' => 3],

        ];

        if (Auth::check()) {
            $sesion = Sesiones::with('sesionesJuego')
                ->where('id_usuario', Auth::id())
                ->first();
            
            if ($sesion) {
                foreach ($sesion->sesionesJuego as $sj) {
                    if ($sj->completado) {
                        $juegosCompletados[] = $sj->id_juego;
                    }
                }
            }
        }

        return view('juegos', compact('juegos', 'juegosCompletados'));
    }

    /**
     * Muestra la página del juego Cortacésped
     * 
     * Renderiza la vista del segundo juego de la plataforma.
     * Este juego se desbloquea al completar MathBus.
     * Carga las preguntas y opciones desde la base de datos.
     * 
     * @return \Illuminate\View\View Vista del juego cortacesped con preguntas
     */
    public function cortacesped()
    {
        // Traemos el juego Cortacesped con todas sus preguntas y opciones asociadas
        $juego = \App\Models\Juegos::with(['preguntas' => function($query) {
            $query->inRandomOrder();
        }, 'preguntas.opciones'])->where('nombre', 'Cortacesped')->first();

        $preguntas = $juego ? $juego->preguntas : collect();

        // Retornamos la vista con las preguntas y opciones
        return view('cortacesped', compact('preguntas'));
    }

    /**
     * Muestra la página del juego Entrevista
     * 
     * Renderiza la vista del cuarto juego de la plataforma.
     * Este juego se desbloquea al completar MathMatch.
     * 
     * @return \Illuminate\View\View Vista del juego entrevista
     */
    public function entrevista()
    {
        return view('entrevista');
    }
}
