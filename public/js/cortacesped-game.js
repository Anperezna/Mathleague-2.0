// ====================================
// LÓGICA PRINCIPAL DEL JUEGO CORTACÉSPED
// Canvas, física, colisiones y renderizado
// ====================================

/**
 * Clase principal del juego Cortacésped Matemático
 * Gestiona canvas, movimiento del personaje, física, colisiones y renderizado
 * Delega la gestión de datos a CortacespedDataManager
 */
class CortacespedGame {
    /**
     * Constructor - Inicializa todos los elementos del juego
     * @param {CortacespedDataManager} dataManager - Gestor de datos del juego
     */
    constructor(dataManager) {
        // Inyectar gestor de datos
        this.dataManager = dataManager;

        // ===== CONFIGURACIÓN DEL CANVAS =====
        // Crear elemento canvas que ocupa toda la pantalla
        this.canvas = document.createElement('canvas');
        this.ctx = this.canvas.getContext('2d');
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
        document.body.appendChild(this.canvas);

        // ===== VARIABLES DEL JUEGO =====
        this.gameTime = 0; // Tiempo transcurrido en segundos
        this.maxTime = 60; // Tiempo máximo: 1 minuto
        this.aciertos = 0; // Aciertos (máximo 6)
        this.errores = 0; // Errores (máximo 3)
        this.maxAciertos = 6; // Aciertos necesarios para ganar
        this.maxErrores = 3; // Errores máximos permitidos
        this.score = 0; // Puntuación
        this.gameRunning = false; // ¿El juego está corriendo?
        this.gameStarted = false; // ¿El juego ya empezó?
        this.ayuda = 0; // Contador de ayudas usadas
        this.totalGrass = 0; // Total de células de césped
        this.grassCut = 0; // Células de césped cortadas

        // ===== PERSONAJE (PACO) =====
        // Configuración del personaje jugable (cortacésped)
        this.paco = {
            x: this.canvas.width / 2 - 100, // Posición inicial X (centrado)
            y: this.canvas.height - 200,    // Posición inicial Y (cerca del fondo)
            width: 200,                       // Ancho del sprite
            height: 150,                      // Alto del sprite
            speed: 8                          // Velocidad de movimiento (píxeles por frame)
        };

        // ===== CÉSPED =====
        this.grassGridSize = 30; // Tamaño de cada celda en píxeles
        this.grassGrid = []; // Matriz del césped (0=cortado, 1=sin cortar)
        this.initGrassGrid(); // Inicializar césped

        // ===== OPERACIÓN MATEMÁTICA =====
        this.currentOperation = this.dataManager.generarOperacion();

        // ===== BIDONES QUE CAEN =====
        this.fallingFuel = [];

        // ===== IMÁGENES =====
        this.images = {};
        this.loadImages();

        // ===== CONTROLES DEL TECLADO =====
        this.keys = {};
        window.addEventListener('keydown', (e) => {
            this.keys[e.code] = true;
            if (e.code === 'Space' && !this.gameStarted) {
                this.startGame();
            }
        });
        window.addEventListener('keyup', (e) => this.keys[e.code] = false);

        // ===== TEMPORIZADORES =====
        this.lastFuelSpawn = 0;
        this.lastTimeUpdate = Date.now();

        // Mostrar pantalla de inicio
        this.showStartScreen();
    }

    /**
     * Inicializa la matriz del césped
     * Crea una cuadrícula que representa el campo de juego dividido en celdas
     * Cada celda puede estar cortada (0) o sin cortar (1)
     */
    initGrassGrid() {
        // Calcular cuántas columnas y filas caben en la pantalla
        const cols = Math.ceil(this.canvas.width / this.grassGridSize);
        const rows = Math.ceil(this.canvas.height / this.grassGridSize);
        
        // Crear matriz: 1 = césped largo, 0 = césped cortado
        for (let y = 0; y < rows; y++) {
            this.grassGrid[y] = [];
            for (let x = 0; x < cols; x++) {
                this.grassGrid[y][x] = 1; // Todo empieza con césped largo
                this.totalGrass++; // Contar total de celdas para calcular porcentaje después
            }
        }
    }

    /**
     * Corta el césped en las celdas donde está posicionado Paco
     * Convierte las coordenadas del personaje a coordenadas de la cuadrícula
     * y marca las celdas como cortadas
     */
    cutGrass() {
        // Convertir coordenadas de píxeles a coordenadas de la cuadrícula
        const gridX = Math.floor(this.paco.x / this.grassGridSize);
        const gridY = Math.floor(this.paco.y / this.grassGridSize);
        const gridW = Math.ceil(this.paco.width / this.grassGridSize);
        const gridH = Math.ceil(this.paco.height / this.grassGridSize);

        // Recorrer las celdas donde está Paco
        for (let y = gridY; y < gridY + gridH + 1; y++) {
            for (let x = gridX; x < gridX + gridW + 1; x++) {
                // Si existe la celda y tiene césped largo
                if (this.grassGrid[y] && this.grassGrid[y][x] === 1) {
                    this.grassGrid[y][x] = 0; // Marcar como cortado
                    this.grassCut++; // Incrementar contador
                    this.score += 1; // Sumar punto
                }
            }
        }
    }

    /**
     * Carga todas las imágenes necesarias para el juego
     * Las imágenes se cargan de forma asíncrona y se almacenan en this.images
     */
    loadImages() {
        // Lista de nombres de archivos de imagen (sin extensión)
        const imageNames = ['Campo_MathMatch', 'pacoderecho', 'bidongasolina', 'fondo'];
        let loaded = 0; // Contador de imágenes cargadas

        imageNames.forEach(name => {
            this.images[name] = new Image();
            this.images[name].onload = () => {
                loaded++;
                if (loaded === imageNames.length) {
                    console.log('Imágenes cargadas');
                }
            };
            this.images[name].src = `/img/${name}.png`;
        });
    }

    /**
     * Inicia el juego y arranca el bucle principal
     */
    startGame() {
        this.gameRunning = true;
        this.gameStarted = true;
        this.lastTimeUpdate = Date.now();
        this.gameLoop();
    }

    /**
     * Muestra la pantalla de inicio con instrucciones
     * Se repite hasta que el usuario presiona ESPACIO
     */
    showStartScreen() {
        // Dibujar imagen de fondo
        if (this.images['fondo'] && this.images['fondo'].complete) {
            this.ctx.drawImage(this.images['fondo'], 0, 0, this.canvas.width, this.canvas.height);
        }
        
        // Fondo negro semitransparente
        this.ctx.fillStyle = 'rgba(0, 0, 0, 0.7)';
        this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);

        // Título
        this.ctx.fillStyle = '#FFD700';
        this.ctx.font = 'bold 60px Arial';
        this.ctx.textAlign = 'center';
        this.ctx.fillText('CORTACÉSPED MATEMÁTICO', this.canvas.width / 2, 200);

        // Instrucciones
        this.ctx.fillStyle = 'white';
        this.ctx.font = '24px Arial';
        this.ctx.fillText('Instrucciones:', this.canvas.width / 2, 300);
        this.ctx.fillText('• Mueve a Paco con las FLECHAS', this.canvas.width / 2, 340);
        this.ctx.fillText('• Corta el césped pasando por encima', this.canvas.width / 2, 380);
        this.ctx.fillText('• Recoge los bidones con la respuesta correcta', this.canvas.width / 2, 420);
        this.ctx.fillText('• Consigue 6 aciertos o corta el 80% del campo', this.canvas.width / 2, 460);
        this.ctx.fillText('• Tienes 1 minuto y 3 errores máximos', this.canvas.width / 2, 500);

        // Botón de inicio
        this.ctx.fillStyle = '#00FF00';
        this.ctx.font = 'bold 32px Arial';
        this.ctx.fillText('Presiona ESPACIO para empezar', this.canvas.width / 2, 570);

        // Repetir animación si no ha empezado
        if (!this.gameStarted) {
            requestAnimationFrame(() => this.showStartScreen());
        }
    }

    /**
     * Crea un bidón que cae desde la parte superior de la pantalla
     * El bidón contiene una de las opciones de respuesta (correcta o incorrecta)
     * Los bidones pueden caer con cualquiera de las 4 opciones de la pregunta actual
     */
    spawnFuel() {
        let answer;
        let isCorrect;

        // USAR OPCIONES DE LA BASE DE DATOS
        // Si la pregunta actual tiene opciones definidas, usar una de ellas
        if (this.currentOperation.opciones && this.currentOperation.opciones.length > 0) {
            const opcionesDisponibles = [...this.currentOperation.opciones];
            
            // Elegir aleatoriamente una de las 4 opciones
            const randomIndex = Math.floor(Math.random() * opcionesDisponibles.length);
            answer = opcionesDisponibles[randomIndex];
            isCorrect = (answer === this.currentOperation.answer); // Verificar si es la respuesta correcta
        } else {
            // Fallback: 50% de probabilidad de ser correcto
            isCorrect = Math.random() > 0.5;
            
            if (isCorrect) {
                answer = this.currentOperation.answer;
            } else {
                answer = Math.floor(Math.random() * 40);
            }
        }

        // Añadir bidón al array
        this.fallingFuel.push({
            x: Math.random() * (this.canvas.width - 120),
            y: -120,
            width: 100,
            height: 100,
            speed: 2 + Math.random() * 2,
            answer: answer,
            isCorrect: isCorrect
        });
    }

    /**
     * Actualiza el estado del juego en cada frame
     * Gestiona el tiempo, movimiento del personaje, bidones, colisiones
     * y verifica las condiciones de victoria/derrota
     */
    update() {
        if (!this.gameRunning) return; // No actualizar si el juego está pausado o terminado

        // Calcular tiempo transcurrido desde el último frame
        const now = Date.now();
        const deltaTime = (now - this.lastTimeUpdate) / 1000; // Convertir a segundos
        this.lastTimeUpdate = now;

        // Actualizar tiempo de juego (contador ascendente)
        this.gameTime += deltaTime;

        // Calcular porcentaje de césped cortado para condición de victoria
        const grassPercentage = (this.grassCut / this.totalGrass) * 100;

        // VERIFICAR CONDICIONES DE FIN DE JUEGO
        // Victoria: 6 aciertos O 80% del campo cortado
        // Derrota: 3 errores O tiempo agotado (60 segundos)
        if (this.aciertos >= this.maxAciertos ||      // VICTORIA: Completó 6 aciertos
            this.errores >= this.maxErrores ||        // DERROTA: Cometió 3 errores
            this.gameTime >= this.maxTime ||          // DERROTA: Tiempo agotado
            grassPercentage >= 80) {                  // VICTORIA: Cortó 80% del campo
            this.gameRunning = false;
            this.showGameOver();
            return;
        }

        // SISTEMA DE MOVIMIENTO DEL PERSONAJE
        // Control con flechas del teclado, con límites de pantalla
        if (this.keys['ArrowLeft'] && this.paco.x > 0) {
            this.paco.x -= this.paco.speed; // Mover izquierda
        }
        if (this.keys['ArrowRight'] && this.paco.x < this.canvas.width - this.paco.width) {
            this.paco.x += this.paco.speed; // Mover derecha
        }
        if (this.keys['ArrowUp'] && this.paco.y > 0) {
            this.paco.y -= this.paco.speed; // Mover arriba
        }
        if (this.keys['ArrowDown'] && this.paco.y < this.canvas.height - this.paco.height) {
            this.paco.y += this.paco.speed; // Mover abajo
        }

        // Cortar césped en la posición actual de Paco
        this.cutGrass();

        // SISTEMA DE GENERACIÓN DE BIDONES
        // Crear un nuevo bidón cada 2 segundos (2000 milisegundos)
        if (now - this.lastFuelSpawn > 2000) {
            this.spawnFuel(); // Generar bidón con una opción de respuesta
            this.lastFuelSpawn = now; // Resetear temporizador
        }

        // SISTEMA DE ACTUALIZACIÓN Y COLISIÓN DE BIDONES
        // Filtrar array para eliminar bidones que salieron de pantalla o colisionaron
        this.fallingFuel = this.fallingFuel.filter(fuel => {
            fuel.y += fuel.speed; // Mover bidón hacia abajo

            // Eliminar bidón si sale por la parte inferior de la pantalla
            if (fuel.y > this.canvas.height) {
                return false; // Filtrar (eliminar del array)
            }

            // SISTEMA DE COLISIONES
            // Detectar si el bidón chocó con Paco
            if (this.checkCollision(this.paco, fuel)) {
                if (fuel.isCorrect) {
                    // RESPUESTA CORRECTA
                    this.aciertos++; // Incrementar contador de aciertos
                    this.score += 10; // Sumar puntos
                    this.currentOperation = this.dataManager.generarOperacion(); // Cambiar pregunta
                    this.guardarProgreso(); // Guardar progreso en cookie
                } else {
                    // RESPUESTA INCORRECTA
                    this.errores++; // Incrementar contador de errores
                    this.score = Math.max(0, this.score - 5); // Restar puntos (mínimo 0)
                    this.guardarProgreso(); // Guardar progreso en cookie
                }
                return false; // Eliminar bidón después de la colisión
            }

            // Mantener bidón si sigue en pantalla y no colisionó
            return true;
        });
    }

    /**
     * Detecta colisión entre dos rectángulos (AABB - Axis-Aligned Bounding Box)
     * @param {Object} rect1 - Primer rectángulo con propiedades x, y, width, height
     * @param {Object} rect2 - Segundo rectángulo con propiedades x, y, width, height
     * @returns {boolean} true si hay colisión, false si no
     */
    checkCollision(rect1, rect2) {
        // Algoritmo de colisión de cajas: verifica si los rectángulos se superponen
        return rect1.x < rect2.x + rect2.width &&       // Borde izquierdo rect1 < borde derecho rect2
               rect1.x + rect1.width > rect2.x &&       // Borde derecho rect1 > borde izquierdo rect2
               rect1.y < rect2.y + rect2.height &&      // Borde superior rect1 < borde inferior rect2
               rect1.y + rect1.height > rect2.y;        // Borde inferior rect1 > borde superior rect2
    }

    /**
     * Renderiza todos los elementos visuales del juego en el canvas
     * Se ejecuta en cada frame del gameLoop
     * Orden de dibujado: fondo → césped → personaje → bidones → interfaz
     */
    draw() {
        // Limpiar el canvas completamente antes de redibujar
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        // Dibujar imagen de fondo (campo de fútbol)
        this.ctx.drawImage(this.images['Campo_MathMatch'], 0, 0, this.canvas.width, this.canvas.height);

        // Dibujar cuadrícula de césped (verde oscuro donde no está cortado)
        this.drawGrass();

        // Dibujar el personaje (Paco cortacésped)
        this.ctx.drawImage(this.images['pacoderecho'], this.paco.x, this.paco.y, this.paco.width, this.paco.height);

        // Dibujar todos los bidones que están cayendo
        this.fallingFuel.forEach(fuel => {
            // Dibujar imagen del bidón
            this.ctx.drawImage(this.images['bidongasolina'], fuel.x, fuel.y, fuel.width, fuel.height);

            // Dibujar el número de la respuesta sobre el bidón
            this.ctx.fillStyle = 'white';
            this.ctx.font = '24px Arial';
            this.ctx.textAlign = 'center';
            this.ctx.fillText(fuel.answer, fuel.x + fuel.width/2, fuel.y + fuel.height/2 + 8);
        });

        // Dibujar interfaz de usuario (HUD)
        this.drawUI();
    }

    /**
     * Dibuja la cuadrícula de césped
     * Solo muestra las celdas que aún no han sido cortadas (valor 1)
     */
    drawGrass() {
        for (let y = 0; y < this.grassGrid.length; y++) {
            for (let x = 0; x < this.grassGrid[y].length; x++) {
                if (this.grassGrid[y][x] === 1) {
                    // Césped largo - verde oscuro
                    const pixelX = x * this.grassGridSize;
                    const pixelY = y * this.grassGridSize;
                    this.ctx.fillStyle = 'rgba(34, 139, 34, 0.4)';
                    this.ctx.fillRect(pixelX, pixelY, this.grassGridSize, this.grassGridSize);
                }
            }
        }
    }

    /**
     * Dibuja la interfaz de usuario (HUD) del juego
     * Muestra: pregunta actual, aciertos, errores, tiempo, puntos y porcentaje de césped cortado
     */
    drawUI() {
        // PREGUNTA MATEMÁTICA (parte superior centro)
        // Fondo oscuro semitransparente para la pregunta
        this.ctx.fillStyle = 'rgba(0, 0, 0, 0.7)';
        this.ctx.fillRect(this.canvas.width / 2 - 150, 10, 300, 50);
        // Texto de la pregunta actual
        this.ctx.fillStyle = 'white';
        this.ctx.font = 'bold 32px Arial';
        this.ctx.textAlign = 'center';
        this.ctx.fillText(this.currentOperation.text, this.canvas.width / 2, 45);

        // INDICADOR DE ACIERTOS (parte superior derecha)
        // Muestra 6 bidones: los conseguidos en color, los faltantes en gris
        const fuelSize = 50;
        const startX = this.canvas.width - 340;
        this.ctx.fillStyle = 'white';
        this.ctx.font = 'bold 20px Arial';
        this.ctx.textAlign = 'left';
        this.ctx.fillText('Aciertos:', startX - 100, 45);
        
        // Dibujar los 6 bidones indicadores
        for (let i = 0; i < this.maxAciertos; i++) {
            if (i < this.aciertos) {
                // Bidón lleno (acierto conseguido) - opaco
                this.ctx.drawImage(this.images['bidongasolina'], startX + i * 55, 15, fuelSize, fuelSize);
            } else {
                // Bidón vacío (aún no conseguido) - semitransparente
                this.ctx.globalAlpha = 0.3;
                this.ctx.drawImage(this.images['bidongasolina'], startX + i * 55, 15, fuelSize, fuelSize);
                this.ctx.globalAlpha = 1; // Restaurar opacidad
            }
        }

        // PANEL DE ESTADÍSTICAS (parte superior izquierda)
        // Fondo oscuro para el panel
        this.ctx.fillStyle = 'rgba(0, 0, 0, 0.7)';
        this.ctx.fillRect(10, 10, 220, 150);
        this.ctx.fillStyle = 'white';
        this.ctx.font = '20px Arial';
        this.ctx.textAlign = 'left';
        
        // Calcular tiempo restante (cuenta regresiva)
        const timeLeft = Math.max(0, this.maxTime - this.gameTime);
        // Calcular porcentaje de césped cortado
        const grassPercentage = ((this.grassCut / this.totalGrass) * 100).toFixed(1);
        
        // Mostrar estadísticas
        this.ctx.fillText(`Tiempo: ${Math.floor(timeLeft)}s`, 20, 35);
        this.ctx.fillText(`Puntos: ${this.score}`, 20, 65);
        this.ctx.fillText(`Césped: ${grassPercentage}%`, 20, 95);
        
        // INDICADOR DE ERRORES
        // Muestra 3 símbolos: X roja por cada error, O gris por los restantes
        this.ctx.fillStyle = 'red';
        this.ctx.font = 'bold 24px Arial';
        this.ctx.fillText('Errores:', 20, 125);
        for (let i = 0; i < this.maxErrores; i++) {
            if (i < this.errores) {
                // Mostrar X roja para errores cometidos
                this.ctx.fillStyle = 'red';
                this.ctx.fillText('X', 130 + i * 25, 125);
            } else {
                // Mostrar O gris para errores disponibles
                this.ctx.fillStyle = 'rgba(255, 255, 255, 0.3)';
                this.ctx.fillText('O', 130 + i * 25, 125);
            }
        }
    }

    /**
     * Muestra la pantalla de fin de juego (modal)
     * Calcula si el jugador ganó o perdió
     * Guarda las estadísticas finales en cookies y las envía al servidor
     */
    showGameOver() {
        // Guardar estado final del juego
        this.guardarProgreso(); // Guardar en cookie del navegador
        this.enviarDatosFinales(); // Enviar a Laravel para guardar en BD

        // Determinar victoria o derrota
        const grassPercentage = ((this.grassCut / this.totalGrass) * 100).toFixed(1);
        const ganaste = this.aciertos >= this.maxAciertos || grassPercentage >= 80;
        
        // Actualizar el modal con los datos
        const modal = document.getElementById('gameOverModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalTime = document.getElementById('modalTime');
        const modalAciertos = document.getElementById('modalAciertos');
        const modalErrores = document.getElementById('modalErrores');
        const modalCesped = document.getElementById('modalCesped');
        const reasonText = document.getElementById('reasonText');

        // Actualizar título
        modalTitle.textContent = ganaste ? '¡GANASTE!' : '¡PERDISTE!';
        modalTitle.style.color = ganaste ? '#FFD700' : '#f87171';

        // Actualizar estadísticas
        modalTime.textContent = `${Math.floor(this.gameTime)}s / ${this.maxTime}s`;
        modalAciertos.textContent = `${this.aciertos}/${this.maxAciertos}`;
        modalErrores.textContent = `${this.errores}/${this.maxErrores}`;
        modalCesped.textContent = `${grassPercentage}%`;

        // Actualizar razón de victoria/derrota
        if (ganaste) {
            if (this.aciertos >= this.maxAciertos) {
                reasonText.textContent = '¡Completaste los 6 aciertos!';
            } else if (grassPercentage >= 80) {
                reasonText.textContent = '¡Cortaste el 80% del campo!';
            }
            reasonText.style.color = '#FFD700';
        } else {
            if (this.errores >= this.maxErrores) {
                reasonText.textContent = 'Cometiste 3 errores';
            } else if (this.gameTime >= this.maxTime) {
                reasonText.textContent = 'Se acabó el tiempo';
            }
            reasonText.style.color = '#f87171';
        }

        // Mostrar el modal
        modal.style.display = 'flex';
    }

    /**
     * Guarda el progreso actual en una cookie
     * Utiliza el dataManager para la persistencia
     */
    guardarProgreso() {
        const estado = {
            tiempo: Math.floor(this.gameTime),
            puntos: this.score,
            aciertos: this.aciertos,
            errores: this.errores,
            ayuda: this.ayuda
        };
        this.dataManager.guardarCookie(estado);
    }

    /**
     * Envía los datos finales al servidor
     * Utiliza el dataManager para la comunicación con Laravel
     */
    enviarDatosFinales() {
        const datosJuego = {
            tiempo: Math.floor(this.gameTime),
            puntos: this.score,
            aciertos: this.aciertos,
            errores: this.errores,
            ayuda: this.ayuda
        };
        this.dataManager.enviarDatosAlServidor(datosJuego);
    }

    /**
     * Bucle principal del juego (Game Loop)
     * Se ejecuta continuamente mientras el juego está activo
     * Actualiza la lógica y redibuja los gráficos en cada frame (~60 FPS)
     */
    gameLoop() {
        this.update(); // Actualizar estado del juego (física, colisiones, etc.)
        this.draw();   // Renderizar gráficos en el canvas

        // Continuar el bucle si el juego está corriendo
        if (this.gameRunning) {
            requestAnimationFrame(() => this.gameLoop()); // Llamar al siguiente frame
        }
    }
}
