// ====================================
// CORTACÉSPED - ARCHIVO PRINCIPAL
// Integrador que arranca el juego
// ====================================

/**
 * ARQUITECTURA MODULAR DEL JUEGO:
 * 
 * 1. cortacesped-data.js    → Gestión de datos (cookies, servidor, preguntas)
 * 2. cortacesped-game.js    → Lógica del juego (canvas, física, renderizado)
 * 3. cortacesped.js         → Integrador (este archivo)
 * 
 * VENTAJAS DE ESTA SEPARACIÓN:
 * - Código más organizado y mantenible
 * - Responsabilidades claras (Separation of Concerns)
 * - Facilita testing y debugging
 * - Permite reutilizar módulos en otros juegos
 */

// ===== INICIALIZACIÓN DEL JUEGO =====
// Crear instancia del juego cuando se carga completamente la página
// Esto asegura que todas las imágenes y recursos estén disponibles
window.addEventListener('load', () => {
    // 1. Crear gestor de datos (maneja preguntas, cookies, servidor)
    const dataManager = new CortacespedDataManager();
    
    // 2. Crear instancia del juego pasándole el gestor de datos
    const game = new CortacespedGame(dataManager);
    
    console.log('🎮 Juego Cortacésped inicializado correctamente');
    console.log('📊 Preguntas cargadas desde BD:', dataManager.preguntasDB.length);
});
