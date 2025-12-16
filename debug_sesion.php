<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Juegos_Sesion;
use App\Models\Sesiones;

echo "=== DEBUG: VERIFICAR ESTADO DE JUEGOS ===\n\n";

// Obtener todas las sesiones de usuarios
$sesiones = Sesiones::with('sesionesJuego')->get();

foreach ($sesiones as $sesion) {
    echo "Usuario ID: {$sesion->id_usuario}\n";
    echo "Sesiones de juego:\n";
    
    $juegosCompletados = [];
    
    foreach ($sesion->sesionesJuego as $sj) {
        $completadoValor = $sj->completado ? 'SÍ' : 'NO';
        echo sprintf(
            "  - Juego %d: Puntos=%d, Completado=%s (raw=%s, tipo=%s)\n",
            $sj->id_juego,
            $sj->puntuacion,
            $completadoValor,
            var_export($sj->completado, true),
            gettype($sj->completado)
        );
        
        if ($sj->completado == 1 || $sj->completado === true) {
            $juegosCompletados[] = $sj->id_juego;
        }
    }
    
    $juegosCompletados = array_unique($juegosCompletados);
    echo "Juegos completados: [" . implode(', ', $juegosCompletados) . "]\n";
    
    // Simular lógica de desbloqueo
    echo "Estado de desbloqueo:\n";
    $juegos = [1 => 'MathBus', 2 => 'Cortacésped', 3 => 'MathMatch'];
    
    foreach ($juegos as $idJuego => $nombre) {
        $desbloqueado = ($idJuego == 1 || in_array($idJuego - 1, $juegosCompletados));
        echo sprintf(
            "  - %s (ID %d): %s\n",
            $nombre,
            $idJuego,
            $desbloqueado ? '✓ DESBLOQUEADO' : '✗ BLOQUEADO'
        );
    }
    
    echo "\n" . str_repeat('-', 60) . "\n\n";
}
