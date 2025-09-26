/**
 * Ejemplo de uso de la nueva API de modelos con caché optimizado
 * Este archivo muestra cómo consumir la nueva función AJAX desde el frontend
 */

class ModelsAPI {
    constructor() {
        this.ajaxUrl = livehdcams_ajax.ajax_url; // Asume que tienes wp_localize_script configurado
        this.modelsSeen = []; // Array de usernames de modelos ya vistas
        this.currentPage = 1;
        this.isLoading = false;
    }

    /**
     * Obtiene modelos con filtros y caché optimizado
     * @param {Object} params - Parámetros de filtro
     * @param {string} params.tag - Tag/categoría (ej: 'girls', 'couples', 'men', 'trans')
     * @param {string} params.gender - Género específico
     * @param {string} params.age - Rango de edad
     * @param {string} params.country - País
     * @param {string} params.language - Idioma
     * @param {string} params.sort - Ordenamiento
     * @param {number} params.limitBlock - Número de modelos por página (default: 36)
     * @param {number} params.page - Página a obtener (default: 1)
     * @returns {Promise} Promesa con los datos de modelos
     */
    async getModels(params = {}) {
        if (this.isLoading) {
            console.warn('Ya hay una consulta en progreso');
            return;
        }

        this.isLoading = true;

        try {
            const formData = new FormData();
            formData.append('action', 'erp_livehdcams_ajax');
            formData.append('operacion', 'get_models_cached');
            
            // Parámetros de filtro
            if (params.tag) formData.append('tag', params.tag);
            if (params.gender) formData.append('gender', params.gender);
            if (params.age) formData.append('age', params.age);
            if (params.country) formData.append('country', params.country);
            if (params.language) formData.append('language', params.language);
            if (params.sort) formData.append('sort', params.sort);
            
            // Parámetros de paginación
            formData.append('limitBlock', params.limitBlock || 36);
            formData.append('page', params.page || this.currentPage);
            
            // Modelos ya vistas (para filtrar)
            if (this.modelsSeen.length > 0) {
                this.modelsSeen.forEach(username => {
                    formData.append('modelsSeen[]', username);
                });
            }

            const response = await fetch(this.ajaxUrl, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                console.log('Modelos obtenidos:', data.data);
                return data.data;
            } else {
                throw new Error(data.data || 'Error al obtener modelos');
            }

        } catch (error) {
            console.error('Error en getModels:', error);
            throw error;
        } finally {
            this.isLoading = false;
        }
    }

    /**
     * Marca modelos como vistas para filtrarlas en próximas consultas
     * @param {Array} usernames - Array de usernames de modelos vistas
     */
    markModelsAsSeen(usernames) {
        if (Array.isArray(usernames)) {
            this.modelsSeen = [...new Set([...this.modelsSeen, ...usernames])];
        } else if (typeof usernames === 'string') {
            this.modelsSeen = [...new Set([...this.modelsSeen, usernames])];
        }
        console.log('Modelos marcadas como vistas:', this.modelsSeen.length);
    }

    /**
     * Limpia la lista de modelos vistas
     */
    clearSeenModels() {
        this.modelsSeen = [];
        this.currentPage = 1;
        console.log('Lista de modelos vistas limpiada');
    }

    /**
     * Obtiene la siguiente página de modelos
     * @param {Object} params - Parámetros de filtro
     * @returns {Promise} Promesa con los datos de modelos
     */
    async getNextPage(params = {}) {
        this.currentPage++;
        return this.getModels({ ...params, page: this.currentPage });
    }

    /**
     * Resetea la paginación
     */
    resetPagination() {
        this.currentPage = 1;
    }
}

// Ejemplo de uso
document.addEventListener('DOMContentLoaded', function() {
    const modelsAPI = new ModelsAPI();

    // Ejemplo 1: Obtener modelos de la categoría "girls"
    async function loadGirlsModels() {
        try {
            const result = await modelsAPI.getModels({
                tag: 'girls',
                limitBlock: 36,
                sort: 'popular'
            });

            console.log('Modelos obtenidas:', result.models);
            console.log('Total disponibles:', result.total);
            console.log('¿Hay más páginas?', result.has_more);

            // Renderizar modelos en el DOM
            renderModels(result.models);

            // Marcar estas modelos como vistas
            const usernames = result.models.map(model => model.username);
            modelsAPI.markModelsAsSeen(usernames);

        } catch (error) {
            console.error('Error cargando modelos:', error);
        }
    }

    // Ejemplo 2: Cargar más modelos (paginación)
    async function loadMoreModels() {
        try {
            const result = await modelsAPI.getNextPage({
                tag: 'girls',
                limitBlock: 36
            });

            // Agregar nuevos modelos al DOM existente
            appendModels(result.models);

            // Marcar como vistas
            const usernames = result.models.map(model => model.username);
            modelsAPI.markModelsAsSeen(usernames);

        } catch (error) {
            console.error('Error cargando más modelos:', error);
        }
    }

    // Ejemplo 3: Filtrar por múltiples criterios
    async function loadFilteredModels() {
        try {
            // Limpiar modelos vistas para nueva búsqueda
            modelsAPI.clearSeenModels();

            const result = await modelsAPI.getModels({
                tag: 'couples',
                age: '18-25',
                country: 'US',
                language: 'en',
                sort: 'newest',
                limitBlock: 24
            });

            renderModels(result.models);

        } catch (error) {
            console.error('Error con filtros:', error);
        }
    }

    // Funciones auxiliares para renderizado (implementar según tu UI)
    function renderModels(models) {
        const container = document.getElementById('models-container');
        if (!container) return;

        container.innerHTML = ''; // Limpiar contenido existente
        
        models.forEach(model => {
            const modelElement = createModelElement(model);
            container.appendChild(modelElement);
        });
    }

    function appendModels(models) {
        const container = document.getElementById('models-container');
        if (!container) return;

        models.forEach(model => {
            const modelElement = createModelElement(model);
            container.appendChild(modelElement);
        });
    }

    function createModelElement(model) {
        const div = document.createElement('div');
        div.className = 'model-card';
        div.innerHTML = `
            <h3>${model.display_name || model.username}</h3>
            <p>Edad: ${model.age || 'N/A'}</p>
            <p>País: ${model.country || 'N/A'}</p>
            <p>Idiomas: ${model.languages_names || 'N/A'}</p>
        `;
        return div;
    }

    // Event listeners de ejemplo
    document.getElementById('load-girls')?.addEventListener('click', loadGirlsModels);
    document.getElementById('load-more')?.addEventListener('click', loadMoreModels);
    document.getElementById('load-filtered')?.addEventListener('click', loadFilteredModels);
});