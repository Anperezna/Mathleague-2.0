// ==========================================
// JUEGO CORTACÉSPED - Versión Educativa DAW
// ==========================================
// 
// Este juego es un ejemplo didáctico para alumnos de DAW
// Demuestra conceptos de programación web:
// - Canvas API para gráficos
// - Programación orientada a objetos (POO)
// - Game loop (bucle de juego)
// - Detección de colisiones
// - Comunicación con servidor (AJAX)
// ==========================================

// Variable global para acceder al juego desde cualquier parte
let gameInstance = null;

// CLASE PRINCIPAL DEL JUEGO
class CortacespedGame {
    
    // CONSTRUCTOR - Se ejecuta al crear el juego con "new CortacespedGame()"
    constructor() {
        
        // ========== 1. CONFIGURAR EL CANVAS (LIENZO) ==========
        // El canvas es donde dibujamos el juego
        this.canvas = document.createElement('canvas'); // Crear elemento canvas
        this.ctx = this.canvas.getContext('2d'); // Obtener contexto 2D para dibujar
        
        // Añadir canvas al contenedor HTML
        const container = document.getElementById('canvasContainer');
        container.appendChild(this.canvas);
        
        // Ajustar tamaño del canvas al contenedor
        this.canvas.width = container.clientWidth;
        this.canvas.height = container.clientHeight;

        // ========== 2. VARIABLES DEL JUEGO ==========
        // Tiempo
        this.tiempoTranscurrido = 0;     // Segundos jugados
        this.tiempoMaximo = 60;          // Tiempo límite (1 minuto)
        
        // Estadísticas
        this.aciertos = 0;               // Respuestas correctas
        this.errores = 0;                // Respuestas incorrectas
        this.maxAciertos = 6;            // Aciertos para ganar
        this.maxErrores = 3;             // Errores permitidos
        this.puntuacion = 0;             // Puntos totales
        
        // Estado del juego
        this.juegoActivo = false;        // ¿Está el juego corriendo?

        // ========== 3. IMÁGENES ==========
        // Cargar imagen de fondo (campo de fútbol)
        this.imagenFondo = new Image();
        this.imagenFondo.src = '/img/Campo_MathMatch.png';
        
        // Cargar imagen del personaje (Paco con cortacésped)
        this.imagenPaco = new Image();
        this.imagenPaco.src = '/img/pacoderecho.png';
        
        // Cargar imagen del bidón
        this.imagenBidon = new Image();
        this.imagenBidon.src = '/img/bidongasolina.png';

        // ========== 4. PERSONAJE (PACO) ==========
        // Objeto que representa al jugador
        this.paco = {
            x: this.canvas.width / 2,    // Posición X (horizontal)
            y: this.canvas.height - 200, // Posición Y (vertical)
            ancho: 150,                  // Ancho del personaje
            alto: 150,                   // Alto del personaje
            velocidad: 5                 // Píxeles que se mueve por frame
        };

        // ========== 5. PREGUNTAS MATEMÁTICAS ==========
        this.preguntaActual = this.generarPregunta();

        // ========== 6. BIDONES (OBJETOS QUE CAEN) ==========
        this.bidones = [];              // Array de bidones en pantalla
        this.ultimoBidonCreado = 0;     // Timestamp del último bidón

        // ========== 7. CONTROLES DE TECLADO ==========
        // Objeto que guarda qué teclas están presionadas
        this.teclas = {};
        
        // Escuchar cuando se presiona una tecla
        window.addEventListener('keydown', (evento) => {
            this.teclas[evento.code] = true;
        });
        
        // Escuchar cuando se suelta una tecla
        window.addEventListener('keyup', (evento) => {
            this.teclas[evento.code] = false;
        });

        // ========== 8. TIEMPO ==========
        this.ultimoTiempo = Date.now(); // Para calcular delta time
    }



    // ========== MÉTODO 2: GENERAR PREGUNTA ==========
    // Obtiene una pregunta de la base de datos
    generarPregunta() {
        if (window.preguntas && window.preguntas.length > 0) {
            // Obtener una pregunta aleatoria de la base de datos
            let idx = Math.floor(Math.random() * window.preguntas.length);
            this.preguntaActual = window.preguntas[idx];
            
            // Obtener las opciones de la pregunta
            let opciones = [];
            let respuestaCorrecta = null;
            
            if (this.preguntaActual.opciones && this.preguntaActual.opciones.length > 0) {
                this.preguntaActual.opciones.forEach(op => {
                    // Agregar las 4 opciones
                    [op.opcion1, op.opcion2, op.opcion3, op.opcion4].forEach((valor, index) => {
                        opciones.push({
                            texto: valor,
                            esCorrecta: op.esCorrecta === valor
                        });
                        if (op.esCorrecta === valor) {
                            respuestaCorrecta = parseInt(valor);
                        }
                    });
                });
            }
            
            return {
                texto: this.preguntaActual.enunciado,
                respuesta: respuestaCorrecta,
                opciones: opciones
            };
        } else {
            // Error: No se pudieron cargar las preguntas de la base de datos
            return {
                texto: 'Error: No se ha leído la base de datos',
                respuesta: 0,
                opciones: []
            };
        }
    }



    // ========== MÉTODO 3: CREAR BIDÓN ==========
    // Genera un bidón que cae con una respuesta (correcta o incorrecta)
    crearBidon() {
        let respuesta, esCorrecto;
        
        // Si hay opciones de la pregunta, usarlas
        if (this.preguntaActual.opciones && this.preguntaActual.opciones.length > 0) {
            // Elegir una opción aleatoria
            const opcionAleatoria = this.preguntaActual.opciones[Math.floor(Math.random() * this.preguntaActual.opciones.length)];
            respuesta = parseInt(opcionAleatoria.texto);
            esCorrecto = opcionAleatoria.esCorrecta;
        } else {
            // Fallback: 50% de probabilidad de que sea correcto
            esCorrecto = Math.random() > 0.5;
            respuesta = esCorrecto 
                ? this.preguntaActual.respuesta 
                : Math.floor(Math.random() * 20);
        }

        // Añadir bidón al array
        this.bidones.push({
            x: Math.random() * (this.canvas.width - 70), // Posición X aleatoria
            y: -70,                                       // Empieza arriba (fuera del canvas)
            ancho: 70,
            alto: 70,
            velocidad: 2,                                 // Velocidad de caída
            respuesta: respuesta,
            esCorrecto: esCorrecto
        });
    }

    // ========== MÉTODO 4: DETECTAR COLISIÓN ==========
    // Verifica si dos rectángulos se están tocando usando getBoundingClientRect
    // Similar al método siColisiona() de mathbus.js
    hayColision(rectangulo1, rectangulo2) {
        // Crear objetos similares a getBoundingClientRect para la comparación
        const a = {
            left: rectangulo1.x,
            right: rectangulo1.x + rectangulo1.ancho,
            top: rectangulo1.y,
            bottom: rectangulo1.y + rectangulo1.alto
        };
        
        const b = {
            left: rectangulo2.x,
            right: rectangulo2.x + rectangulo2.ancho,
            top: rectangulo2.y,
            bottom: rectangulo2.y + rectangulo2.alto
        };
        
        // Lógica de detección igual que en mathbus
        return !(
            a.right < b.left ||
            a.left > b.right ||
            a.bottom < b.top ||
            a.top > b.bottom
        );
    }

    // ========== MÉTODO 5: ACTUALIZAR (UPDATE) ==========
    // Este método se ejecuta 60 veces por segundo (60 FPS)
    // Actualiza la lógica del juego: movimiento, colisiones, etc.
    actualizar() {
        // Si el juego no está activo, no hacer nada
        if (!this.juegoActivo) return;

        // Calcular tiempo transcurrido (Delta Time)
        const ahora = Date.now();
        const deltaTime = (ahora - this.ultimoTiempo) / 1000; // Convertir a segundos
        this.ultimoTiempo = ahora;
        this.tiempoTranscurrido += deltaTime;

        // === CONDICIONES DE FIN DE JUEGO ===
        // Victoria: 6 aciertos
        // Derrota: 3 errores O tiempo agotado
        if (this.aciertos >= this.maxAciertos || 
            this.errores >= this.maxErrores || 
            this.tiempoTranscurrido >= this.tiempoMaximo) {
            this.finalizarJuego();
            return;
        }

        // === MOVIMIENTO DEL PERSONAJE ===
        // Verificar qué teclas están presionadas y mover a Paco
        // También verificamos límites del canvas para no salir
        
        if (this.teclas['ArrowLeft'] && this.paco.x > 0) {
            this.paco.x -= this.paco.velocidad; // Mover izquierda
        }
        if (this.teclas['ArrowRight'] && this.paco.x < this.canvas.width - this.paco.ancho) {
            this.paco.x += this.paco.velocidad; // Mover derecha
        }
        if (this.teclas['ArrowUp'] && this.paco.y > 0) {
            this.paco.y -= this.paco.velocidad; // Mover arriba
        }
        if (this.teclas['ArrowDown'] && this.paco.y < this.canvas.height - this.paco.alto) {
            this.paco.y += this.paco.velocidad; // Mover abajo
        }

        // === CREAR BIDONES ===
        // Crear un nuevo bidón cada 2 segundos (2000 milisegundos)
        if (ahora - this.ultimoBidonCreado > 2000) {
            this.crearBidon();
            this.ultimoBidonCreado = ahora;
        }

        // === ACTUALIZAR BIDONES ===
        // Mover bidones hacia abajo y verificar colisiones
        this.bidones = this.bidones.filter(bidon => {
            // Mover bidón hacia abajo
            bidon.y += bidon.velocidad;

            // Si el bidón sale por abajo, eliminarlo
            if (bidon.y > this.canvas.height) {
                return false; // filter lo elimina del array
            }

            // Verificar colisión con Paco
            if (this.hayColision(this.paco, bidon)) {
                if (bidon.esCorrecto) {
                    // ¡Respuesta correcta!
                    this.aciertos++;
                    this.puntuacion += 10;
                    this.preguntaActual = this.generarPregunta(); // Nueva pregunta
                } else {
                    // Respuesta incorrecta
                    this.errores++;
                }
                return false; // Eliminar bidón después de colisión
            }

            return true; // Mantener bidón en el array
        });
    }

    // ========== MÉTODO 6: DIBUJAR (DRAW) ==========
    // Este método dibuja todos los elementos visuales del juego
    // También se ejecuta 60 veces por segundo
    dibujar() {
        // === 1. DIBUJAR FONDO (CAMPO DE FÚTBOL) ===
        if (this.imagenFondo.complete) {
            this.ctx.drawImage(this.imagenFondo, 0, 0, this.canvas.width, this.canvas.height);
        } else {
            // Si la imagen no ha cargado, mostrar verde
            this.ctx.fillStyle = '#90EE90';
            this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);
        }

        // === 2. DIBUJAR PERSONAJE (PACO CON CORTACÉSPED) ===
        if (this.imagenPaco.complete) {
            this.ctx.drawImage(this.imagenPaco, this.paco.x, this.paco.y, this.paco.ancho, this.paco.alto);
        } else {
            // Si la imagen no ha cargado, mostrar rectángulo naranja
            this.ctx.fillStyle = '#FF4500';
            this.ctx.fillRect(this.paco.x, this.paco.y, this.paco.ancho, this.paco.alto);
        }

        // === 3. DIBUJAR BIDONES ===
        this.bidones.forEach(bidon => {
            // Dibujar imagen del bidón
            if (this.imagenBidon.complete) {
                this.ctx.drawImage(this.imagenBidon, bidon.x, bidon.y, bidon.ancho, bidon.alto);
            } else {
                // Si la imagen no ha cargado, dibujar rectángulo
                this.ctx.fillStyle = bidon.esCorrecto ? '#FFD700' : '#808080';
                this.ctx.fillRect(bidon.x, bidon.y, bidon.ancho, bidon.alto);
            }
            
            // Dibujar número en el bidón
            this.ctx.fillStyle = '#FFF'; // Blanco para que se vea sobre el bidón
            this.ctx.font = 'bold 24px Arial';
            this.ctx.textAlign = 'center';
            this.ctx.strokeStyle = '#000'; // Borde negro
            this.ctx.lineWidth = 3;
            this.ctx.strokeText(bidon.respuesta, bidon.x + 30, bidon.y + 38);
            this.ctx.fillText(bidon.respuesta, bidon.x + 30, bidon.y + 38);
        });

        // === 4. DIBUJAR INTERFAZ (HUD) ===
        this.dibujarInterfaz();
    }

    // ========== MÉTODO 7: DIBUJAR INTERFAZ (HUD) ==========
    // HUD = Heads-Up Display (información en pantalla)
    // Muestra la pregunta actual y las estadísticas del jugador
    dibujarInterfaz() {
        // === 1. CALCULAR VALORES ===
        // Tiempo restante (nunca puede ser negativo)
        const tiempoRestante = Math.max(0, this.tiempoMaximo - this.tiempoTranscurrido);

        // === 2. DIBUJAR FONDO DEL HUD (PANEL NEGRO) ===
        this.ctx.fillStyle = 'rgba(0, 0, 0, 0.7)'; // Negro semitransparente
        this.ctx.fillRect(10, 10, 250, 120);

        // === 3. DIBUJAR TEXTO DE ESTADÍSTICAS ===
        this.ctx.fillStyle = '#FFF'; // Blanco
        this.ctx.font = '18px Arial';
        this.ctx.textAlign = 'left';
        this.ctx.fillText(`⏱️ Tiempo: ${Math.floor(tiempoRestante)}s`, 20, 35);
        this.ctx.fillText(`✅ Aciertos: ${this.aciertos}/${this.maxAciertos}`, 20, 65);
        this.ctx.fillText(`❌ Errores: ${this.errores}/${this.maxErrores}`, 20, 95);

        // === 4. DIBUJAR PREGUNTA ACTUAL (CENTRO SUPERIOR) ===
        // Texto de la pregunta con sombra para mejor visibilidad
        this.ctx.fillStyle = '#FFF'; // Blanco
        this.ctx.font = 'bold 28px Arial';
        this.ctx.textAlign = 'center';
        this.ctx.strokeStyle = '#000'; // Borde negro
        this.ctx.lineWidth = 4;
        this.ctx.strokeText(this.preguntaActual.texto, this.canvas.width / 2, 40);
        this.ctx.fillText(this.preguntaActual.texto, this.canvas.width / 2, 40);
    }

    // ========== MÉTODO 8: FINALIZAR JUEGO (GAME OVER) ==========
    // Se ejecuta cuando el jugador gana o pierde
    // Muestra el resultado y guarda la sesión en la base de datos
    finalizarJuego() {
        // === 1. DETENER EL JUEGO ===
        this.juegoActivo = false;
        
        // === 2. CALCULAR RESULTADO ===
        // Condición de victoria: 6 aciertos
        const ganaste = this.aciertos >= this.maxAciertos;

        // === 3. GUARDAR EN BASE DE DATOS ===
        this.guardarEnServidor();

        // === 4. ACTUALIZAR TÍTULO DEL MODAL ===
        document.getElementById('modal-title').textContent = ganaste ? '¡GANASTE! 🎉' : '¡Perdiste! 😔';
        document.getElementById('modal-title').className = ganaste ? 'text-3xl font-bold mb-4 text-green-600' : 'text-3xl font-bold mb-4 text-red-600';
        
        // === 5. MOSTRAR ESTADÍSTICAS FINALES ===
        document.getElementById('final-aciertos').textContent = `${this.aciertos}/${this.maxAciertos}`;
        document.getElementById('final-tiempo').textContent = `${Math.floor(this.tiempoTranscurrido)}s`;
        document.getElementById('final-errores').textContent = `${this.errores}/${this.maxErrores}`;

        // === 6. MOSTRAR RAZÓN DE VICTORIA/DERROTA ===
        let razon = '';
        if (ganaste) {
            razon = '¡Completaste 6 aciertos!';
        } else {
            razon = this.errores >= this.maxErrores ? 'Cometiste 3 errores' : 'Se acabó el tiempo';
        }
        document.getElementById('game-over-reason').textContent = razon;
        document.getElementById('game-over-reason').className = ganaste ? 'text-xl text-green-600 mb-4' : 'text-xl text-red-600 mb-4';

        // === 7. MOSTRAR MODAL ===
        document.getElementById('game-over-modal').classList.remove('hidden');
        document.getElementById('game-over-modal').classList.add('flex');
    }

    // ========== MÉTODO 9: GUARDAR EN SERVIDOR ==========
    // Envía los resultados del juego al servidor (Laravel)
    // Usa AJAX (fetch API) para comunicarse con la base de datos
    guardarEnServidor() {
        // === 1. OBTENER TOKEN DE SEGURIDAD ===
        // Laravel requiere un CSRF token para proteger contra ataques
        const tokenCSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        
        // === 2. ENVIAR DATOS AL SERVIDOR ===
        // fetch() es la forma moderna de hacer peticiones AJAX
        fetch(window.guardarSesionUrl, {
            method: 'POST', // POST porque estamos creando un registro
            headers: {
                'Content-Type': 'application/json', // Enviamos JSON
                'X-CSRF-TOKEN': tokenCSRF // Token de seguridad de Laravel
            },
            body: JSON.stringify({ // Convertir objeto a texto JSON
                id_juego: 2, // ID del juego "Cortacésped"
                tiempo: Math.floor(this.tiempoTranscurrido),
                puntos: this.puntuacion,
                aciertos: this.aciertos,
                errores: this.errores
            })
        })
        // === 3. PROCESAR RESPUESTA ===
        .then(respuesta => respuesta.json()) // Convertir respuesta a JSON
        .then(datos => console.log('Sesión guardada:', datos))
        .catch(error => console.error('Error al guardar:', error));
    }

    // ========== MÉTODO 10: INICIAR JUEGO ==========
    // Se ejecuta cuando el jugador hace clic en "Jugar"
    iniciarJuego() {
        this.juegoActivo = true; // Activar el juego
        this.buclePrincipal(); // Iniciar el bucle de actualización/dibujado
    }

    // ========== MÉTODO 11: BUCLE PRINCIPAL (GAME LOOP) ==========
    // Este es el "corazón" del juego
    // Se ejecuta 60 veces por segundo gracias a requestAnimationFrame
    buclePrincipal() {
        // === 1. ACTUALIZAR LÓGICA ===
        this.actualizar(); // Movimiento, colisiones, etc.
        
        // === 2. DIBUJAR GRÁFICOS ===
        this.dibujar(); // Pintar en el canvas

        // === 3. REPETIR SI EL JUEGO SIGUE ACTIVO ===
        if (this.juegoActivo) {
            // requestAnimationFrame es mejor que setInterval
            // Porque se sincroniza con la pantalla (60 FPS)
            requestAnimationFrame(() => this.buclePrincipal());
        }
    }
}
/*

CONCEPTOS IMPORTANTES:
1. Game Loop (bucle del juego): actualizar() + dibujar() en bucle
2. Delta Time: Tiempo entre frames para movimiento suave
3. Collision Detection (AABB): Detectar si dos rectángulos se tocan
4. Array de objetos: bidones[]
5. Eventos de teclado: keydown, keyup
6. Canvas: fillRect(), fillText(), clearRect()
7. RequestAnimationFrame: Ejecutar código 60 veces por segundo
*/
