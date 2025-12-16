// ====================================
// GESTIÓN DE DATOS - CORTACÉSPED
// Maneja cookies, servidor y preguntas
// ====================================

/**
 * Clase para gestionar todos los datos del juego Cortacésped
 * Responsable de: preguntas de BD, cookies del navegador, y comunicación con servidor
 */
class CortacespedDataManager {
    constructor() {
        // Cargar preguntas inyectadas desde Laravel (tabla preguntas con id_juego=2)
        this.preguntasDB = window.preguntasDB || [];
        this.preguntaIndex = 0; // Índice de la pregunta actual
        this.preguntasUsadas = []; // Array para evitar repetir preguntas
    }

    /**
     * Genera una nueva operación matemática para mostrar al jugador
     * Primero intenta usar preguntas de la base de datos
     * Si no hay disponibles, genera operaciones aleatorias como respaldo
     * @returns {Object} Objeto con text (enunciado), answer (respuesta correcta) y opciones (array de respuestas posibles)
     */
    generarOperacion() {
        // FALLBACK: Si no hay preguntas de BD, generar aleatoriamente
        if (!this.preguntasDB || this.preguntasDB.length === 0) {
            const num1 = Math.floor(Math.random() * 20) + 1;
            const num2 = Math.floor(Math.random() * 20) + 1;
            const operations = ['+', '-'];
            const op = operations[Math.floor(Math.random() * operations.length)];

            let result;
            if (op === '+') {
                result = num1 + num2;
            } else {
                result = Math.max(0, num1 - num2);
            }

            return {
                text: `${num1} ${op} ${num2} = ?`,
                answer: result,
                opciones: [result]
            };
        }

        // SISTEMA DE PREGUNTAS DE BASE DE DATOS
        // Resetear lista si ya se usaron todas las preguntas
        if (this.preguntasUsadas.length >= this.preguntasDB.length) {
            this.preguntasUsadas = []; // Permitir reciclar preguntas
        }

        // Seleccionar una pregunta aleatoria que no se haya usado aún
        let pregunta;
        do {
            this.preguntaIndex = Math.floor(Math.random() * this.preguntasDB.length);
            pregunta = this.preguntasDB[this.preguntaIndex];
        } while (this.preguntasUsadas.includes(this.preguntaIndex));

        // Marcar pregunta como usada
        this.preguntasUsadas.push(this.preguntaIndex);

        // Extraer las 4 opciones de respuesta de la pregunta
        // Las opciones vienen de la tabla 'opciones' de la BD
        const opciones = pregunta.opciones || [];
        let opcionesArray = [];
        let respuestaCorrecta = null;

        if (opciones.length > 0) {
            const opcion = opciones[0]; // Cada pregunta tiene 1 registro de opciones
            opcionesArray = [
                opcion.opcion1,
                opcion.opcion2,
                opcion.opcion3,
                opcion.opcion4
            ];
            respuestaCorrecta = opcion.esCorrecta; // La respuesta correcta (coincide con una de las opciones)
        }

        return {
            text: pregunta.enunciado,
            answer: respuestaCorrecta,
            opciones: opcionesArray
        };
    }

    /**
     * Guarda el estado actual del juego en una cookie del navegador
     * La cookie expira después de 1 día
     * Se utiliza para persistencia local del progreso del jugador
     * @param {Object} estado - Objeto con tiempo, puntos, aciertos, errores, ayuda
     */
    guardarCookie(estado) {
        // Configurar expiración de 1 día
        const fecha = new Date();
        fecha.setTime(fecha.getTime() + 1 * 24 * 60 * 60 * 1000); // 1 día en milisegundos
        // Guardar cookie con el estado serializado en JSON
        document.cookie = "cortacesped=" + JSON.stringify(estado) + ";expires=" + fecha.toUTCString() + ";path=/";
    }

    /**
     * Lee el estado guardado del juego desde la cookie del navegador
     * @returns {Object|null} Objeto con el estado guardado o null si no existe la cookie
     */
    leerCookie() {
        const nombreCookie = "cortacesped=";
        const contenido = document.cookie.split(';'); // Separar todas las cookies
        
        // Buscar la cookie específica del juego cortacesped
        for (let i = 0; i < contenido.length; i++) {
            let cookieCompleta = contenido[i].trim();
            if (cookieCompleta.indexOf(nombreCookie) === 0) {
                // Extraer y parsear el valor JSON de la cookie
                const estadoStr = cookieCompleta.substring(nombreCookie.length);
                const valorCookie = JSON.parse(estadoStr);
                return valorCookie;
            }
        }
        return null; // Cookie no encontrada
    }

    /**
     * Envía las estadísticas finales del juego al servidor Laravel
     * Los datos se guardan en la base de datos mediante el endpoint /guardar-sesion
     * El servidor determina si el juego fue completado según los aciertos
     * @param {Object} datosJuego - Objeto con tiempo, puntos, aciertos, errores, ayuda
     * @returns {Promise} Promesa con la respuesta del servidor
     */
    enviarDatosAlServidor(datosJuego) {
        // Obtener token CSRF de Laravel para seguridad
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        
        // Agregar ID del juego Cortacesped
        const datos = {
            ...datosJuego,
            id_juego: 2 // ID del juego Cortacesped en la tabla 'juegos' de la BD
        };

        // Enviar datos al controlador JuegosSesionController@guardarSesion
        return fetch('/guardar-sesion', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '' // Token de seguridad de Laravel
            },
            body: JSON.stringify(datos) // Convertir objeto a JSON
        })
        .then(response => response.json())
        .then(data => {
            console.log('Sesión guardada en BD:', data);
            // El servidor actualiza la columna 'completado' si aciertos >= 6
            return data;
        })
        .catch(error => {
            console.error('Error al guardar la sesión:', error);
            throw error;
        });
    }
}
