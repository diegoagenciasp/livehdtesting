/**
 * ERP Admin Panel JavaScript
 * Funcionalidades para el panel de administración
 */

jQuery(document).ready(function($) {
    let UNIK = $("#unik").val() || window.unik;
    
    // INI Gestión de Sidebars
    if($("#crud_slidebar_container").length) {
        console.log('Inicializando gestión de sidebars');
        
        // Variables globales para sidebar
        let currentGender = 'girls';
        let availableTags = [];
        let sidebarConfig = {
            categories: [],
            tags: []
        };
        let draggedElement = null;
        let hasUnsavedChanges = false;
        let isRestoring = false;

        // Variables de Sortable
        let catsSortable = null;
        let tagsSortables = [];
        
        // Títulos por género
        const genderTitles = {
            'girls': 'Chicas',
            'males': 'Chicos',
            'couples': 'Parejas',
            'trans': 'Trans'
        };
        
        // Inicializar sidebar management
        initSidebarManagement();
        
        function initSidebarManagement() {
            // Obtener género actual de la URL o selector
            const urlParams = new URLSearchParams(window.location.search);
            currentGender = urlParams.get('gender') || $('#gender-select').val() || 'girls';
            console.log('🔧 Inicialización - currentGender:', currentGender);
            
            // Sincronizar el selector con el género actual
            $('#gender-select').val(currentGender);
            console.log('🔧 Selector sincronizado con:', currentGender);
            
            // Cargar datos iniciales
            loadAvailableTags();
            loadSidebarConfig();
            
            // Event listeners
            setupEventListeners();
            
            // Inicializar drag & drop
            // initDragAndDrop();
            initSortables();
        }
        
        function setupEventListeners() {
            // Botón de agregar categoría (modal) - Se maneja con modalsp() en setupEventListeners()
            
            // Botón de crear categoría (inline)
            $(document).on('click', '#create-category-btn', function() {
                createNewCategory();
            });
            
            // Enter en input de nueva categoría
            $(document).on('keypress', '#new-category-input', function(e) {
                if (e.key === 'Enter') {
                    createNewCategory();
                }
            });
            
            // Hacer campos de categoría editables con doble click
            $(document).on('dblclick', '.category-title-input[readonly]', function() {
                makeEditable(this);
            });
            
            // Event listener para el botón de guardar
            $(document).on('click', '#save-sidebar-btn', function() {
                saveSidebarConfiguration();
            });
            
            // Modal de categorías se maneja con modalsp() del sistema
            
            // Event listeners para acciones de categoría y tags
            // $(document).on('click', '.edit-category-btn', function() {
            //     const input = $(this).closest('.category-container').find('.category-title-input')[0];
            //     makeEditable(input);
            // });
            
            // Eliminar categoría - COMENTADO: Duplicado con línea 626
            // $(document).on('click', '.delete-category-btn', function() {
            //     const categoryContainer = $(this).closest('.category-container');
            //     const categoryName = categoryContainer.find('.category-title-input').val();
            //     
            //     if (confirm(`¿Eliminar la categoría "${categoryName}"? Los tags se moverán a "Sin categoría".`)) {
            //         // Mover tags a "Sin categoría" antes de eliminar
            //         const tags = categoryContainer.find('.tag-item');
            //         const uncategorizedContent = $('[data-category="uncategorized"]');
            //         const emptyCategory = uncategorizedContent.find('.empty-category');
            //         
            //         if (emptyCategory.length) {
            //             emptyCategory.remove();
            //         }
            //         
            //         tags.each(function() {
            //             uncategorizedContent.append(this);
            //         });
            //         
            //         // Remover la categoría de sidebarConfig
            //         const categoryId = categoryContainer.data('category-id');
            //         sidebarConfig.categories = sidebarConfig.categories.filter(cat => cat.id !== categoryId);
            //         
            //         categoryContainer.remove();
            //         showSuccessMessage('Categoría eliminada correctamente');
            //     }
            // });
            
            // Eliminar tag del sidebar - COMENTADO: Duplicado con línea 580
            // $(document).on('click', '.remove-tag-btn', function() {
            //     const tagItem = $(this).closest('.tag-item');
            //     const tagName = tagItem.find('.tag-name').text();
            //     
            //     if (confirm(`¿Eliminar "${tagName}" del sidebar?`)) {
            //         const categoryContent = tagItem.closest('.category-content');
            //         tagItem.remove();
            //         
            //         // Si no quedan tags, mostrar mensaje vacío
            //         if (categoryContent.children().length === 0) {
            //             categoryContent.html(`
            //                 <div class="empty-category">
            //                     <!--<i class="material-icons">drag_indicator</i>-->
            //                     <p>Arrastra tags aquí</p>
            //                 </div>
            //             `);
            //         }
            //         
            //         showSuccessMessage(`Tag "${tagName}" eliminado del sidebar`);
            //         
            //         // Guardar cambios en backend
            //         saveSidebarConfiguration({
            //             tagId: tagItem.data('tag-id'),
            //             action: 'remove'
            //         });
            //     }
            // });
            
            // Cambio de género
            $('#gender-select').on('change', function() {
                if (isRestoring) {
                    console.log('🔧 Ignorando cambio durante restauración');
                    return;
                }
                
                const $selector = $(this);
                const newGender = $selector.val();
                if (newGender !== currentGender) {
                    // Si hay cambios no guardados, solicitar confirmación
                    if (hasUnsavedChanges) {
                        let genderChanged = false;
                        
                        // Restaurar inmediatamente
                        $selector.val(currentGender);
                        
                        alert_confirm(
                            '¿Estás seguro de cambiar de género?<br>Se perderán todos los cambios no guardados.',
                            function() {
                                // Solo cambiar si confirma
                                console.log('🔧 Usuario confirmó cambio de género a:', newGender);
                                genderChanged = true;
                                $selector.val(newGender);
                                changeGender(newGender);

                            }
                        );
                        console.log('🔧 Modal de confirmación mostrado, selector restaurado a:', currentGender);
                        
                        // Verificar después del modal si no se cambió
                        setTimeout(function() {
                            console.log('🔧 Timeout ejecutado - genderChanged:', genderChanged);
                            if (!genderChanged) {
                                // Sincronizar con el parámetro de la URL
                                const urlParams = new URLSearchParams(window.location.search);
                                const urlGender = urlParams.get('gender') || 'girls';
                                console.log('🔧 Restaurando selector a:', urlGender);
                                isRestoring = true;
                                $selector.val(urlGender).trigger('change');
                                isRestoring = false;
                                console.log('🔧 Valor del selector después de restaurar:', $selector.val());
                                
                                // Asegurar que currentGender esté sincronizado
                                if (currentGender !== urlGender) {
                                    console.log('🔧 Actualizando currentGender de', currentGender, 'a', urlGender);
                                    currentGender = urlGender;
                                }
                                //////////INI CAMBIAR GENERO POR EL DE LA URL //////////
                                // Mapeo de valores inglés → texto en español que hay en el dropdown
                                var genderMap = {
                                    girls:   "Chicas",
                                    males:   "Chicos",
                                    couples: "Parejas",
                                    trans:   "Trans"
                                };

                                // Obtenemos el texto español correspondiente
                                var genero = genderMap[urlGender];

                                // Si existe un mapeo válido
                                if (genero) {
                                    // var $ul = $('#select-options-7ad19783-f5f0-ef45-52cb-468c432d9d66');
                                    var $ul = $('div.select-wrapper > ul.dropdown-content.select-dropdown');

                                    // Quitar selección actual
                                    $ul.find('li.selected').removeClass('selected');

                                    // Buscar el LI con el texto correcto
                                    var $li = $ul.find('li span').filter(function() {
                                        return $(this).text().trim() === genero;
                                    }).parent();

                                    // Marcar como seleccionado
                                    $li.addClass('selected');

                                    // Actualizar el <select> original
                                    $("#gender-select option").prop("selected", false); // limpiar
                                    $("#gender-select option").filter(function() {
                                        return $(this).text().trim() === genero;
                                    }).prop("selected", true);

                                    // Disparar el cambio para que WordPress/Materialize lo reconozca
                                    $('#gender-select').trigger('change');

                                    // Actualizar el input visible
                                    $('.select-dropdown').val(genero);
                                }
                                //////////FIN CAMBIAR GENERO POR EL DE LA URL//////////
                            } else {
                                console.log('🔧 Género fue cambiado, no se restaura');
                            }
                        }, 1000);
                    } else {
                        changeGender(newGender);
                    }
                }
            });
            
            function changeGender(newGender) {
                // Actualizar URL sin recargar página
                const url = new URL(window.location);
                url.searchParams.set('gender', newGender);
                window.history.pushState({}, '', url);
                
                currentGender = newGender;
                
                // Actualizar título con efecto de parpadeo
                const titleElement = $('#current-gender-title');
                titleElement.fadeOut(200, function() {
                    $(this).text(genderTitles[currentGender]).fadeIn(200);
                });
                
                // Efecto de parpadeo en el contenedor del sidebar
                $('#crud_slidebar_container').addClass('sidebar-updating');
                toggleSidebarSpinner(true);   // 👈 mostrar spinner de carga
                
                // Limpiar datos no guardados antes de cargar nuevos datos
                clearUnsavedChanges();
                hasUnsavedChanges = false;
                
                // Recargar tags disponibles y configuración del sidebar
                loadAvailableTags();
                loadSidebarConfig();
                
                // Remover efecto después de cargar
                setTimeout(() => {
                    $('#crud_slidebar_container').removeClass('sidebar-updating');
                    toggleSidebarSpinner(false);              // ⟵ ocultar spinner
                    if ($('#sidebar-preview').hasClass('show')) reloadSidebarPreview();
                }, 1000);
            }
            
            // Búsqueda de tags
            $('#tag-search').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                filterAvailableTags(searchTerm);
            });
            
            // Agregar categoría
            $('#add-category-btn').on('click', function() {
                showAddCategoryModal();
            });
            
            // Guardar cambios - ELIMINADO: event listener duplicado
            // $('#save-sidebar-btn').on('click', function() {
            //     saveSidebarConfig();
            // });
            
            // Toggle vista previa
            $('#toggle-preview').on('click', function() {
                // $('#sidebar-preview').toggleClass('show');
                // updatePreview();
                const $p = $('#sidebar-preview');
                $p.toggleClass('show');
                if ($p.hasClass('show')) {
                    reloadSidebarPreview();   // ← carga la web real en iframe
                } else {
                    $p.empty();               // libera el iframe al cerrar
                }
            });
            
            // Confirmación antes de salir si hay cambios no guardados
            $(window).on('beforeunload', function(e) {
                if (hasUnsavedChanges) {
                    const message = 'Tienes cambios no guardados. ¿Estás seguro de que quieres salir?';
                    e.returnValue = message;
                    return message;
                }
            });
        }
        
        function loadAvailableTags() {
            $('#available-tags').html('<div class="loading-spinner"><i class="material-icons spinning">refresh</i>Cargando tags...</div>');
            
            SendAjax("sidebar", 6, {
                gender: currentGender
            },[]).then(function(response) {
                if (response.tags) {
                    availableTags = response.tags || [];
                    renderAvailableTags();
                } else {
                    showError('Error al cargar tags: ' + (response.message || 'Error desconocido'));
                }
            }).catch(function(error) {
                console.error('Error loading tags:', error);
                showError('Error de conexión al cargar tags');
            });
        }
        
        function renderAvailableTags(filteredTags = null) {
            const tagsToRender = filteredTags || availableTags;
            const container = $('#available-tags');
            
            if (tagsToRender.length === 0) {
                container.html('<div class="empty-tags"><p>No hay tags disponibles</p></div>');
                return;
            }
            
            let html = '';
            tagsToRender.forEach(tag => {
                html += `
                    <div class="available-tag" data-tag-id="${tag.id}" data-tag-name="${tag.name}" draggable="true">
                        <span class="tag-name">${tag.name}</span>
                        <!--<i class="material-icons drag-handle">drag_indicator</i>-->
                    </div>
                `;
            });
            
            container.html(html);
        }
        
        function filterAvailableTags(searchTerm) {
            if (!searchTerm) {
                renderAvailableTags();
                return;
            }
            
            const filtered = availableTags.filter(tag => 
                tag.name.toLowerCase().includes(searchTerm)
            );
            renderAvailableTags(filtered);
        }
        function normalizeSidebarPayload(resp) {
            const raw = resp && resp.data ? resp.data : {};
            let categories = raw.categories ?? [];
            let tags = Array.isArray(raw.tags) ? raw.tags : [];

            // Si categories viene como objeto (ej. {0:{}, 1:{}, "":{tags:[...]}})
            if (!Array.isArray(categories) && categories && typeof categories === 'object') {
                // Convertir a array manteniendo la categoría sin título si existe
                const categoryArray = [];
                
                // Primero agregar la categoría sin título si existe (índice 0 o vacío)
                if (Object.prototype.hasOwnProperty.call(categories, '0') && categories['0']) {
                    categoryArray.push(categories['0']);
                } else if (Object.prototype.hasOwnProperty.call(categories, '') && categories['']) {
                    categoryArray.push(categories['']);
                }
                
                // Luego agregar el resto de categorías
                Object.keys(categories)
                    .filter(k => k !== '' && k !== '0' && categories[k])
                    .forEach(k => categoryArray.push(categories[k]));
                
                categories = categoryArray;
            }

            // Blindajes
            if (!Array.isArray(categories)) categories = [];
            if (!Array.isArray(tags)) tags = [];

            return { categories, tags };
        }

        function loadSidebarConfig() {
            SendAjax("sidebar", 7, {
                gender: currentGender
            }).then(function(response) {
                // log para inspección rápida en Network
                console.log('AJAX(7) payload bruto:', response);
                if (response.r==true) {
                    // sidebarConfig = response.data || { categories: [], tags: [] };
                    // sidebarConfig = response.data || { categories: [] };
                    const { categories, tags } = normalizeSidebarPayload(response);
                    sidebarConfig = { categories, tags };
                    
                    // Agregar categoría especial "ALL TAGS" al final
                    addSpecialTagsCategory();
                    
                    renderSidebarConfig();
                    updateTagCount();
                } else {
                    console.warn('No hay configuración guardada para este género');
                    sidebarConfig = { categories: [], tags: [] };
                    // sidebarConfig = { categories: [] };
                    
                    // Agregar categoría especial "ALL TAGS" al final
                    addSpecialTagsCategory();
                    
                    renderSidebarConfig();
                }
            }).catch(function(error) {
                console.error('Error loading sidebar config:', error);
                sidebarConfig = { categories: [], tags: [] };
                // sidebarConfig = { categories: [] };
                
                // Agregar categoría especial "ALL TAGS" al final
                addSpecialTagsCategory();
                
                renderSidebarConfig();
            });
        }
        
        // Función para agregar la categoría especial "ALL TAGS"
        function addSpecialTagsCategory() {
            // Verificar si ya existe la categoría especial
            const specialCategoryExists = sidebarConfig.categories.some(category => 
                category.id === 'special-tags' || 
                (category.tags && category.tags.some(tag => tag.id === 0 && tag.name === 'tags'))
            );
            
            if (!specialCategoryExists) {
                // Crear la categoría especial con el tag especial
                const specialCategory = {
                    id: 'special-tags',
                    title: 'Tags Especiales',
                    tags: [{
                        id: 0,
                        name: 'tags',
                        anchor_text: 'ALL TAGS',
                        special: true // Marcador para identificar que es especial
                    }],
                    special: true // Marcador para la categoría especial
                };
                
                // Agregar al final de las categorías
                sidebarConfig.categories.push(specialCategory);
            }
        }
        
        function renderSidebarConfig() {
            const container = $('#sidebar-categories');
            
            // Preservar el área de agregar categorías
            const addCategoryArea = container.find('.add-category-area');
            
            // Eliminar TODAS las categorías existentes (incluyendo uncategorized duplicadas)
            container.children(':not(.add-category-area)').remove();
            
            // Si no hay configuración, renderizar solo uncategorized vacío
            if ((!sidebarConfig.categories || sidebarConfig.categories.length === 0) &&
                    (!sidebarConfig.tags || sidebarConfig.tags.length === 0)) {
                const html = renderUncategorizedBlock([]);
                if (addCategoryArea.length) addCategoryArea.before(html);
                else container.append(html);
                initSortables();
                return;
            }
            
            let html = '';
            let uncategorizedRendered = false;
            
            // Primero, recopilar todos los tags sin categoría (tanto de PHP como de JavaScript)
            let allUncategorizedTags = [];
            
            // Agregar tags sin categoría de JavaScript
            if (sidebarConfig.tags && sidebarConfig.tags.length > 0) {
                allUncategorizedTags = [...sidebarConfig.tags];
            }
            
            // Renderizar categorías y recopilar tags de categorías sin título
            sidebarConfig.categories.forEach(category => {
                if (!category.title || category.title.trim() === '') {
                    // Agregar tags de categoría sin título a la lista de tags sin categoría
                    if (category.tags && category.tags.length > 0) {
                        allUncategorizedTags = [...allUncategorizedTags, ...category.tags];
                    }
                } else if (category.special) {
                    // Renderizar categoría especial con restricciones
                    html += renderSpecialCategory(category);
                } else {
                    // Renderizar categoría normal
                    html += renderCategory(category);
                }
            });
            
            // SIEMPRE renderizar un único bloque "Sin categoría" (con o sin tags)
            // Esto asegura que siempre haya una categoría sin nombre disponible
            html = renderUncategorizedBlock(allUncategorizedTags) + html;
            
            // Insertar el HTML generado antes del área de agregar categorías
            if (addCategoryArea.length) {
                addCategoryArea.before(html);
            } else {
                container.append(html);
            }
            
            // Agregar event listeners para acciones de tags
            setupTagActions();
            //Ordenación
            initSortables();
        }
        function renderUncategorizedBlock(tags = []) {
            let html = `
                <div class="category-container" data-category-id="uncategorized">
                <div class="category-header">
                    <h4 class="category-title">Tags sin categoría</h4>
                </div>
                <div class="category-content" data-category="uncategorized">
            `;

            if (Array.isArray(tags) && tags.length) {
                tags.forEach(tag => {
                html += `
                    <div class="tag-item" data-tag-id="${tag.id}" data-tag-name="${tag.name}" draggable="true">
                    <span class="tag-name">${tag.anchor_text || tag.name}</span>
                    <div class="tag-actions">
                        <button class="remove-tag-btn" data-tag-id="${tag.id}" title="Eliminar">
                        <i class="material-icons">close</i>
                        </button>
                    </div>
                    </div>
                `;
                });
            } else {
                html += `
                <div class="empty-category">
                    <p>Arrastra tags aquí</p>
                </div>
                `;
            }

            html += `</div></div>`;
            return html;
        }

        function renderSpecialCategory(category) {
            let html = `
                <div class="category-container special-category" data-category-id="${category.id}" data-special="true">
                    <div class="category-header">
                        <input type="text" class="category-title-input special-tag-input" value="Special Tags" placeholder="Categoría especial" readonly>
                        <div class="category-actions">
                            <!-- No botón de editar para categoría especial -->
                        </div>
                    </div>
                    <div class="category-content special-content" data-category="${category.id}">
                        <div class="tag-item special-tag" data-tag-id="0" data-tag-name="tags" draggable="false">
                            <span class="tag-name">${category.anchor_text || 'ALL TAGS'}</span>
                            <div class="tag-actions">
                                <button class="edit-special-tag-btn" data-category-id="${category.id}" title="Editar texto del tag">
                                    <i class="material-icons">edit</i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            return html;
        }

        function renderCategory(category) {
            let html = `
                <div class="category-container" data-category-id="${category.id}">
                    <div class="category-header">
                        <!--<h4 class="category-title">${category.title}</h4>-->
                        <input type="text" class="category-title-input" value="${category.title}" placeholder="Nombre de la categoría" readonly>
                        <div class="category-actions">
                            <button class="edit-category-btn" data-category-id="${category.id}" title="Editar categoría">
                                <i class="material-icons">edit</i>
                            </button>
                            <button class="delete-category-btn" data-category-id="${category.id}" title="Eliminar categoría">
                                <i class="material-icons">delete</i>
                            </button>
                        </div>
                    </div>
                    <div class="category-content" data-category="${category.id}">
            `;
            
            if (category.tags && category.tags.length > 0) {
                category.tags.forEach(tag => {
                    html += `
                        <div class="tag-item" data-tag-id="${tag.id}" data-tag-name="${tag.name}" draggable="true">
                            <span class="tag-name">${tag.anchor_text || tag.name}</span>
                            <div class="tag-actions">
                                <!--<button class="edit-tag-btn" data-tag-id="${tag.id}" title="Editar">
                                    <i class="material-icons">edit</i>
                                </button>-->
                                <button class="remove-tag-btn" data-tag-id="${tag.id}" title="Eliminar">
                                    <i class="material-icons">close</i>
                                </button>
                            </div>
                        </div>
                    `;
                });
            } else {
                // html += '<div class="category-content empty">Arrastra tags aquí</div>';
                html += '<div class="empty-category">Arrastra tags aquí</div>';
            }
            
            html += `
                    </div>
                </div>
            `;
            
            return html;
        }
        
        function setupTagActions() {
            // Editar anchor text de tag
            $(document).on('click', '.edit-tag-btn', function() {
                const tagId = $(this).data('tag-id');
                const currentText = $(this).closest('.tag-item').find('.tag-name').text();
                
                const newText = prompt('Editar texto del enlace:', currentText);
                if (newText && newText !== currentText) {
                    updateTagAnchorText(tagId, newText);
                }
            });

            // Editar nombre del tag especial
            $(document).on('click', '.edit-special-tag-btn', function() {
                const categoryId = $(this).data('category-id');
                const $tagItem = $(this).closest('.tag-item');
                const currentAnchorText = $tagItem.find('.tag-name').text();
                const currentTagName = $tagItem.data('tag-name') || 'tags';
                
                showEditSpecialTagModal(categoryId, currentAnchorText, currentTagName);
            });
            
            // Remover tag del sidebar
            $(document).on('click', '.remove-tag-btn', function() {
                const $btn = $(this);
                const tagId = $btn.data('tag-id');
                
                // Prevenir múltiples clics mientras se procesa
                if ($btn.hasClass('processing')) {
                    return;
                }
                
                $btn.addClass('processing');
                
                alert_confirm(
                    '¿Eliminar este tag del sidebar?',
                    function() {
                        removeTagFromSidebar(tagId);
                        // Remover la clase después de un pequeño delay para evitar clics rápidos
                        setTimeout(() => $btn.removeClass('processing'), 100);
                    }
                );
                
                // Remover la clase si se cancela (después de un delay)
                setTimeout(() => $btn.removeClass('processing'), 1000);
            });
            
            // Editar categoría
            $(document).on('click', '.edit-category-btn', function() {
                const categoryId = $(this).data('category-id');
                const categoryContainer = $(this).closest('.category-container');
                
                // Verificar si es una categoría especial y no permitir edición
                if (categoryContainer.hasClass('special-category')) {
                    showError('No se puede editar el título de la categoría especial');
                    return;
                }
                
                const category = sidebarConfig.categories.find(cat => cat.id == categoryId);
                if (category) {
                    // const newTitle = prompt('Editar nombre de la categoría:', category.title);
                    // if (newTitle && newTitle !== category.title) {
                    //     category.title = newTitle;
                    //     renderSidebarConfig();
                    //     showSuccess('Categoría actualizada');
                    // }
                    const modal = modalsp(
                        'Renombrar Categoría',
                        function() {
                            let contenido = $('<div />', {class: 'row'});
                            contenido.append(modalspElement(1, "Nombre", "category", "_category_", category.title, {}, 1));
                            console.log('Categoría a renombrar:', $('input[name="category"]').val());
                            return contenido;
                        },
                        function() {
                            const newTitle = $('#_category_').val();
                            console.log('Nuevo nombre de categoría:', newTitle);
                            if (newTitle && newTitle.trim() !== '') {
                                category.title = newTitle.trim();
                                renderSidebarConfig();
                                showSuccess('Categoría renombrada');
                                modal.close();
                            } else {
                                alert('Por favor, ingrese un nombre válido para la categoría');
                            }
                        },
                        'Renombrar Categoría',
                        1
                    );
                    modal.open();
                }
            });
            
            // Eliminar categoría
            $(document).on('click', '.delete-category-btn', function() {
                const categoryId = $(this).data('category-id');
                // if (confirm('¿Eliminar esta categoría? Los tags se moverán a "Sin categoría".')) {
                //     deleteCategory(categoryId);
                // }
                alert_confirm(
                    '¿Eliminar esta categoría? Los tags se moverán a "Sin categoría".',
                    function() {
                        deleteCategory(categoryId);
                    }
                );
            });
        }
        
        // function initDragAndDrop() {
        //     // Drag start para tags disponibles
        //     $(document).on('dragstart', '#available-tags .available-tag', function(e) {
        //         draggedElement = {
        //             type: 'available-tag',
        //             id: $(this).data('tag-id'),
        //             name: $(this).data('tag-name'),
        //             element: this
        //         };
        //         $(this).addClass('dragging');
        //         console.log('Dragging available tag:', draggedElement);
        //     });
            
        //     // Drag start para tags en sidebar
        //     $(document).on('dragstart', '#sidebar-categories .tag-item', function(e) {
        //         draggedElement = {
        //             type: 'sidebar-tag',
        //             id: $(this).data('tag-id'),
        //             name: $(this).data('tag-name'),
        //             element: this,
        //             sourceCategory: $(this).closest('.category-content').data('category')
        //         };
        //         $(this).addClass('dragging');
        //     });
            
        //     // Drag end para todos los elementos arrastrables
        //     $(document).on('dragend', '.tag-item, .available-tag', function(e) {
        //         $(this).removeClass('dragging');
        //         $('.category-content').removeClass('drag-over');
        //         draggedElement = null;
        //     });
            
        //     // Drag end específico para available-tags
        //     $(document).on('dragend', '.available-tag', function(e) {
        //         $(this).removeClass('dragging');
        //         $('.category-content').removeClass('drag-over');
        //         draggedElement = null;
        //     });
            
        //     // Drop zones
        //     $(document).on('dragover', '.category-content', function(e) {
        //         e.preventDefault();
        //         $(this).addClass('drag-over');
        //     });
            
        //     $(document).on('dragleave', '.category-content', function(e) {
        //         $(this).removeClass('drag-over');
        //     });
            
        //     $(document).on('drop', '.category-content', function(e) {
        //         e.preventDefault();
        //         $(this).removeClass('drag-over');
                
        //         if (!draggedElement) return;
                
        //         const targetCategory = $(this).data('category');
        //         handleTagDrop(draggedElement, targetCategory);
        //     });
        // }
        
        //Ordenación 
        // guarda instancias por categoría

        function initSortables() {
            // Limpia instancias anteriores si re-renderizas
            if (catsSortable) { catsSortable.destroy(); catsSortable = null; }
            tagsSortables.forEach(s => s && s.destroy());
            tagsSortables = [];

            // 0) Origen: lista de tags disponibles (clona al arrastrar)
            const availEl = document.getElementById('available-tags');
            if (availEl) {
                tagsSortables.push(new Sortable(availEl, {
                    group: { name: 'tags', pull: 'clone', put: false }, // clonar desde aquí
                    sort: false,                 // no reordenar en disponibles
                    animation: 150,
                    ghostClass: 'sortable-ghost'
                }));
            }

            // 1) Ordenar CATEGORÍAS
            const catsEl = document.getElementById('sidebar-categories');
            if (catsEl) {
                catsSortable = new Sortable(catsEl, {
                animation: 150,
                handle: '.category-header',             // asa para arrastrar categorías
                draggable: '.category-container',       // qué se arrastra
                filter: '.add-category-area, .special-category',  // no arrastrar el bloque de añadir categoría ni la categoría especial
                ghostClass: 'sortable-ghost',
                onUpdate: () => {
                    // el orden del DOM ya es el final; tu collectSidebarConfiguration lo respeta
                    // marca cambios
                    window.hasUnsavedChanges = true;
                    if (typeof showSaveAlert === 'function') showSaveAlert();
                }
                });
            }

            // 2) Ordenar TAGS (y mover entre categorías)
            document.querySelectorAll('.category-content').forEach((listEl) => {
                // Verificar si es la categoría especial
                const isSpecialCategory = listEl.classList.contains('special-content');
                
                const s = new Sortable(listEl, {
                    group: isSpecialCategory ? false : 'tags',  // La categoría especial no acepta drops
                    animation: 150,
                    draggable: isSpecialCategory ? false : '.tag-item, .available-tag', // Los tags especiales no se pueden arrastrar
                    ghostClass: 'sortable-ghost',
                    emptyInsertThreshold: 5,

                    onAdd: (evt) => {
                    const $to = $(evt.to);
                    const targetCategory = $to.data('category') || 'uncategorized';

                    // Si viene de #available-tags, evt.item es .available-tag (clon):
                    if (evt.from && evt.from.id === 'available-tags') {
                        const $src = $(evt.item);
                        const tagId   = $src.data('tag-id');
                        const tagName = $src.data('tag-name') || $src.find('.tag-name').text().trim();

                        // evitar duplicados en el sidebar
                        if (typeof checkIfTagExists === 'function' && checkIfTagExists(tagId)) {
                        // mostrar alerta de advertencia
                        alert(`⚠️ El enlace "${tagName}" ya está agregado al sidebar.\n\nNo se pueden duplicar enlaces. Si deseas moverlo a otra categoría, arrástralo desde su ubicación actual.`);
                        // eliminar el clon insertado
                        $src.remove();
                        return;
                        }

                        // sustituir el clon por el markup del tag del sidebar
                        const $tag = $(`
                        <div class="tag-item" data-tag-id="${tagId}" data-tag-name="${tagName}">
                            <span class="tag-name">${tagName}</span>
                            <div class="tag-actions">
                            <button class="remove-tag-btn" data-tag-id="${tagId}" title="Eliminar">
                                <i class="material-icons">close</i>
                            </button>
                            </div>
                        </div>
                        `);

                        $src.replaceWith($tag);
                    }

                    // Sincroniza el modelo desde el DOM actual
                    if (typeof collectSidebarConfiguration === 'function') {
                        sidebarConfig = collectSidebarConfiguration();
                    }

                    window.hasUnsavedChanges = true;
                    if (typeof updateTagCount === 'function') updateTagCount();
                    if (typeof showSaveAlert === 'function') showSaveAlert();
                    },

                    onUpdate: () => {
                    // Reorden dentro de la misma categoría
                    if (typeof collectSidebarConfiguration === 'function') {
                        sidebarConfig = collectSidebarConfiguration();
                    }
                    window.hasUnsavedChanges = true;
                    if (typeof showSaveAlert === 'function') showSaveAlert();
                    }
                });

                tagsSortables.push(s);
            });

        }


        
        function handleTagDrop(draggedTag, targetCategory) {
            if (draggedTag.type === 'available-tag') {
                // Agregar tag desde disponibles
                addTagToSidebar(draggedTag.id, draggedTag.name, targetCategory);
            } else if (draggedTag.type === 'sidebar-tag') {
                // Mover tag entre categorías
                moveTagBetweenCategories(draggedTag.id, draggedTag.sourceCategory, targetCategory);
            }
        }
        
        function addTagToSidebar(tagId, tagName, categoryId) {
            // Verificar si el tag ya existe en el sidebar
            const tagExists = checkIfTagExists(tagId);
            if (tagExists) {
                alert(`⚠️ El enlace "${tagName}" ya está agregado al sidebar.\n\nNo se pueden duplicar enlaces. Si deseas moverlo a otra categoría, arrástralo desde su ubicación actual.`);
                return;
            }
            
            const newTag = {
                id: tagId,
                name: tagName,
                anchor_text: tagName,
                category: categoryId === 'uncategorized' ? null : categoryId
            };
            
            if (categoryId === 'uncategorized' || !categoryId) {
                sidebarConfig.tags.push(newTag);
            } else {
                let category = sidebarConfig.categories.find(cat => cat.id == categoryId);
                if (!category) {
                    // Crear la categoría si no existe
                    const categoryElement = $(`.category-container[data-category-id="${categoryId}"]`);
                    const categoryTitle = categoryElement.find('.category-title-input').val() || 'Nueva Categoría';
                    
                    category = {
                        id: categoryId,
                        title: categoryTitle,
                        tags: []
                    };
                    sidebarConfig.categories.push(category);
                }
                
                if (!category.tags) category.tags = [];
                category.tags.push(newTag);
            }
            
            // Actualizar el DOM manualmente sin reorganizar
            addTagToDOM(tagId, tagName, categoryId);
            updateTagCount();
            hasUnsavedChanges = true;
            showSaveAlert(); // Activar estado visual de alerta
            showSuccess('Tag agregado al sidebar');
        }
        
        function checkIfTagExists(tagId) {
            // Verificar en tags sin categoría
            if (sidebarConfig.tags && sidebarConfig.tags.some(tag => tag.id == tagId)) {
                return true;
            }
            
            // Verificar en categorías
            if (sidebarConfig.categories) {
                for (let category of sidebarConfig.categories) {
                    if (category.tags && category.tags.some(tag => tag.id == tagId)) {
                        return true;
                    }
                }
            }
            
            return false;
        }
        
        function addTagToDOM(tagId, tagName, categoryId) {
            // Crear el elemento HTML del tag
            const tagHTML = `
                <div class="tag-item" data-tag-id="${tagId}" data-tag-name="${tagName}" draggable="true">
                    <span class="tag-name">${tagName}</span>
                    <div class="tag-actions">
                        <button class="remove-tag-btn" data-tag-id="${tagId}" title="Eliminar">
                            <i class="material-icons">close</i>
                        </button>
                    </div>
                </div>
            `;
            
            // Encontrar la categoría de destino
            const targetCategory = $(`.category-content[data-category="${categoryId}"]`);
            
            if (targetCategory.length > 0) {
                // Eliminar el mensaje de "empty-category" si existe
                targetCategory.find('.empty-category').remove();
                
                // Agregar el tag a la categoría
                targetCategory.append(tagHTML);
            }
        }
        
        function clearUnsavedChanges() {
            // Limpiar sidebarConfig para evitar datos mezclados
            // sidebarConfig = { categories: [], tags: [] };
            // // sidebarConfig = { categories: [] };
            
            // // Solo limpiar tags arrastrados de las categorías existentes
            // $('#sidebar-categories .category-container').each(function() {
            //     const categoryContent = $(this).find('.category-content');
            //     // Limpiar solo el contenido de tags, mantener la estructura
            //     categoryContent.empty();
            // });
            // reset del estado
            sidebarConfig = { categories: [], tags: [] };
            // elimina todas las categorías pintadas, conserva solo el área de añadir
            const $c = $('#sidebar-categories');
            $c.children(':not(.add-category-area)').remove();

            // No eliminar los contenedores, solo limpiar su contenido
            // Esto preserva las áreas de drop para el drag & drop
            // inserta "Sin categoría" vacío para mantener zona de drop
            const addArea = $c.find('.add-category-area');
            const html = renderUncategorizedBlock([]);
            if (addArea.length) addArea.before(html);
            else $c.append(html);
            initSortables();
        }
        
        function moveTagBetweenCategories(tagId, sourceCategory, targetCategory) {
            // Remover del origen
            if (sourceCategory === 'uncategorized') {
                sidebarConfig.tags = sidebarConfig.tags.filter(tag => tag.id != tagId);
            } else {
                const sourceCat = sidebarConfig.categories.find(cat => cat.id == sourceCategory);
                if (sourceCat && sourceCat.tags) {
                    const tagToMove = sourceCat.tags.find(tag => tag.id == tagId);
                    sourceCat.tags = sourceCat.tags.filter(tag => tag.id != tagId);
                    
                    // Agregar al destino
                    if (targetCategory === 'uncategorized') {
                        tagToMove.category = null;
                        sidebarConfig.tags.push(tagToMove);
                    } else {
                        const targetCat = sidebarConfig.categories.find(cat => cat.id == targetCategory);
                        if (targetCat) {
                            if (!targetCat.tags) targetCat.tags = [];
                            tagToMove.category = targetCategory;
                            targetCat.tags.push(tagToMove);
                        }
                    }
                }
            }
            
            renderSidebarConfig();
            updateTagCount();
        }
        
        function removeTagFromSidebar(tagId) {
            // Confirmación removida - se maneja en el manejador de eventos
            
            // Buscar y eliminar de tags sin categoría
            sidebarConfig.tags = sidebarConfig.tags.filter(tag => tag.id != tagId);
            
            // Buscar y eliminar de categorías
            sidebarConfig.categories.forEach(category => {
                if (category.tags) {
                    category.tags = category.tags.filter(tag => tag.id != tagId);
                }
            });
            
            renderSidebarConfig();
            updateTagCount();
            hasUnsavedChanges = true;
            showSaveAlert(); // Activar estado visual de alerta
            showSuccess('Tag eliminado del sidebar');
        }
        
        function showAddCategoryModal() {
            const modalE = modalsp(
                'Agregar Nueva Categoría',
                function() {
                    let contenido = $('<div />', {class: 'row'});
                    contenido.append(modalspElement(1, "Nombre", "category", "_category_", '', {}, 1));
                    return contenido;
                },
                () => handleCreateCategory(modalE),
                'Agregar Categoría',
                1
            );
            modalE.open();
        }
        
        function handleCreateCategory(modal) {
            // Obtener el valor directamente del formulario
            const title = $("#_category_").val() || '';
            if (!title || title.trim() === '') {
                alert('Por favor ingresa un título para la categoría');
                return;
            }
            
            // Verificar si ya existe una categoría con el mismo nombre
            const existingCategories = $('.category-title-input');
            for (let categoryInput of existingCategories) {
                if ($(categoryInput).val().toLowerCase() === title.trim().toLowerCase()) {
                    alert(`⚠️ Ya existe una categoría con el nombre "${title.trim()}".\n\nPor favor, elige un nombre diferente para la nueva categoría.`);
                    return;
                }
            }
            
            // Usar la misma lógica que createNewCategory()
            $('#new-category-input').val(title.trim());
            createNewCategory();
            
            // Cerrar el modal usando la variable pasada
            modal.close();
        }
        
        function showEditTagModal(tagId) {
            // Buscar el tag
            let tag = null;
            let tagLocation = null;
            
            // Buscar en tags sin categoría
            tag = sidebarConfig.tags.find(t => t.id == tagId);
            if (tag) {
                tagLocation = 'uncategorized';
            } else {
                // Buscar en categorías
                for (let category of sidebarConfig.categories) {
                    if (category.tags) {
                        tag = category.tags.find(t => t.id == tagId);
                        if (tag) {
                            tagLocation = category.id;
                            break;
                        }
                    }
                }
            }
            
            if (!tag) {
                showError('Tag no encontrado');
                return;
            }
            
            const modal = modalsp(
                'Editar Tag',
                function() {
                    let contenido = $('<div></div>');
                    contenido.append(modalspElement({
                        tipo: 1,
                        name: 'anchor_text',
                        placeholder: 'Texto del enlace',
                        required: true,
                        label: 'Texto de ancla',
                        value: tag.anchor_text || tag.name
                    }));
                    return contenido;
                },
                function(datos, modal, cerrar) {
                    const anchorText = datos.anchor_text;
                    if (!anchorText || anchorText.trim() === '') {
                        alert('Por favor ingresa un texto de ancla');
                        return;
                    }
                    
                    tag.anchor_text = anchorText.trim();
                    renderSidebarConfig();
                    showSuccess('Tag actualizado');
                    cerrar();
                },
                'Guardar Cambios',
                1
            );
            modal.open();
        }
        
        function showEditCategoryModal(categoryId) {
            const category = sidebarConfig.categories.find(cat => cat.id == categoryId);
            if (!category) {
                showError('Categoría no encontrada');
                return;
            }
            
            const modal = modalsp(
                'Editar Categoría',
                function() {
                    let contenido = $('<div></div>');
                    contenido.append(modalspElement({
                        tipo: 1,
                        name: 'category_title',
                        placeholder: 'Nombre de la categoría',
                        required: true,
                        label: 'Título de la categoría',
                        value: category.title
                    }));
                    return contenido;
                },
                function(datos, modal, cerrar) {
                    const title = datos.category_title;
                    if (!title || title.trim() === '') {
                        alert('Por favor ingresa un título para la categoría');
                        return;
                    }
                    
                    category.title = title.trim();
                    renderSidebarConfig();
                    showSuccess('Categoría actualizada');
                    cerrar();
                },
                'Guardar Cambios',
                1
            );
            modal.open();
        }
        
        function deleteCategoryFromSidebar(categoryId) {
            if (!confirm('¿Estás seguro de que quieres eliminar esta categoría? Los tags se moverán a "sin categoría".')) {
                return;
            }
            
            const categoryIndex = sidebarConfig.categories.findIndex(cat => cat.id == categoryId);
            if (categoryIndex === -1) {
                showError('Categoría no encontrada');
                return;
            }
            
            const category = sidebarConfig.categories[categoryIndex];
            
            // Mover tags a sin categoría
            if (category.tags && category.tags.length > 0) {
                category.tags.forEach(tag => {
                    tag.category = null;
                    sidebarConfig.tags.push(tag);
                });
            }
            
            // Eliminar categoría
            sidebarConfig.categories.splice(categoryIndex, 1);
            
            renderSidebarConfig();
            updateTagCount();
            showSuccess('Categoría eliminada');
        }
        
        function updateTagCount() {
            let totalTags = sidebarConfig.tags.length;
            sidebarConfig.categories.forEach(category => {
                if (category.tags) {
                    totalTags += category.tags.length;
                }
            });
            
            $('.tag-count').text(totalTags + ' elementos');
        }
        
        // function updatePreview() {
        //     if (!$('#sidebar-preview').hasClass('show')) {
        //         return;
        //     }
            
        //     let html = '<div class="preview-sidebar">';
            
        //     // Renderizar categorías
        //     sidebarConfig.categories.forEach(category => {
        //         html += `<div class="preview-category">`;
        //         html += `<h4>${category.title}</h4>`;
        //         html += `<ul>`;
        //         if (category.tags && category.tags.length > 0) {
        //             category.tags.forEach(tag => {
        //                 html += `<li><a href="#">${tag.anchor_text || tag.name}</a></li>`;
        //             });
        //         }
        //         html += `</ul></div>`;
        //     });
            
        //     // Renderizar tags sin categoría
        //     if (sidebarConfig.tags.length > 0) {
        //         html += `<div class="preview-category">`;
        //         html += `<ul>`;
        //         sidebarConfig.tags.forEach(tag => {
        //             html += `<li><a href="#">${tag.anchor_text || tag.name}</a></li>`;
        //         });
        //         html += `</ul></div>`;
        //     }
            
        //     html += '</div>';
            
        //     $('#sidebar-preview').html(html);
        // }
        
        function saveSidebarConfig() {
            const saveBtn = $('#save-sidebar-btn');
            const originalText = saveBtn.html();
            
            saveBtn.html('<i class="material-icons spinning">refresh</i> Guardando...').prop('disabled', true);
            
            SendAjax("sidebar", 8, {
                gender: currentGender,
                config: JSON.stringify(sidebarConfig)
            }).then(function(response) {
                if (response.r==true) {
                    hasUnsavedChanges = false;
                    showSuccess('Configuración guardada correctamente');
                    updatePreview();
                    if ($('#sidebar-preview').hasClass('show')) reloadSidebarPreview();
                } else {
                    showError('Error al guardar: ' + (response.message || 'Error desconocido'));
                }
            }).catch(function(error) {
                console.error('Error saving config:', error);
                showError('Error de conexión al guardar');
            }).finally(function() {
                saveBtn.html(originalText).prop('disabled', false);
            });
        }
        
        // Funciones de utilidad
        function showSuccess(message) {
            if (typeof form !== 'undefined' && form.alert) {
                form.alert(message, 'success');
            } else {
                alert(message);
            }
        }
        
        function showError(message) {
            if (typeof form !== 'undefined' && form.alert) {
                form.alert(message, 'error');
            } else {
                alert('Error: ' + message);
            }
        }
        
        // Usar la función SendAjax global de admin_panel
        // La función SendAjax ya está disponible globalmente
        
        function updateTagAnchorText(tagId, newText) {
            // Buscar el tag en las categorías
            let tagFound = false;
            
            sidebarConfig.categories.forEach(category => {
                if (category.tags) {
                    const tag = category.tags.find(t => t.id == tagId);
                    if (tag) {
                        tag.anchor_text = newText;
                        tagFound = true;
                    }
                }
            });
            
            // Buscar en tags sin categoría
            if (!tagFound && sidebarConfig.tags) {
                const tag = sidebarConfig.tags.find(t => t.id == tagId);
                if (tag) {
                    tag.anchor_text = newText;
                    tagFound = true;
                }
            }
            
            if (tagFound) {
                renderSidebarConfig();
                showSuccess('Texto del enlace actualizado');
            }
        }

        function showEditSpecialTagModal(categoryId, currentAnchorText, currentTagName) {
            const modal = modalsp(
                'Editar Texto del Tag',
                function() {
                    let contenido = $('<div />', {class: 'row'});
                    contenido.append(modalspElement(1, "Texto a mostrar", "text", "_anchor_text_", currentAnchorText, {}, 1));
                    return contenido;
                },
                function() {
                    const newAnchorText = $('#_anchor_text_').val();
                    
                    if (newAnchorText && newAnchorText.trim() !== '') {
                        updateSpecialTagData(categoryId, newAnchorText.trim());
                        modal.close();
                    } else {
                        alert('Por favor, ingrese un texto válido');
                    }
                },
                'Guardar Cambios',
                1
            );
            modal.open();
        }

        function updateSpecialTagData(categoryId, newAnchorText) {
            // Buscar la categoría especial en sidebarConfig
            const specialCategory = sidebarConfig.categories.find(cat => cat.special === true);
            if (specialCategory) {
                // Actualizar el anchor_text de la categoría especial (usado en el renderizado)
                specialCategory.anchor_text = newAnchorText;
                
                // Mantener el name interno del tag como 'tags' (no cambiar)
                if (specialCategory.tags && specialCategory.tags.length > 0) {
                    specialCategory.tags[0].name = 'tags';
                }
                
                // Re-renderizar la configuración del sidebar
                renderSidebarConfig();
                
                // Marcar como cambios sin guardar
                window.hasUnsavedChanges = true;
                if (typeof showSaveAlert === 'function') showSaveAlert();
                
                showSuccess('Texto del tag actualizado');
            }
        }

        function updateSpecialTagName(categoryId, newText) {
            // Buscar la categoría especial
            const specialCategory = sidebarConfig.categories.find(cat => cat.id == categoryId && cat.special);
            
            if (specialCategory) {
                // Actualizar el anchor_text de la categoría especial
                specialCategory.anchor_text = newText;
                
                // Re-renderizar la configuración del sidebar
                renderSidebarConfig();
                showSuccess('Nombre del tag especial actualizado');
            } else {
                showError('Categoría especial no encontrada');
            }
        }
        
        function deleteCategory(categoryId) {
            const categoryIndex = sidebarConfig.categories.findIndex(cat => cat.id == categoryId);
            if (categoryIndex !== -1) {
                const category = sidebarConfig.categories[categoryIndex];
                
                // Mover tags a "Sin categoría"
                if (category.tags && category.tags.length > 0) {
                    if (!sidebarConfig.tags) sidebarConfig.tags = [];
                    category.tags.forEach(tag => {
                        tag.category = null;
                        sidebarConfig.tags.push(tag);
                    });
                }
                
                // Eliminar la categoría
                sidebarConfig.categories.splice(categoryIndex, 1);
                hasUnsavedChanges = true;
                showSaveAlert(); // Activar estado visual de alerta
                
                renderSidebarConfig();
                showSuccess('Categoría eliminada');
            }
        }
        
        // Modal de categorías ahora usa modalsp() del sistema
        
        // Función para crear nueva categoría inline
        function createNewCategory() {
            const input = $('#new-category-input');
            const categoryName = input.val().trim();
            
            if (!categoryName) {
                alert('Por favor, escribe un nombre para la categoría');
                return;
            }
            
            // Verificar si ya existe una categoría con el mismo nombre
            const existingCategories = $('.category-title-input');
            for (let categoryInput of existingCategories) {
                if ($(categoryInput).val().toLowerCase() === categoryName.toLowerCase()) {
                    alert(`⚠️ Ya existe una categoría con el nombre "${categoryName}".\n\nPor favor, elige un nombre diferente para la nueva categoría.`);
                    input.focus();
                    return;
                }
            }
            
            // Crear ID único para la categoría
            const categoryId = 'cat_' + Date.now();
            
            // Crear HTML de la nueva categoría
            const categoryHTML = `
                <div class="category-container" data-category-id="${categoryId}">
                    <div class="category-header">
                        <input type="text" class="category-title-input" value="${categoryName}" placeholder="Nombre de la categoría">
                        <div class="category-actions">
                            <button class="delete-category-btn" title="Eliminar categoría">
                                <i class="material-icons">delete</i>
                            </button>
                        </div>
                    </div>
                    <div class="category-content" data-category="${categoryId}">
                        <div class="empty-category">
                            <!--<i class="material-icons">drag_indicator</i>-->
                            <p>Arrastra tags aquí</p>
                        </div>
                    </div>
                </div>
            `;
            
            // Insertar antes del área de agregar categoría
            $('.add-category-area').before(categoryHTML);
            
            // Limpiar input
            input.val('');
            
            // Agregar la categoría a sidebarConfig
            const newCategory = {
                id: categoryId,
                title: categoryName,
                tags: []
            };
            // sidebarConfig.categories.push(newCategory);
            // hasUnsavedChanges = true;
            
            // Mostrar mensaje de éxito
            // showSuccessMessage('Categoría "' + categoryName + '" creada correctamente');
            
            // Hacer el campo editable
            const newInput = $(`[data-category-id="${categoryId}"] .category-title-input`)[0];
            makeEditable(newInput);

            //INI Poder arrastrar tags en la nueva categoría
            sidebarConfig.categories.push(newCategory);
            hasUnsavedChanges = true;
            showSaveAlert(); // Activar estado visual de alerta

            // ⚠️ importante: activar drag & drop en la nueva categoría
            initSortables();  // ← reatacha Sortable a todas las .category-content

            showSuccessMessage('Categoría "' + categoryName + '" creada correctamente');
            //FIN Poder arrastrar tags en la nueva categoría

        }
        
        // Función createCategoryFromModal eliminada - ahora se usa modalsp()
        
        // Función para hacer editables los campos de categoría
        function makeEditable(input) {
            const $input = $(input);
            $input.removeAttr('readonly');
            input.focus();
            input.select();
            
            // Guardar valor original
            const originalValue = $input.val();
            
            // Manejar cuando pierde el foco
            const saveCategory = function() {
                $input.attr('readonly', 'readonly');
                
                if ($input.val().trim() === '') {
                    $input.val(originalValue);
                    alert('El nombre de la categoría no puede estar vacío');
                } else if ($input.val() !== originalValue) {
                    // Guardar cambios
                    saveCategoryName(input);
                }
                
                $input.off('blur', saveCategory);
            };
            
            $input.on('blur', saveCategory);
            
            // Manejar Enter y Escape
            const handleKeys = function(e) {
                if (e.key === 'Enter') {
                    input.blur();
                } else if (e.key === 'Escape') {
                    $input.val(originalValue);
                    input.blur();
                }
                
                if (e.key === 'Enter' || e.key === 'Escape') {
                    $input.off('keydown', handleKeys);
                }
            };
            
            $input.on('keydown', handleKeys);
        }
        
        // Función para guardar nombre de categoría
        function saveCategoryName(input) {
            const $input = $(input);
            const categoryContainer = $input.closest('.category-container');
            const categoryId = categoryContainer.data('category-id');
            const newName = $input.val().trim();
            
            // Verificar si ya existe otra categoría con el mismo nombre
            const existingCategories = $('.category-title-input');
            for (let categoryInput of existingCategories) {
                // Saltar la categoría actual que se está editando
                if (categoryInput === input) continue;
                
                if ($(categoryInput).val().toLowerCase() === newName.toLowerCase()) {
                    alert(`⚠️ Ya existe una categoría con el nombre "${newName}".\n\nPor favor, elige un nombre diferente.`);
                    input.focus();
                    input.select();
                    return;
                }
            }
            
            // Actualizar el título en sidebarConfig
            const category = sidebarConfig.categories.find(cat => cat.id === categoryId);
            if (category) {
                category.title = newName;
            }
            
            console.log('Guardando categoría:', { id: categoryId, name: newName });
            
            // Mostrar mensaje de éxito
            showSuccessMessage('Categoría actualizada: "' + newName + '"');
        }
        
        // Función para recopilar la configuración actual del sidebar
        function collectSidebarConfiguration() {
            const config = {
                categories: [],
                tags: []
            };
            
            // Recopilar categorías y sus tags
            $('.category-container').each(function() {
                const $container = $(this);
                const categoryId = $container.data('category-id');
                const categoryTitle = $container.find('.category-title-input').val();
                const categoryTags = [];
                
                // Recopilar tags de esta categoría
                $container.find('.tag-item').each(function() {
                    const $tagItem = $(this);
                    const tagId = $tagItem.data('tag-id');
                    const tagName = $tagItem.data('tag-name');
                    const anchorText = $tagItem.find('.tag-name').text();
                    
                    const tagData = {
                        id: tagId,
                        name: tagName,
                        anchor_text: anchorText
                    };
                    
                    // Si es el tag especial (id=0), asegurar que name sea 'tags'
                    if (tagId == 0) {
                        tagData.name = 'tags';
                    }
                    
                    categoryTags.push(tagData);
                });
                
                // Agregar categoría (incluyendo "uncategorized" como categoría con título vacío)
                if (categoryId === 'uncategorized') {
                    // Los tags sin categoría se guardan como una categoría con título vacío
                    // SIEMPRE incluir la categoría sin nombre, incluso si está vacía
                    config.categories.push({
                        id: '',
                        title: '',
                        tags: categoryTags
                    });
                } else if ($container.hasClass('special-category')) {
                    // Manejar la categoría especial - siempre incluirla
                    config.categories.push({
                        id: 'special',
                        title: 'Special Tags',
                        tags: categoryTags
                    });
                } else if (categoryTags.length > 0 || categoryTitle !== 'Sin categoría') {
                    config.categories.push({
                        id: categoryId,
                        title: categoryTitle,
                        tags: categoryTags
                    });
                }
            });
            
            return config;
        }
        
        // Función para guardar configuración completa del sidebar
        function saveSidebarConfiguration(singleTagData = null) {
            if (singleTagData) {
                // Guardado individual de un tag
                console.log('Saving single tag to backend:', singleTagData);
                return;
            }
            
            // Recopilar toda la configuración del sidebar
            const sidebarConfig = collectSidebarConfiguration();
            const currentGender = $('#gender-select').val() || 'girls';
            
            console.log('Saving complete sidebar config:', sidebarConfig);
            
            // Mostrar indicador de carga
            const $saveBtn = $('#save-sidebar-btn');
            const originalText = $saveBtn.html();
            $saveBtn.html('<i class="material-icons spinning">refresh</i> Guardando...');
            $saveBtn.prop('disabled', true);
            
            // Enviar al backend usando SendAjax
            if (typeof SendAjax === 'function') {
                SendAjax("sidebar", 8, {
                    gender: currentGender,
                    config: JSON.stringify(sidebarConfig)
                }).then(function(response) {
                    if (response.r==true) {
                        showSuccessMessage('Configuración guardada correctamente');
                        hasUnsavedChanges = false; // Resetear estado de cambios
                    } else {
                        alert('Error al guardar: ' + (response.message || 'Error desconocido'));
                    }
                }).catch(function(error) {
                    console.error('Error saving sidebar:', error);
                    alert('Error al guardar: ' + (error.message || 'Error de conexión'));
                }).finally(function() {
                    // Restaurar botón
                    $saveBtn.html(originalText);
                    $saveBtn.prop('disabled', false);
                    
                    // Resetear estado visual solo si se guardó exitosamente
                    if (!hasUnsavedChanges) {
                        resetSaveBtn();
                    }
                });
            } else {
                alert('Error: Función SendAjax no disponible');
                $saveBtn.html(originalText);
                $saveBtn.prop('disabled', false);
            }
        }
        
        // Función para mostrar mensajes de éxito
        function showSuccessMessage(message) {
            // Crear elemento de notificación
            const $notification = $('<div class="success-notification"></div>');
            $notification.html(`
                <i class="material-icons">check_circle</i>
                <span>${message}</span>
            `);
            
            // Agregar estilos
            $notification.css({
                position: 'fixed',
                top: '20px',
                right: '20px',
                background: '#28a745',
                color: 'white',
                padding: '12px 20px',
                borderRadius: '6px',
                boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
                zIndex: 1001,
                display: 'flex',
                alignItems: 'center',
                gap: '8px',
                fontWeight: 600
            });
            
            // Agregar al DOM
            $('body').append($notification);
            
            // Remover después de 3 segundos
            setTimeout(() => {
                $notification.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }

        //// INI IDENTIFICAR QUE SE DEBE GUARDAR ////

        // Simulación de flag global
        // let hasUnsavedChanges = false;

        // Función para mostrar estado "hay que guardar"
        function showSaveAlert() {
            let $btn = $('#save-sidebar-btn');

            // Cambiar color del botón
            $btn.addClass('red darken-2');

            // Cambiar icono a uno de advertencia
            $btn.find('i.material-icons').text('warning');

            // Cambiar texto para enfatizar
            $btn.contents().filter(function() {
                return this.nodeType === 3; // nodo de texto
            }).first().replaceWith(' (Hay cambios sin guardar)');
        }

        // Función para restaurar estado normal
        function resetSaveBtn() {
            let $btn = $('#save-sidebar-btn');

            $btn.removeClass('red darken-2');

            $btn.find('i.material-icons').text('save');

            $btn.contents().filter(function() {
                return this.nodeType === 3;
            }).first().replaceWith(' ');
        }

        // Ejemplo: cuando detectas cambios
        $(document).on('change', '.input-que-dispara-cambios', function() {
            hasUnsavedChanges = true;
            showSaveAlert();
        });

        // Ejemplo: cuando haces click en guardar - ELIMINADO: event listener duplicado
        // $('#save-sidebar-btn').on('click', function() {
        //     if (hasUnsavedChanges) {
        //         // aquí pones tu lógica de guardado...
        //         console.log("Guardando...");

        //         // simular guardado y reset
        //         setTimeout(function() {
        //         hasUnsavedChanges = false;
        //         resetSaveBtn();
        //         }, 1000);
        //     }
        // });


        
        //// INI CIRCULO DE CARGANDO ////
            // Inserta un spinner centrado dentro del contenedor del sidebar
        function ensureSidebarSpinner() {
            if (document.getElementById('sidebar-loading')) return;

            // CSS inline (auto-contenido)
            if (!document.getElementById('erp-admin-inline-css')) {
                const css = `
                #crud_slidebar_container{ position: relative; }
                #sidebar-loading{
                    position: absolute; inset: 0; display: none;
                    align-items: center; justify-content: center;
                    background: rgba(255,255,255,.65); z-index: 9; 
                    backdrop-filter: blur(1px);
                }
                .erp-spinner{
                    width: 28px; height: 28px; border-radius: 50%;
                    border: 3px solid rgba(0,0,0,.15);
                    border-top-color: rgba(0,0,0,.6);
                    animation: erp-rot 0.8s linear infinite;
                }
                @keyframes erp-rot { to { transform: rotate(360deg); } }
                `;
                const style = document.createElement('style');
                style.id = 'erp-admin-inline-css';
                style.appendChild(document.createTextNode(css));
                document.head.appendChild(style);
            }

            const overlay = document.createElement('div');
            overlay.id = 'sidebar-loading';
            overlay.innerHTML = `<div class="erp-spinner" aria-hidden="true"></div>`;
            document.getElementById('crud_slidebar_container')?.appendChild(overlay);
        }

        function toggleSidebarSpinner(show) {
            ensureSidebarSpinner();
            const el = document.getElementById('sidebar-loading');
            if (!el) return;
            el.style.display = show ? 'flex' : 'none';
        }
        //// FIN CIRCULO DE CARGANDO ////

        // === PREVIEW por IFRAME ===
        // Rutas públicas por género (ajusta si tus slugs front son distintos)
        const previewBaseByGender = {
            girls:   'girls/',
            males:   'males/',
            couples: 'couples/',
            trans:   'trans/'
        };

        // Construye la URL de preview del género actual
        function getPreviewUrlForGender(gender) {
            // const base = previewBaseByGender[gender] || previewBaseByGender.girls;
            // // cache-buster para forzar recarga real
            // const bust = Date.now();
            // // Usa location.origin para mantener host/https actuales
            // return location.origin + base + '?_sb=' + bust;
            // const base = previewBaseByGender[gender] || previewBaseByGender.girls; // ej: 'girls/', 'males/'
            // const beforeAdmin = window.location.href.split('/wp-admin/')[0];       // p.ej. http://localhost/livehdcams
            // const siteRoot = beforeAdmin.endsWith('/') ? beforeAdmin : (beforeAdmin + '/');
            // const url = siteRoot + base;                                           // http://localhost/livehdcams/girls/
            // const sep = url.includes('?') ? '&' : '?';
            // return url + sep + '_sb=' + Date.now();
            const base = previewBaseByGender[gender] || previewBaseByGender.girls;

            // 1) Intenta derivar la raíz desde ajaxurl (existe en admin)
            let siteRoot = '';
            if (typeof window.ajaxurl === 'string' && window.ajaxurl.indexOf('/wp-admin/') !== -1) {
                siteRoot = window.ajaxurl.split('/wp-admin/')[0] + '/'; // → http://localhost/livehdcams/
            } else {
                // 2) Fallback: usa la URL actual y corta en /wp-admin/ si existe; si no, usa origin + primer segmento
                const href = window.location.href;
                if (href.indexOf('/wp-admin/') !== -1) {
                siteRoot = href.split('/wp-admin/')[0] + '/';
                } else {
                // estás en /livehdcams/sidebar/?gender=...  → toma hasta /livehdcams/
                const u = new URL(href);
                // elimina todo lo que va después del primer segmento de la instalación
                // p.ej. /livehdcams/sidebar/ -> /livehdcams/
                const parts = u.pathname.split('/').filter(Boolean); // ["livehdcams","sidebar"]
                const rootPath = parts.length ? '/' + parts[0] + '/' : '/';
                siteRoot = u.origin + rootPath;
                }
            }

            // 3) compón URL absoluta respetando subcarpeta
            const url = siteRoot + base; // http://localhost/livehdcams/girls/
            const sep = url.includes('?') ? '&' : '?';
            return url + sep + '_sb=' + Date.now(); // cache-buster
        }

        // Inyecta/recarga el iframe dentro de #sidebar-preview
        function reloadSidebarPreview() {
            const $wrap = $('#sidebar-preview');
            if (!$wrap.length || !$wrap.hasClass('show')) return; // solo si está visible

            const url = getPreviewUrlForGender(currentGender);
            const iframe = `<iframe
                src="${url}"
                title="Sidebar Preview"
                style="width:100%;height:100%;border:0;"
                loading="eager"
                referrerpolicy="no-referrer-when-downgrade"
            ></iframe>`;

            $wrap.html(iframe);
        }


        //// FIN IDENTIFICAR QUE SE DEBE GUARDAR ////
    }
    //FIN Gestión de Sidebars




    
    //INI Configuración General
    if($("#crud_site_config_container").length) {
        
        // Variables para controlar el estado de cambios
        let hasSiteConfigChanges = false;
        let originalSiteConfigBtnHtml = null;
        
        // Función para mostrar estado "hay que guardar"
        function showSiteConfigAlert() {
            console.log('showSiteConfigAlert() ejecutándose');
            let $btn = $('#save-site-config-btn');
            
            // Guardar el HTML original solo la primera vez
            if (originalSiteConfigBtnHtml === null) {
                originalSiteConfigBtnHtml = $btn.html();
                console.log('HTML original guardado:', originalSiteConfigBtnHtml);
            }
            
            // Cambiar color del botón
            $btn.addClass('red darken-2');
            
            // Cambiar todo el contenido del botón
            $btn.html('<i class="material-icons left">warning</i>(Hay cambios sin guardar) Guardar cambios');
            console.log('Botón cambiado a estado de advertencia');
        }
        
        // Función para restaurar estado normal
        function resetSiteConfigBtn() {
            console.log('resetSiteConfigBtn() ejecutándose');
            let $btn = $('#save-site-config-btn');
            
            $btn.removeClass('red darken-2');
            
            // Restaurar el HTML original completo
            if (originalSiteConfigBtnHtml !== null) {
                console.log('Restaurando HTML original:', originalSiteConfigBtnHtml);
                $btn.html(originalSiteConfigBtnHtml);
                console.log('HTML del botón después de restaurar:', $btn.html());
            } else {
                console.log('originalSiteConfigBtnHtml es null, no se puede restaurar');
            }
        }
        
        // Event listeners para detectar cambios en inputs
        $(document).on('change input', '#crud_site_config_container input[name], #crud_site_config_container select[name], #crud_site_config_container textarea[name]', function() {
            hasSiteConfigChanges = true;
            showSiteConfigAlert();
        });
        
        // ------- 1) Ir a configuracion-de-afiliado -------
        $('#link-affiliate-btn').on('click', function() {
            // base = URL actual sin el último segmento
            var u = new URL(window.location.href);
            // quitamos query y hash para fiabilidad
            u.search = '';
            u.hash   = '';
            // path: recortar el último segmento y añadir configuracion-de-afiliado/
            var parts = u.pathname.replace(/\/+$/,'').split('/');
            parts.pop(); // fuera el último segmento (la página actual)
            u.pathname = parts.join('/') + '/configuracion-de-afiliado/';
            window.location.href = u.toString();
        });

        // ------- 2) Guardar site config -------
        $('#save-site-config-btn').on('click', function(){

            var $btn = $(this);
            // Usar el HTML original guardado en lugar del HTML actual (que puede estar en estado de advertencia)
            var original = originalSiteConfigBtnHtml || $btn.html();
            $btn.prop('disabled', true).html('<i class="material-icons spinning">refresh</i> Guardando…');

            var items = [];

            $('#crud_site_config_container').find('input[name], select[name], textarea[name]').each(function(){
            var $el   = $(this);
            var key   = ($el.attr('name') || '').trim();
            if (!key) return; // saltar campos sin name

            var typeAttr  = ($el.data('type') || '').toString().trim().toLowerCase();
            var titleAttr = ($el.attr('title') || '').trim();

            var value;
            // checkboxes -> boolean consistente
            if ($el.is(':checkbox')) {
                value = $el.is(':checked') ? '1' : '0';
                if (!typeAttr) typeAttr = 'boolean';
            } else if ($el.is('select')) {
                // Manejar multiselects - guardar como cadena separada por comas
                if (typeAttr === 'multiselect' && $el.prop('multiple')) {
                    var selectedValues = $el.val();
                    if (Array.isArray(selectedValues)) {
                        value = selectedValues.join(',');
                    } else {
                        value = selectedValues || '';
                    }
                    typeAttr = 'multiselect';
                } else {
                    value = $el.val();
                    if (!typeAttr) typeAttr = 'text';
                }
            } else if ($el.is('textarea')) {
                value = $el.val();
                if (!typeAttr) typeAttr = 'textarea';
            } else {
                value = $el.val();
                if (!typeAttr) {
                // detectar por tipo de input si no definiste data-type
                var htmlType = ($el.attr('type') || '').toLowerCase();
                if (htmlType === 'number') typeAttr = 'number';
                else typeAttr = 'text';
                }
            }

            // normalizar tipos admitidos por la tabla
            var allowed = ['text','number','boolean','select','multiselect','textarea','json','html'];
            if (allowed.indexOf(typeAttr) === -1) typeAttr = 'text';

            items.push({
                config_key:   key,
                config_value: value,
                config_type:  typeAttr,
                description:  titleAttr
            });
        });

        if (!items.length) {
            alert('No se encontraron campos para guardar.');
            $btn.prop('disabled', false).html(original);
            return;
        }

            // --- Enviar al backend (usa el canal común SendAjax del admin_panel) ---
            // operation: 1 => guardar site_config (deberás manejarlo en tu inc/ajax.php)
        if (typeof SendAjax === 'function') {
            SendAjax('site_config', 6, { items: JSON.stringify(items) })
                .then(function(resp){
                // Manejar tanto el formato personalizado {r: true, m: "mensaje"} como wp_send_json_success {success: true, data: "mensaje"}
                if ((resp && resp.r === true) || (resp && resp.success === true)) {
                    alert('Configuración guardada correctamente.');
                    hasSiteConfigChanges = false;
                    resetSiteConfigBtn();
                } else {
                    var errorMsg = 'desconocido';
                    if (resp && resp.m) errorMsg = resp.m;
                    else if (resp && resp.data) errorMsg = resp.data;
                    alert('Error al guardar: ' + errorMsg);
                }
            })
            .catch(function(err){
                console.error('site_config save error:', err);
                alert('Error de conexión al guardar.');
            })
            .finally(function(){
                console.log('Finally ejecutándose, original:', original);
                $btn.prop('disabled', false).html(original);
                console.log('HTML del botón después de finally:', $btn.html());
            });
        } else {
            // Fallback directo a admin-ajax si no está SendAjax (ajusta 'action' si lo necesitas)
            $.post(window.ajaxurl, {
                action: 'admin_panel',
                modulo: 'site_config',
                operacion: 1,
                items: JSON.stringify(items)
            })
            .done(function(resp){
                try { resp = (typeof resp === 'string') ? JSON.parse(resp) : resp; } catch(e){}
                // Manejar tanto el formato personalizado {r: true, m: "mensaje"} como wp_send_json_success {success: true, data: "mensaje"}
                if ((resp && resp.r === true) || (resp && resp.success === true)) {
                    alert('Configuración guardada correctamente.');
                    hasSiteConfigChanges = false;
                    resetSiteConfigBtn();
                } else {
                    var errorMsg = 'desconocido';
                    if (resp && resp.m) errorMsg = resp.m;
                    else if (resp && resp.data) errorMsg = resp.data;
                    alert('Error al guardar: ' + errorMsg);
                }
            })
            .fail(function(){
                alert('Error de conexión al guardar.');
            })
            .always(function(){
                console.log('Always ejecutándose, original:', original);
                $btn.prop('disabled', false).html(original);
                console.log('HTML del botón después de always:', $btn.html());
            });
        }

        });

        // ------- 3) Gestión de países -------
        // Abrir modal para agregar país usando modalsp()
        $('#add-country-btn').on('click', function() {
            showAddCountryModal();
        });

        function showAddCountryModal() {
            const modal = modalsp(
                'Agregar restricción por país',
                function() {
                    let contenido = $('<div />', {class: 'row'});
                    
                    // Select de países usando sintaxis con parámetros separados
                    const countryOptions = {
                        '': 'Seleccionar país...',
                        'es': 'España (ES)',
                        'en': 'Estados Unidos (EN)',
                        'fr': 'Francia (FR)',
                        'de': 'Alemania (DE)',
                        'it': 'Italia (IT)',
                        'pt': 'Portugal (PT)',
                        'br': 'Brasil (BR)',
                        'mx': 'México (MX)',
                        'ar': 'Argentina (AR)',
                        'co': 'Colombia (CO)',
                        'pe': 'Perú (PE)',
                        'cl': 'Chile (CL)',
                        've': 'Venezuela (VE)',
                        'ec': 'Ecuador (EC)',
                        'uy': 'Uruguay (UY)',
                        'py': 'Paraguay (PY)',
                        'bo': 'Bolivia (BO)',
                        'cr': 'Costa Rica (CR)',
                        'pa': 'Panamá (PA)',
                        'gt': 'Guatemala (GT)',
                        'hn': 'Honduras (HN)',
                        'sv': 'El Salvador (SV)',
                        'ni': 'Nicaragua (NI)',
                        'do': 'República Dominicana (DO)',
                        'cu': 'Cuba (CU)',
                        'pr': 'Puerto Rico (PR)'
                    };
                    
                    contenido.append(modalspElement(3, "País", "", "country_select", '', countryOptions, 1));
                    
                    // Checkboxes para acciones
                    contenido.append($('<div style="margin-top: 15px;"><label style="font-weight: bold;">Acciones:</label></div>'));
                    
                    // Checkbox para emborronar imágenes
                    const blurCheckbox = $('<div class="form-group" style="margin-top: 10px;"></div>');
                    blurCheckbox.append($('<label><input type="checkbox" id="action_blur" name="action_blur" value="blur" style="margin-right: 8px;"><span>Emborronar imágenes</span></label>'));
                    contenido.append(blurCheckbox);
                    
                    // Checkbox para bloquear modelos
                    const blockCheckbox = $('<div class="form-group" style="margin-top: 10px;"></div>');
                    blockCheckbox.append($('<label><input type="checkbox" id="action_block" name="action_block" value="block" style="margin-right: 8px;"><span>Bloquear modelos</span></label>'));
                    contenido.append(blockCheckbox);
                    
                    return contenido;
                },
                function(datos, modal, cerrar) {
                    // Capturar datos directamente del DOM usando jQuery
                    var countryCode = $('#country_select').val();
                    var isBlur = $('#action_blur').is(':checked');
                    var isBlock = $('#action_block').is(':checked');
                    
                    if (!countryCode) {
                        alert('Por favor selecciona un país');
                        return;
                    }
                    
                    if (!isBlur && !isBlock) {
                        alert('Por favor selecciona al menos una acción (emborronar o bloquear)');
                        return;
                    }
                    
                    // Verificar si el país ya existe
                    if ($('.country-item[data-country="' + countryCode + '"]').length > 0) {
                        alert('Este país ya está agregado');
                        return;
                    }
                    
                    // Crear el elemento del país
                    var countryItem = $('<div class="country-item" data-country="' + countryCode + '">' +
                        '<div class="country-info">' +
                            '<span class="country-code">' + countryCode.toUpperCase() + '</span>' +
                            '<div class="country-actions">' +
                                '<label>' +
                                    '<input type="checkbox" name="blur_by_region_' + countryCode + '" value="1" data-type="boolean" title="Emborronar imágenes para usuarios de ' + countryCode.toUpperCase() + '"' + (isBlur ? ' checked' : '') + '>' +
                                    '<span>Emborronar</span>' +
                                '</label>' +
                                '<label>' +
                                    '<input type="checkbox" name="blok_by_region_' + countryCode + '" value="1" data-type="boolean" title="Bloquear acceso a modelos para usuarios de ' + countryCode.toUpperCase() + '"' + (isBlock ? ' checked' : '') + '>' +
                                    '<span>Bloquear</span>' +
                                '</label>' +
                            '</div>' +
                        '</div>' +
                        '<button type="button" class="btn-flat remove-country" title="Eliminar país">' +
                            '<i class="material-icons">delete</i>' +
                        '</button>' +
                    '</div>');
                    
                    // Agregar al contenedor
                    $('#existing-countries').append(countryItem);
                    
                    // Mostrar mensaje de éxito
                    alert('País agregado correctamente');
                    
                    // Cerrar modal
                    // cerrar();
                    modal.close();
                },
                'Agregar',
                1
            );
            modal.open();
        }

        // Eliminar país
        $(document).on('click', '.remove-country', function() {
            // if (confirm('¿Estás seguro de que quieres eliminar este país?')) {
            alert_confirm(
                '¿Estás seguro de que quieres eliminar este país?',
                function() {
                    var $countryItem = $(this).closest('.country-item');
                    var countryCode = $countryItem.data('country');
                    
                    // Crear inputs ocultos para marcar como eliminados (valor 0)
                    var hiddenBlur = $('<input type="hidden" name="blur_by_region_' + countryCode + '" value="0" data-type="boolean" title="Emborronar imágenes para usuarios de ' + countryCode.toUpperCase() + ' (DESACTIVADO)">');
                    var hiddenBlock = $('<input type="hidden" name="blok_by_region_' + countryCode + '" value="0" data-type="boolean" title="Bloquear acceso a modelos para usuarios de ' + countryCode.toUpperCase() + ' (DESACTIVADO)">');
                    
                    // Agregar los inputs ocultos al formulario
                    $('#crud_site_config_container').append(hiddenBlur).append(hiddenBlock);
                    
                    // Eliminar el elemento visual
                    $countryItem.remove();
                }
            ); 
            // }
        });

        //Basic usage | Select2 - The jQuery replacement for select boxes
         $('.adpnsy-select2').select2();

         //Campo password
         // Versión mejorada que funciona con cualquier campo
        $(document).on('click', '.showpass', function(e) {
            e.preventDefault();
            // Encuentra el input asociado (el anterior hermano input en el mismo contenedor)
            var input = $(this).siblings('input[type="password"], input[type="text"]').first();
            if(input.attr("type") == 'password'){
                input.attr("type", 'text');
                $(this).text('visibility_off');
            } else {
                input.attr("type", 'password');
                $(this).text('visibility');    
            }
        });


        //Editar Configuración de afiliado #edit_affiliate_config
        $(document).on('click', '.edit_affiliate_config', function(e) {
            e.preventDefault();
            loading("Cargando");

            SendAjax("site_config", 7, {},[]).then(function(rsp) {
                if (rsp.r) {
                    // let sendData = {
                    //     id: $(this).data('id'),
                    //     id_stripcash: $(this).data('id_stripcash'),
                    //     username: $(this).data('username')
                    // };
                    sendData = rsp.config;
                    let modal = modalsp(
                        'Editar configuración de afiliado',
                        load_modal_affiliate_config(rsp),
                        () => save_modal_tags(sendData,rsp, modal),
                        'Editar',
                        1
                    );
                    modal.open();
                } else {
                    console.error('Error al cargar tags: ' + (rsp.message || 'Error desconocido'));
                }
            }).catch(function(error) {
                console.error('Error loading tags:', error);
            });
        });
        function load_modal_affiliate_config(rsp) {
            // console.log('rsp', rsp);
            let contenido = $('<div />', {class: 'row'});
            
            // Cargar configuración desde affiliate_config.json
            const jsonUrl = window.livehdcams_url + 'assets/crud/affiliate_config.json';
            // console.log('Intentando cargar configuración desde:', jsonUrl);
            
            $.ajax({
                url: jsonUrl,
                type: 'GET',
                dataType: 'json',
                async: false, // Hacer síncrono para que los campos se carguen antes de mostrar el modal
                success: function(config) {
                    // console.log('✅ Configuración cargada exitosamente:', config);
                    // console.log('📋 Objeto rsp disponible:', rsp);
                    // console.log('📋 Tipo de rsp:', typeof rsp);
                    
                    // Iterar sobre las columnas de la configuración
                    if (config.columns) {
                        let fieldsCreated = 0;
                        Object.keys(config.columns).forEach(function(columnId) {
                            const column = config.columns[columnId];
                            
                            // Solo crear campos que tengan crud: true
                            if (column.crud === true) {
                                const fieldId = '_' + columnId + '_';
                                // Acceder a los valores usando notación de punto del objeto rsp
                                const fieldValue = rsp.config && rsp.config[columnId] !== undefined ? rsp.config[columnId] : (column.default || '');
                                
                                console.log(`Creando campo: ${columnId} (${column.name}) con valor:`, fieldValue);
                                if (columnId == 'button_1_color' || columnId == 'button_2_color' || columnId == 'button_3_color') {
                                    // console.log('Color botón 2:', fieldValue);
                                    contenido.append(
                                        '<div class="input-field   col s12" id="'+fieldId+'_cont">'+
                                        '<i class="material-symbols-outlined prefix">'+column.icon+'</i>'+
                                        '<label for="'+fieldId+'" class="active">'+
                                        '<span>'+column.name+' </span>'+
                                        '<input id="'+fieldId+'" type="color" value="'+fieldValue+'"> '+
                                        '</label>'+
                                        '</div>'
                                    );
                                } else {
                                    // Crear el campo usando modalspElement
                                    contenido.append(modalspElement(
                                        column.tipo,
                                        column.name,
                                        column.icon,
                                        fieldId,
                                        fieldValue,
                                        {},
                                        1
                                    ));
                                }
                                fieldsCreated++;
                            }
                        });
                        // console.log(`✅ Se crearon ${fieldsCreated} campos dinámicamente`);
                    } else {
                        console.warn('⚠️ No se encontraron columnas en la configuración');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Error al cargar la configuración:');
                    console.error('Status:', status);
                    console.error('Error:', error);
                    console.error('Response:', xhr.responseText);
                    console.error('URL intentada:', jsonUrl);
                    
                    // Fallback: mostrar un mensaje de error más detallado
                    contenido.append(`<div class="alert alert-danger">
                        <strong>Error al cargar la configuración de campos</strong><br>
                        URL: ${jsonUrl}<br>
                        Status: ${status}<br>
                        Error: ${error}
                    </div>`);
                }
            });
            loading_end();
            
            return contenido;
        }
        function save_modal_tags(datos, rsp, modal) {
                    console.log('💾 Iniciando guardado de configuración de afiliados...');
                    
                    // Capturar la referencia del modal para usarla en callbacks asíncronos
                    const modalRef = modal;
                    
                    // Cargar configuración para obtener los campos dinámicos
                    const jsonUrl = window.livehdcams_url + 'assets/crud/affiliate_config.json';
                    
                    $.ajax({
                        url: jsonUrl,
                        type: 'GET',
                        dataType: 'json',
                        async: false,
                        success: function(config) {
                            console.log('📋 Configuración cargada para guardado:', config);
                            
                            let formData = {};
                            let fieldsProcessed = 0;
                            
                            // Iterar sobre las columnas de la configuración para recoger valores
                            if (config.columns) {
                                Object.keys(config.columns).forEach(function(columnId) {
                                    const column = config.columns[columnId];
                                    
                                    // Solo procesar campos que tengan crud: true
                                    if (column.crud === true) {
                                        const fieldId = '_' + columnId + '_';
                                        const fieldValue = $('#' + fieldId).val();
                                        
                                        // Solo incluir campos que no estén vacíos
                                        if (fieldValue && fieldValue.trim() !== '') {
                                            formData[columnId] = fieldValue.trim();
                                            console.log(`📝 Campo recogido: ${columnId} = "${fieldValue}"`);
                                            fieldsProcessed++;
                                        }
                                    }
                                });
                            }
                            
                            console.log(`✅ Se procesaron ${fieldsProcessed} campos con datos`);
                            console.log('📦 Datos a enviar:', formData);
                            
                            // Solo enviar si hay datos para guardar
                            if (Object.keys(formData).length > 0) {
                                // Enviar datos a través de SendAjax
                                if (typeof SendAjax === 'function') {
                                    console.log('🚀 Enviando datos a SendAjax("site_config", 8)...');
                                    
                                    SendAjax("site_config", 8, formData).then(function(response) {
                                        console.log('✅ Respuesta del servidor:', response);
                                        
                                        if (response && response.r) {
                                            if (response.affiliate_config_text) {
                                                $('#affiliate_config-text').html(response.affiliate_config_text);
                                            }
                                            // console.log('✅ Configuración guardada exitosamente');
                                            alert('Configuración de afiliados guardada correctamente');
                                            if (modalRef && typeof modalRef.close === 'function') {
                                                modalRef.close();
                                            }
                                        } else {
                                            console.error('❌ Error en la respuesta del servidor:', response);
                                            alert('Error al guardar la configuración: ' + (response.m || 'Error desconocido'));
                                        }
                                    }).catch(function(error) {
                                        console.error('❌ Error en SendAjax:', error);
                                        alert('Error al enviar los datos: ' + error);
                                    });
                                } else {
                                    console.error('❌ SendAjax no está disponible');
                                    alert('Error: SendAjax no está disponible');
                                }
                            } else {
                                console.log('⚠️ No hay datos para guardar');
                                alert('No hay datos para guardar. Por favor, completa al menos un campo.');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('❌ Error al cargar configuración para guardado:', error);
                            alert('Error al cargar la configuración: ' + error);
                        }
                    });
                }

    }
    //FIN Configuración General

});