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
                    🏆 BIG DATA ANALYTICS 🏆
                </h1>
                <p class="text-center mt-2 text-lg opacity-90">Análisis Avanzado con Python + Pyodide</p>
            </div>

            <!-- Loading -->
            <div id="loading" class="text-center py-12">
                <div class="inline-block animate-spin rounded-full h-16 w-16 border-t-4 border-b-4 border-blue-600"></div>
                <p class="mt-4 text-xl font-bold text-gray-700">Cargando Python y analizando datos...</p>
                <p class="text-sm text-gray-500 mt-2" id="loading-status">Inicializando Pyodide...</p>
            </div>

            <!-- Contenedor de Resultados -->
            <div id="results" class="hidden space-y-8">

                <!-- Sección 1: KPIs -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-gradient-to-br from-blue-500 to-blue-700 text-white p-6 rounded-xl shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm opacity-90">Total Jugadores</p>
                                <p class="text-4xl font-bold mt-2" id="total-players">-</p>
                            </div>
                            <div class="text-5xl opacity-80">👥</div>
                        </div>
                    </div>

                    <div class="bg-gradient-to-br from-green-500 to-green-700 text-white p-6 rounded-xl shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm opacity-90">Tasa de Retención</p>
                                <p class="text-4xl font-bold mt-2" id="retention-rate">-</p>
                                <p class="text-xs mt-1" id="returning-players">-</p>
                            </div>
                            <div class="text-5xl opacity-80">📈</div>
                        </div>
                    </div>

                    <div class="bg-gradient-to-br from-red-500 to-red-700 text-white p-6 rounded-xl shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm opacity-90">Tasa de Churn</p>
                                <p class="text-4xl font-bold mt-2" id="churn-rate">-</p>
                                <p class="text-xs mt-1">Jugadores que no regresan</p>
                            </div>
                            <div class="text-5xl opacity-80">📉</div>
                        </div>
                    </div>

                    <div class="bg-gradient-to-br from-purple-500 to-purple-700 text-white p-6 rounded-xl shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm opacity-90">DAU/MAU Ratio</p>
                                <p class="text-4xl font-bold mt-2" id="dau-mau-ratio">-</p>
                                <p class="text-xs mt-1" id="dau-mau-details">-</p>
                            </div>
                            <div class="text-5xl opacity-80">📊</div>
                        </div>
                    </div>
                </div>

                <!-- Sección 2: Gráficos -->
                <div class="bg-white/95 backdrop-blur-sm rounded-xl shadow-2xl p-6">
                    <h2 class="text-3xl font-bold text-gray-800 mb-6">📊 Distribuciones</h2>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-xl font-bold text-gray-700 mb-4">Duración de Sesiones</h3>
                            <canvas id="duration-chart"></canvas>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-700 mb-4">Puntuaciones</h3>
                            <canvas id="score-chart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Sección 3: Correlación -->
                <div class="bg-white/95 backdrop-blur-sm rounded-xl shadow-2xl p-6">
                    <h2 class="text-3xl font-bold text-gray-800 mb-6">🔗 Análisis de Correlación</h2>
                    <div class="bg-gradient-to-br from-gray-100 to-gray-200 p-8 rounded-lg text-center">
                        <p class="text-lg text-gray-700 mb-4">Correlación entre <strong>Puntos Totales</strong> y
                            <strong>Errores Totales</strong>
                        </p>
                        <p class="text-6xl font-bold text-blue-600" id="correlation-value">-</p>
                        <p class="text-sm text-gray-600 mt-4" id="correlation-interpretation">Calculando...</p>
                    </div>
                </div>

                <!-- Sección 4: Predicción ML -->
                <div class="bg-white/95 backdrop-blur-sm rounded-xl shadow-2xl p-6">
                    <h2 class="text-3xl font-bold text-gray-800 mb-6">🤖 Predicción ML (Random Forest)</h2>

                    <div class="bg-gradient-to-r from-cyan-500 to-blue-500 text-white p-6 rounded-lg mb-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-lg font-semibold">Precisión del Modelo</p>
                                <p class="text-5xl font-bold mt-2" id="model-accuracy">-</p>
                            </div>
                            <div class="text-6xl">🎯</div>
                        </div>
                    </div>

                    <div id="predictions-list" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Predicciones generadas por Python -->
                    </div>
                </div>

                <!-- Sección 5: Árbol de Decisiones -->
                <div class="bg-white/95 backdrop-blur-sm rounded-xl shadow-2xl p-6">
                    <h2 class="text-3xl font-bold text-gray-800 mb-6">🌳 Árbol de Decisiones - Predicción de Tasa de Acierto
                    </h2>
                    <div class="bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-6 rounded-lg mb-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-lg font-semibold">Precisión del Árbol</p>
                                <p class="text-5xl font-bold mt-2" id="tree-accuracy">-</p>
                            </div>
                            <div class="text-6xl">🎯</div>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-6 rounded-lg overflow-x-auto">
                        <pre id="tree-structure" class="text-sm text-gray-800 font-mono whitespace-pre">Generando árbol...</pre>
                    </div>
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <h4 class="font-bold text-blue-900 mb-2">📊 Características Usadas:</h4>
                            <ul class="text-sm text-blue-800 space-y-1" id="tree-features">
                                <!-- Features del árbol -->
                            </ul>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <h4 class="font-bold text-green-900 mb-2">📈 Importancia de Características:</h4>
                            <div id="tree-importance" class="text-sm text-green-800 space-y-1">
                                <!-- Importancia -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sección 6: Actividad Temporal -->
                <div class="bg-white/95 backdrop-blur-sm rounded-xl shadow-2xl p-6">
                    <h2 class="text-3xl font-bold text-gray-800 mb-6">📅 Actividad Temporal</h2>
                    <canvas id="activity-chart"></canvas>
                </div>

                <!-- Ranking Tradicional -->
                <div class="bg-gradient-to-br from-yellow-400 to-orange-500 text-white p-6 rounded-xl shadow-2xl">
                    <h2 class="text-3xl font-bold text-center mb-2">🏅 RANKING TRADICIONAL 🏅</h2>
                </div>

                <div class="bg-white/95 backdrop-blur-sm rounded-xl shadow-2xl overflow-hidden">
                    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-6 py-4">
                        <div class="grid grid-cols-12 gap-4 font-bold text-lg">
                            <div class="col-span-2 text-center">#</div>
                            <div class="col-span-6">Jugador</div>
                            <div class="col-span-4 text-center">Puntos</div>
                        </div>
                    </div>

                    <div class="divide-y divide-gray-200" id="ranking-list">
                        <!-- Rankings generados por Python -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Pyodide -->
    <script src="https://cdn.jsdelivr.net/pyodide/v0.24.1/full/pyodide.js"></script>

    <script>
        let pyodide;

        async function initPyodide() {
            updateLoadingStatus('Cargando Pyodide...');
            pyodide = await loadPyodide();

            updateLoadingStatus('Instalando paquetes de Python...');
            await pyodide.loadPackage(['numpy', 'pandas', 'matplotlib', 'scikit-learn']);

            updateLoadingStatus('Obteniendo datos del servidor...');
            const response = await fetch('{{ route('analytics.data') }}?juego={{ $idJuego ?? '' }}');
            const data = await response.json();

            updateLoadingStatus('Ejecutando análisis con Python...');
            await runPythonAnalysis(data);
        }

        function updateLoadingStatus(message) {
            document.getElementById('loading-status').textContent = message;
        }

        async function runPythonAnalysis(data) {
            // Pasar los datos a Python
            pyodide.globals.set('raw_data', data);

            // Ejecutar el código Python del notebook
            await pyodide.runPythonAsync(`
import pandas as pd
import numpy as np
from datetime import datetime, timedelta
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import train_test_split
import json

# ============================================
# PASO 1: EXTRACCIÓN Y TRANSFORMACIÓN DE DATOS
# ============================================

usuarios_data = raw_data['usuarios']
sesiones_data = raw_data['sesionesCompleta']
juegos_data = raw_data['sesionesJuego']

# Crear DataFrames
usuarios_df = pd.DataFrame(usuarios_data)
sesiones_df = pd.DataFrame(sesiones_data)
juegos_df = pd.DataFrame(juegos_data)

# Merge de datos
sesiones_con_usuario = sesiones_df.merge(
    usuarios_df[['idUsuario', 'username']], 
    left_on='id_usuario', 
    right_on='idUsuario', 
    how='left'
)

datos_completos = juegos_df.merge(
    sesiones_con_usuario[['idsesion', 'id_usuario', 'username', 'duracion_segundos', 'fecha_inicio']], 
    left_on='id_sesion', 
    right_on='idsesion', 
    how='left'
)

# Limpiar valores nulos
datos_completos['puntuacion'] = datos_completos['puntuacion'].fillna(0)
datos_completos['errores'] = datos_completos['errores'].fillna(0)
datos_completos['intentos'] = datos_completos['intentos'].fillna(0)
datos_completos['duracion_segundos'] = datos_completos['duracion_segundos'].fillna(0)

# ============================================
# PASO 2: MÉTRICAS BÁSICAS
# ============================================

total_players = len(usuarios_df)

# Jugadores recurrentes (más de 1 sesión)
sesiones_per_user = sesiones_df.groupby('id_usuario').size()
returning_players = (sesiones_per_user > 1).sum()

retention_rate = round((returning_players / total_players * 100), 2) if total_players > 0 else 0
churn_rate = 100 - retention_rate

# ============================================
# PASO 3: MÉTRICAS TEMPORALES (DAU/MAU)
# ============================================

# Convertir fechas
sesiones_df['fecha_inicio'] = pd.to_datetime(sesiones_df['fecha_inicio'])

# DAU - Daily Active Users (hoy)
today = pd.Timestamp.now().normalize()
dau = sesiones_df[sesiones_df['fecha_inicio'].dt.normalize() == today]['id_usuario'].nunique()

# MAU - Monthly Active Users (este mes)
start_of_month = pd.Timestamp.now().replace(day=1).normalize()
mau = sesiones_df[sesiones_df['fecha_inicio'] >= start_of_month]['id_usuario'].nunique()

dau_mau_ratio = round((dau / mau * 100), 2) if mau > 0 else 0

# ============================================
# PASO 4: ESTADÍSTICAS POR USUARIO
# ============================================

user_stats = datos_completos.groupby('id_usuario').agg({
    'username': 'first',
    'duracion_segundos': 'mean',
    'puntuacion': 'sum',
    'errores': 'sum',
    'intentos': 'sum',
    'id_sesion': 'count'
}).reset_index()

user_stats.columns = ['id_usuario', 'username', 'avg_session_length', 'total_points', 
                       'total_errors', 'total_attempts', 'session_count']

# Calcular tasa de éxito
user_stats['success_rate'] = np.where(
    user_stats['total_attempts'] > 0,
    round((user_stats['total_attempts'] - user_stats['total_errors']) / user_stats['total_attempts'] * 100, 2),
    0
)

# Identificar jugadores recurrentes
user_stats['is_returning'] = (user_stats['session_count'] > 1).astype(int)

# ============================================
# PASO 5: CORRELACIÓN
# ============================================

correlation = user_stats[['total_points', 'total_errors']].corr().iloc[0, 1]
correlation = round(correlation, 4)

# ============================================
# PASO 6: HISTOGRAMAS
# ============================================

def create_histogram(data, bins=10):
    hist, bin_edges = np.histogram(data, bins=bins)
    return {
        'counts': hist.tolist(),
        'edges': bin_edges.tolist()
    }

duration_hist = create_histogram(datos_completos['duracion_segundos'].values, bins=10)
score_hist = create_histogram(datos_completos['puntuacion'].values, bins=10)
error_hist = create_histogram(datos_completos['errores'].values, bins=10)

# ============================================
# PASO 7: ACTIVIDAD TEMPORAL (últimos 30 días)
# ============================================

last_30_days = pd.Timestamp.now() - pd.Timedelta(days=30)
recent_sessions = sesiones_df[sesiones_df['fecha_inicio'] >= last_30_days].copy()
recent_sessions['date'] = recent_sessions['fecha_inicio'].dt.date

activity_by_day = recent_sessions.groupby('date')['id_usuario'].nunique().reset_index()
activity_by_day.columns = ['date', 'users']
activity_by_day['date'] = activity_by_day['date'].astype(str)

# ============================================
# PASO 8: PREDICCIÓN ML (Random Forest)
# ============================================

# Preparar features para el modelo
features = ['session_count', 'avg_session_length', 'total_points', 'total_errors', 'success_rate']
X = user_stats[features]
y = user_stats['is_returning']

# Verificar si hay suficientes datos
if len(X) >= 10 and y.sum() > 0 and (len(y) - y.sum()) > 0:
    # Split data
    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.3, random_state=42)
    
    # Entrenar modelo
    rf_model = RandomForestClassifier(n_estimators=100, random_state=42, max_depth=5)
    rf_model.fit(X_train, y_train)
    
    # Hacer predicciones
    user_stats['predicted_returning'] = rf_model.predict(X)
    user_stats['prediction_confidence'] = rf_model.predict_proba(X)[:, 1] * 100
    
    # Calcular precisión
    model_accuracy = round(rf_model.score(X_test, y_test) * 100, 2)
    
    # Feature importance
    feature_importance = [
        {'feature': feat, 'importance': imp}
        for feat, imp in zip(features, rf_model.feature_importances_)
    ]
else:
    user_stats['predicted_returning'] = user_stats['is_returning']
    user_stats['prediction_confidence'] = 50.0
    model_accuracy = 0.0
    feature_importance = []

# ============================================
# PASO 9: ÁRBOL DE DECISIONES - Predicción de Tasa de Acierto
# ============================================

from sklearn.tree import DecisionTreeClassifier, export_text

# Categorizar tasa de éxito en clases
# Alto: >= 70%, Medio: 50-69%, Bajo: < 50%
user_stats['success_category'] = pd.cut(
    user_stats['success_rate'],
    bins=[-1, 50, 70, 100],
    labels=['Bajo (<50%)', 'Medio (50-70%)', 'Alto (>70%)']
)

# Preparar features para el árbol
tree_features = ['session_count', 'total_points', 'total_errors', 'total_attempts', 'avg_session_length']
X_tree = user_stats[tree_features]
y_tree = user_stats['success_category']

tree_structure = "Datos insuficientes para generar árbol"
tree_accuracy = 0.0
tree_feature_importance = []

if len(X_tree) >= 5 and len(y_tree.dropna()) >= 5:
    # Eliminar valores nulos
    valid_indices = y_tree.notna()
    X_tree_clean = X_tree[valid_indices]
    y_tree_clean = y_tree[valid_indices]
    
    if len(X_tree_clean) >= 5:
        # Entrenar árbol de decisiones
        tree_model = DecisionTreeClassifier(
            max_depth=4,
            min_samples_split=2,
            min_samples_leaf=1,
            random_state=42
        )
        tree_model.fit(X_tree_clean, y_tree_clean)
        
        # Calcular precisión
        tree_accuracy = round(tree_model.score(X_tree_clean, y_tree_clean) * 100, 2)
        
        # Obtener estructura del árbol
        tree_structure = export_text(
            tree_model,
            feature_names=tree_features,
            max_depth=4
        )
        
        # Importancia de características
        tree_feature_importance = [
            {'feature': feat, 'importance': round(imp * 100, 2)}
            for feat, imp in zip(tree_features, tree_model.feature_importances_)
        ]
        tree_feature_importance.sort(key=lambda x: x['importance'], reverse=True)

# ============================================
# PASO 10: PREPARAR RESULTADOS
# ============================================

results = {
    'total_players': int(total_players),
    'returning_players': int(returning_players),
    'retention_rate': float(retention_rate),
    'churn_rate': float(churn_rate),
    'dau': int(dau),
    'mau': int(mau),
    'dau_mau_ratio': float(dau_mau_ratio),
    'correlation': float(correlation),
    'model_accuracy': float(model_accuracy),
    'duration_histogram': duration_hist,
    'score_histogram': score_hist,
    'error_histogram': error_hist,
    'activity_by_day': activity_by_day.to_dict('records'),
    'user_stats': user_stats.sort_values('total_points', ascending=False).head(20).to_dict('records'),
    'feature_importance': feature_importance,
    'tree_accuracy': float(tree_accuracy),
    'tree_structure': tree_structure,
    'tree_features': tree_features,
    'tree_feature_importance': tree_feature_importance
}

# Convertir a JSON
results_json = json.dumps(results)
    `);

            // Obtener resultados
            const results = JSON.parse(pyodide.globals.get('results_json'));

            // Renderizar resultados
            renderResults(results);
        }

        function renderResults(results) {
            // Ocultar loading
            document.getElementById('loading').classList.add('hidden');
            document.getElementById('results').classList.remove('hidden');

            // KPIs
            document.getElementById('total-players').textContent = results.total_players.toLocaleString();
            document.getElementById('retention-rate').textContent = results.retention_rate + '%';
            document.getElementById('returning-players').textContent = results.returning_players + ' jugadores';
            document.getElementById('churn-rate').textContent = results.churn_rate + '%';
            document.getElementById('dau-mau-ratio').textContent = results.dau_mau_ratio + '%';
            document.getElementById('dau-mau-details').textContent = \`DAU: \${results.dau} | MAU: \${results.mau}\`;
                                                        
                                                        // Correlación
                                                        document.getElementById('correlation-value').textContent = results.correlation;
                                        
                                        // Árbol de Decisiones
                                        document.getElementById('tree-accuracy').textContent = results.tree_accuracy + '%';
                                        document.getElementById('tree-structure').textContent = results.tree_structure;
                                        
                                        // Features del árbol
                                        const treeFeaturesList = document.getElementById('tree-features');
                                        treeFeaturesList.innerHTML = results.tree_features.map(f => 
                                            \`<li>• \${f.replace('_', ' ').toUpperCase()}</li>\`
                                        ).join('');
                                        
                                        // Importancia de características
                                        const treeImportanceDiv = document.getElementById('tree-importance');
                                        treeImportanceDiv.innerHTML = results.tree_feature_importance.map(item => \`
                    <div class="flex items-center justify-between mb-2">
                        <span>\${item.feature.replace('_', ' ')}</span>
                        <span class="font-bold">\${item.importance}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2 mb-2">
                        <div class="bg-green-600 h-2 rounded-full" style="width: \${item.importance}%"></div>
                    </div>
                \`).join('');
                                                        const corrText = results.correlation < -0.5 
                                                            ? '✓ Correlación negativa fuerte: Más errores = menos puntos (esperado)'
                                                            : results.correlation < 0
                                                            ? '✓ Correlación negativa moderada: A más errores, menos puntos'
                                                            : results.correlation < 0.5
                                                            ? '⚠ Correlación positiva débil'
                                                            : '✗ Correlación positiva fuerte';
                                                        document.getElementById('correlation-interpretation').textContent = corrText;
                                                        
                                                        // Modelo ML
                                                        document.getElementById('model-accuracy').textContent = results.model_accuracy + '%';
                                                        
                                                        // Predicciones
                                                        const predictionsList = document.getElementById('predictions-list');
                                                        predictionsList.innerHTML = results.user_stats.slice(0, 8).map(user => \`
        <div class="border-2 rounded-lg p-4 \${user.predicted_returning == 1 ? 'border-green-400 bg-green-50' : 'border-red-400 bg-red-50'}">
            <div class="flex justify-between items-start">
                <div>
                    <p class="font-bold text-gray-800">\${user.username}</p>
                    <p class="text-xs text-gray-600 mt-1">
                        Sesiones: \${user.session_count} | 
                        Puntos: \${user.total_points} |
                        Éxito: \${user.success_rate}%
                    </p>
                </div>
                <div class="text-right">
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold \${user.predicted_returning == 1 ? 'bg-green-500 text-white' : 'bg-red-500 text-white'}">
                        \${user.predicted_returning == 1 ? '✓ Regresará' : '✗ No regresará'}
                    </span>
                    <p class="text-xs text-gray-600 mt-1">
                        Confianza: \${user.prediction_confidence.toFixed(2)}%
                    </p>
                </div>
            </div>
        </div>
    \`).join('');
                                                        
                                                        // Ranking
                                                        const rankingList = document.getElementById('ranking-list');
                                                        rankingList.innerHTML = results.user_stats.map((user, index) => \`
        <div class="grid grid-cols-12 gap-4 px-6 py-4 hover:bg-indigo-50 transition-colors \${index < 3 ? 'bg-gradient-to-r from-yellow-50 to-orange-50' : ''}">
            <div class="col-span-2 text-center">
                <span class="font-bold text-2xl \${index < 3 ? 'text-yellow-600' : 'text-gray-700'}">
                    \${index === 0 ? '🥇' : index === 1 ? '🥈' : index === 2 ? '🥉' : index + 1}
                </span>
            </div>
            <div class="col-span-6 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-indigo-400 to-purple-500 flex items-center justify-center text-white font-bold text-xl">
                    \${user.username.charAt(0).toUpperCase()}
                </div>
                <span class="font-semibold text-gray-800 text-xl">\${user.username}</span>
            </div>
            <div class="col-span-4 text-center flex items-center justify-center">
                <span class="inline-block bg-gradient-to-r from-green-500 to-emerald-600 text-white px-6 py-2 rounded-full font-bold text-lg">
                    \${user.total_points.toLocaleString()} pts
                </span>
            </div>
        </div>
    \`).join('');
                                                        
                                                        // Gráficos
                                                        createCharts(results);
                                                    }

                                                    function createCharts(results) {
                                                        // Gráfico de Duración
                                                        const durationCtx = document.getElementById('duration-chart').getContext('2d');
                                                        const durationLabels = results.duration_histogram.edges.slice(0, -1).map((edge, i) => 
                                                            \`\${edge.toFixed(0)}-\${results.duration_histogram.edges[i+1].toFixed(0)}s\`
                                                        );
                                                        new Chart(durationCtx, {
                                                            type: 'bar',
                                                            data: {
                                                                labels: durationLabels,
                                                                datasets: [{
                                                                    label: 'Sesiones',
                                                                    data: results.duration_histogram.counts,
                                                                    backgroundColor: 'rgba(59, 130, 246, 0.6)',
                                                                    borderColor: 'rgba(59, 130, 246, 1)',
                                                                    borderWidth: 1
                                                                }]
                                                            },
                                                            options: {
                                                                responsive: true,
                                                                plugins: { legend: { display: false } },
                                                                scales: { y: { beginAtZero: true } }
                                                            }
                                                        });
                                                        
                                                        // Gráfico de Puntuación
                                                        const scoreCtx = document.getElementById('score-chart').getContext('2d');
                                                        const scoreLabels = results.score_histogram.edges.slice(0, -1).map((edge, i) => 
                                                            \`\${edge.toFixed(0)}-\${results.score_histogram.edges[i+1].toFixed(0)}\`
                                                        );
                                                        new Chart(scoreCtx, {
                                                            type: 'bar',
                                                            data: {
                                                                labels: scoreLabels,
                                                                datasets: [{
                                                                    label: 'Jugadores',
                                                                    data: results.score_histogram.counts,
                                                                    backgroundColor: 'rgba(16, 185, 129, 0.6)',
                                                                    borderColor: 'rgba(16, 185, 129, 1)',
                                                                    borderWidth: 1
                                                                }]
                                                            },
                                                            options: {
                                                                responsive: true,
                                                                plugins: { legend: { display: false } },
                                                                scales: { y: { beginAtZero: true } }
                                                            }
                                                        });
                                                        
                                                        // Gráfico de Actividad
                                                        const activityCtx = document.getElementById('activity-chart').getContext('2d');
                                                        new Chart(activityCtx, {
                                                            type: 'line',
                                                            data: {
                                                                labels: results.activity_by_day.map(d => d.date),
                                                                datasets: [{
                                                                    label: 'Usuarios Activos',
                                                                    data: results.activity_by_day.map(d => d.users),
                                                                    backgroundColor: 'rgba(147, 51, 234, 0.2)',
                                                                    borderColor: 'rgba(147, 51, 234, 1)',
                                                                    borderWidth: 2,
                                                                    tension: 0.4,
                                                                    fill: true
                                                                }]
                                                            },
                                                            options: {
                                                                responsive: true,
                                                                plugins: { legend: { display: true } },
                                                                scales: { y: { beginAtZero: true } }
                                                            }
                                                        });
                                                    }

                                                    // Iniciar
                                                    initPyodide().catch(error => {
                                                        console.error('Error al cargar Pyodide:', error);
                                                        document.getElementById('loading-status').textContent = 'Error: ' + error.message;
                                                    });
    </script>
@endsection
