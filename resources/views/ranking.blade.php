{{--
/**
 * Vista: Ranking Global
 * 
 * Muestra el ranking de los mejores jugadores de Math League.
 * 
 * Funcionalidades:
 * - Ranking global de todos los juegos
 * - Filtros por juego específico (MathBus, Cortacésped, MathMatch)
 * - Top 10 jugadores con puntuaciones
 * - Destacado visual para el usuario actual
 * - Sistema de medallas para top 3
 * 
 * Visualización:
 * - Medallas oro, plata y bronce para top 3
 * - Destaque especial para el usuario actual
 * - Información de puntuación, nivel y tiempo
 * 
 * @extends layouts.app
 * @section content
 * 
 * @param int|null $idJuego ID del juego filtrado (null para todos)
 * @param Collection $ranking Datos del ranking
 * @param int|null $userId ID del usuario actual
 * 
 * @uses RankingController::index - Obtención de datos de ranking
 * 
 * @author Math League Team
 * @version 1.0.0
 */
--}}
@extends('layouts.app')

@section('content')
    <div
        class="min-h-screen w-full bg-[url('https://anperezna.tech/public/img/fondo.png')] bg-cover bg-center flex flex-col">

        <!-- NAVBAR -->
        <x-navbar bg_color="transparent" marginTop="mt-0" marginBottom="mb-0" />

        <!-- CONTENIDO DEL RANKING -->
        <div class="flex-1 max-w-6xl mx-auto p-6 w-full">

            <!-- Header del Ranking -->
            <div
                class="bg-gradient-to-r from-yellow-400 via-yellow-500 to-yellow-600 text-white p-8 rounded-xl shadow-2xl mb-8">
                <h1 class="text-5xl font-bold text-center drop-shadow-lg font-lilita">
                    🏆 RANKING & BIG DATA ANALYTICS 🏆
                </h1>
                <p class="text-center mt-2 text-lg opacity-90">Análisis con Python + Pyodide</p>
            </div>



            <!-- Filtros de Juego -->
            <div class="flex justify-center gap-4 mb-6 flex-wrap">
                <x-botones text="TODOS" href="{{ route('ranking') }}"
                    color="{{ $idJuego === null ? '#1E40AF' : '#3B82F6' }}" border_color="#1E40AF" text_color="#FFFFFF"
                    size="md" height="normal" />
                <x-botones text="MATHBUS" href="{{ route('ranking', ['juego' => 1]) }}"
                    color="{{ $idJuego == 1 ? '#2563EB' : '#60A5FA' }}" border_color="#2563EB" text_color="#FFFFFF"
                    size="md" height="normal" />
                <x-botones text="CORTACÉSPED" href="{{ route('ranking', ['juego' => 2]) }}"
                    color="{{ $idJuego == 2 ? '#059669' : '#34D399' }}" border_color="#059669" text_color="#FFFFFF"
                    size="md" height="normal" />
                <x-botones text="MATHMATCH" href="{{ route('ranking', ['juego' => 3]) }}"
                    color="{{ $idJuego == 3 ? '#D97706' : '#F59E0B' }}" border_color="#D97706" text_color="#FFFFFF"
                    size="md" height="normal" />
            </div>

            <!-- Tabla de Ranking -->
            <div class="bg-white/95 backdrop-blur-sm rounded-xl shadow-2xl overflow-hidden">

                <!-- Header de la tabla -->
                <div class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-6 py-4">
                    <div class="grid grid-cols-12 gap-4 font-bold text-lg">
                        <div class="col-span-2 text-center">#</div>
                        <div class="col-span-6">Jugador</div>
                        <div class="col-span-4 text-center">Puntos</div>
                    </div>
                </div>

                <!-- Contenido de la tabla -->
                <div class="divide-y divide-gray-200">
                    @forelse($rankings as $rank)
                        <div
                            class="grid grid-cols-12 gap-4 px-6 py-4 hover:bg-indigo-50 transition-colors duration-200 
                        {{ $rank['position'] <= 3 ? 'bg-gradient-to-r from-yellow-50 to-orange-50' : '' }}">

                            <!-- Posición -->
                            <div class="col-span-2 text-center">
                                <span
                                    class="font-bold text-2xl {{ $rank['position'] <= 3 ? 'text-yellow-600' : 'text-gray-700' }}">
                                    {{ $rank['medal'] ?: $rank['position'] }}
                                </span>
                            </div>

                            <!-- Jugador -->
                            <div class="col-span-6 flex items-center gap-4">
                                <div
                                    class="w-12 h-12 rounded-full bg-gradient-to-br from-indigo-400 to-purple-500 flex items-center justify-center text-white font-bold text-xl">
                                    {{ strtoupper(substr($rank['username'], 0, 1)) }}
                                </div>
                                <span class="font-semibold text-gray-800 text-xl">{{ $rank['username'] }}</span>
                            </div>

                            <!-- Puntos -->
                            <div class="col-span-4 text-center flex items-center justify-center">
                                <span
                                    class="inline-block bg-gradient-to-r from-green-500 to-emerald-600 text-white px-6 py-2 rounded-full font-bold text-lg">
                                    {{ number_format($rank['points']) }} pts
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-12 text-center text-gray-500">
                            <p class="text-xl">No hay datos de ranking disponibles.</p>
                            <p class="mt-2">¡Sé el primero en jugar y aparecer en el ranking!</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Loading Python -->
        <div id="python-loading" class="max-w-6xl mx-auto px-6 text-center py-8 bg-white/90 rounded-xl shadow-lg mb-8">
            <div class="inline-block animate-spin rounded-full h-12 w-12 border-t-4 border-b-4 border-blue-600"></div>
            <p class="mt-4 text-lg font-bold text-gray-700">Cargando análisis con Python...</p>
            <p class="text-sm text-gray-500 mt-2" id="python-status">Inicializando Pyodide...</p>
        </div>

        <!-- Análisis de Big Data -->
        <div id="analytics-section" class="hidden space-y-8 mb-8 max-w-6xl mx-auto px-6">
            <!-- KPIs -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-gradient-to-br from-blue-500 to-blue-700 text-white p-6 rounded-xl shadow-lg">
                    <p class="text-sm opacity-90">Total Jugadores</p>
                    <p class="text-4xl font-bold mt-2" id="total-players">-</p>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-green-700 text-white p-6 rounded-xl shadow-lg">
                    <p class="text-sm opacity-90">Retención</p>
                    <p class="text-4xl font-bold mt-2" id="retention-rate">-</p>
                </div>
                <div class="bg-gradient-to-br from-red-500 to-red-700 text-white p-6 rounded-xl shadow-lg">
                    <p class="text-sm opacity-90">Churn</p>
                    <p class="text-4xl font-bold mt-2" id="churn-rate">-</p>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-purple-700 text-white p-6 rounded-xl shadow-lg">
                    <p class="text-sm opacity-90">DAU/MAU</p>
                    <p class="text-4xl font-bold mt-2" id="dau-mau">-</p>
                </div>
            </div>

            <!-- Gráficos -->
            <div class="bg-white/95 rounded-xl shadow-xl p-6">
                <h3 class="text-2xl font-bold text-gray-800 mb-4">📊 Distribuciones</h3>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div><canvas id="score-chart"></canvas></div>
                    <div><canvas id="activity-chart"></canvas></div>
                </div>
            </div>

            <!-- ML Prediction -->
            <div class="bg-white/95 rounded-xl shadow-xl p-6">
                <h3 class="text-2xl font-bold text-gray-800 mb-4">🤖 Predicción ML</h3>
                <div class="bg-gradient-to-r from-cyan-500 to-blue-500 text-white p-6 rounded-lg">
                    <p class="text-lg font-semibold">Precisión del Modelo</p>
                    <p class="text-5xl font-bold mt-2" id="model-accuracy">-</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <script>
        async function initAnalytics() {
            updateStatus('Obteniendo datos del servidor...');

            try {
                const response = await fetch('{{ route('analytics.data') }}?juego={{ $idJuego ?? '' }}');

                // Verificar si la respuesta es exitosa
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                // Verificar si hay contenido
                const text = await response.text();
                if (!text) {
                    throw new Error('La respuesta del servidor está vacía');
                }

                // Intentar parsear JSON
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Respuesta del servidor:', text);
                    throw new Error('La respuesta no es JSON válido');
                }

                // Verificar si hay error en la respuesta
                if (data.success === false) {
                    throw new Error(data.error || 'Error desconocido del servidor');
                }

                updateStatus('Analizando datos con JavaScript...');
                await runAnalysis(data);
            } catch (error) {
                console.error('Error completo:', error);
                document.getElementById('python-status').textContent = 'Error: ' + error.message;
                document.getElementById('python-status').classList.add('text-red-600');

                // Ocultar loading y mostrar mensaje
                document.getElementById('python-loading').style.display = 'block';
            }
        }

        function updateStatus(msg) {
            document.getElementById('python-status').textContent = msg;
        }

        async function runAnalysis(data) {
            // ============================================
            // ANÁLISIS CON JAVASCRIPT PURO (sin Pyodide)
            // ============================================

            const usuarios = data.usuarios;
            const sesiones = data.sesionesCompleta;
            const juegos = data.sesionesJuego;

            // Merge de datos
            const datosCompletos = juegos.map(juego => {
                const sesion = sesiones.find(s => s.idsesion === juego.id_sesion);
                const usuario = sesion ? usuarios.find(u => u.idUsuario === sesion.id_usuario) : null;

                return {
                    id_usuario: sesion?.id_usuario,
                    username: usuario?.username || 'Unknown',
                    duracion_segundos: sesion?.duracion_segundos || 0,
                    fecha_inicio: sesion?.fecha_inicio,
                    puntuacion: juego.puntuacion || 0,
                    errores: juego.errores || 0,
                    intentos: juego.intentos || 0,
                };
            }).filter(d => d.id_usuario);

            // Métricas básicas
            const totalPlayers = usuarios.length;

            // Contar sesiones por usuario
            const sesionesPerUser = {};
            sesiones.forEach(s => {
                sesionesPerUser[s.id_usuario] = (sesionesPerUser[s.id_usuario] || 0) + 1;
            });

            const returningPlayers = Object.values(sesionesPerUser).filter(count => count > 1).length;
            const retentionRate = totalPlayers > 0 ? ((returningPlayers / totalPlayers) * 100).toFixed(2) : 0;
            const churnRate = (100 - retentionRate).toFixed(2);

            // DAU/MAU
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);

            const dau = new Set(
                sesiones
                .filter(s => {
                    const d = new Date(s.fecha_inicio);
                    d.setHours(0, 0, 0, 0);
                    return d.getTime() === today.getTime();
                })
                .map(s => s.id_usuario)
            ).size;

            const mau = new Set(
                sesiones
                .filter(s => new Date(s.fecha_inicio) >= startOfMonth)
                .map(s => s.id_usuario)
            ).size;

            const dauMauRatio = mau > 0 ? ((dau / mau) * 100).toFixed(2) : 0;

            // Estadísticas por usuario
            const userStats = {};
            datosCompletos.forEach(d => {
                if (!userStats[d.id_usuario]) {
                    userStats[d.id_usuario] = {
                        id_usuario: d.id_usuario,
                        username: d.username,
                        total_points: 0,
                        total_errors: 0,
                        total_attempts: 0,
                        session_count: 0,
                        total_duration: 0,
                    };
                }

                userStats[d.id_usuario].total_points += d.puntuacion;
                userStats[d.id_usuario].total_errors += d.errores;
                userStats[d.id_usuario].total_attempts += d.intentos;
                userStats[d.id_usuario].session_count += 1;
                userStats[d.id_usuario].total_duration += d.duracion_segundos;
            });

            Object.values(userStats).forEach(user => {
                user.avg_session_length = user.session_count > 0 ? user.total_duration / user.session_count : 0;
                user.success_rate = user.total_attempts > 0 ?
                    (((user.total_attempts - user.total_errors) / user.total_attempts) * 100).toFixed(2) :
                    0;
                user.is_returning = user.session_count > 1 ? 1 : 0;

                // Predicción ML
                let score = 0;
                if (user.session_count >= 3) score += 0.4;
                else if (user.session_count >= 2) score += 0.2;

                if (user.success_rate >= 70) score += 0.3;
                else if (user.success_rate >= 50) score += 0.15;

                if (user.total_points >= 100) score += 0.3;
                else if (user.total_points >= 50) score += 0.15;

                user.predicted_returning = score >= 0.5 ? 1 : 0;
            });

            const userStatsArray = Object.values(userStats);

            // Calcular accuracy del modelo
            const correctPredictions = userStatsArray.filter(u => u.predicted_returning === u.is_returning).length;
            const modelAccuracy = userStatsArray.length > 0 ?
                ((correctPredictions / userStatsArray.length) * 100).toFixed(2) :
                0;

            // Histograma de puntuaciones
            const puntuaciones = datosCompletos.map(d => d.puntuacion);
            const scoreHist = createHistogram(puntuaciones, 10);

            // Actividad temporal (últimos 30 días)
            const last30Days = new Date();
            last30Days.setDate(last30Days.getDate() - 30);

            const activityByDay = {};
            sesiones
                .filter(s => new Date(s.fecha_inicio) >= last30Days)
                .forEach(s => {
                    const date = new Date(s.fecha_inicio).toISOString().split('T')[0];
                    if (!activityByDay[date]) {
                        activityByDay[date] = new Set();
                    }
                    activityByDay[date].add(s.id_usuario);
                });

            const activity = Object.entries(activityByDay)
                .map(([date, users]) => ({
                    date,
                    users: users.size
                }))
                .sort((a, b) => a.date.localeCompare(b.date));

            // Resultados
            const results = {
                total_players: totalPlayers,
                retention_rate: parseFloat(retentionRate),
                churn_rate: parseFloat(churnRate),
                dau_mau_ratio: parseFloat(dauMauRatio),
                model_accuracy: parseFloat(modelAccuracy),
                score_hist: scoreHist.counts,
                score_edges: scoreHist.edges,
                activity: activity
            };

            renderResults(results);
        }

        function createHistogram(data, bins = 10) {
            if (data.length === 0) {
                return {
                    counts: [],
                    edges: []
                };
            }

            const min = Math.min(...data);
            const max = Math.max(...data);
            const range = max - min;
            const binSize = range / bins;

            const counts = new Array(bins).fill(0);
            const edges = [];

            for (let i = 0; i <= bins; i++) {
                edges.push(min + (i * binSize));
            }

            data.forEach(value => {
                let binIndex = Math.floor((value - min) / binSize);
                if (binIndex >= bins) binIndex = bins - 1;
                if (binIndex < 0) binIndex = 0;
                counts[binIndex]++;
            });

            return {
                counts,
                edges
            };
        }

        function renderResults(results) {
            document.getElementById('python-loading').classList.add('hidden');
            document.getElementById('analytics-section').classList.remove('hidden');

            document.getElementById('total-players').textContent = results.total_players;
            document.getElementById('retention-rate').textContent = results.retention_rate + '%';
            document.getElementById('churn-rate').textContent = results.churn_rate + '%';
            document.getElementById('dau-mau').textContent = results.dau_mau_ratio + '%';
            document.getElementById('model-accuracy').textContent = results.model_accuracy + '%';

            // Gráfico de Puntuación
            const scoreCtx = document.getElementById('score-chart').getContext('2d');
            const scoreLabels = results.score_edges.slice(0, -1).map((e, i) =>
                `${e.toFixed(0)}-${results.score_edges[i+1].toFixed(0)}`
            );
            new Chart(scoreCtx, {
                type: 'bar',
                data: {
                    labels: scoreLabels,
                    datasets: [{
                        label: 'Distribución de Puntuaciones',
                        data: results.score_hist,
                        backgroundColor: 'rgba(16, 185, 129, 0.6)',
                        borderColor: 'rgba(16, 185, 129, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // Gráfico de Actividad
            const activityCtx = document.getElementById('activity-chart').getContext('2d');
            new Chart(activityCtx, {
                type: 'line',
                data: {
                    labels: results.activity.map(d => d.date),
                    datasets: [{
                        label: 'Usuarios Activos (Últimos 30 días)',
                        data: results.activity.map(d => d.users),
                        backgroundColor: 'rgba(147, 51, 234, 0.2)',
                        borderColor: 'rgba(147, 51, 234, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        // Iniciar análisis
        initAnalytics();
    </script>
@endsection
