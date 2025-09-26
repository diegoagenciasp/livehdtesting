<?php
/**
 * Template para la gestión de sidebars
 * Panel de administración para configurar sidebars por género mediante Drag & Drop
 */

if (!defined('ABSPATH')) exit;

// Verificar permisos
if (!current_user_can('administrator')) {
    wp_die('No tienes permisos para acceder a esta página.');
}

// Obtener el género seleccionado (por defecto 'girls')
$selected_gender = isset($_GET['gender']) ? sanitize_text_field($_GET['gender']) : 'girls';
$valid_genders = ['girls', 'males', 'couples', 'trans'];

if (!in_array($selected_gender, $valid_genders)) {
    $selected_gender = 'girls';
}

// Títulos por género
$gender_titles = [
    'girls' => 'Chicas',
    'males' => 'Chicos', 
    'couples' => 'Parejas',
    'trans' => 'Trans'
];
?>

<!-- Encabezado principal fuera del contenedor -->
<div class="breadcrumbs">
    <div class="container">
        <div class="row">
            <div class="col s12">
                <div class="crud_header">
                    <h5>Sidebar</h5>
                    <div class="btns-crud">
                        <!-- <button id="add-category-btn" class="btn waves-effect waves-light white-text">
                            <i class="material-icons left">add</i>
                            Agregar Categoría
                        </button> -->
                        <button id="save-sidebar-btn" class="btn waves-effect waves-light white-text">
                            <i class="material-icons left">save</i>
                            Guardar Cambios
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="crud_slidebar_container" class="sidebar-management-container">
    
    <!-- Vista previa del sidebar -->
    <div class="sidebar-preview-container">
        <div class="preview-header">
            <h3>
                <i class="material-icons">preview</i>
                Vista Previa
            </h3>
            <div class="preview-controls">
                <button id="toggle-preview" class="btn btn-outline">
                    <i class="material-icons">visibility</i>
                    Mostrar/Ocultar
                </button>
            </div>
        </div>
        <div class="sidebar-preview" id="sidebar-preview">
            <!-- Vista previa del sidebar -->
        </div>
    </div>
    <!-- Selector de género -->
    <div class="gender-selector-container">
        <div class="gender-selector">
            <label for="gender-select" class="selector-label">
                <!--<i class="material-icons">category</i>-->
                Seleccionar sección:
            </label>
            <select id="gender-select" class="gender-dropdown">
                <?php foreach ($gender_titles as $gender => $title): ?>
                    <option value="<?php echo esc_attr($gender); ?>" <?php selected($selected_gender, $gender); ?>>
                        <?php echo esc_html($title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Contenedor principal -->
    <div class="sidebar-content">
        <!-- Panel izquierdo: Sidebar configurado -->
        <div class="sidebar-config-panel">
            <div class="panel-header">
                <h3>
                    <i class="material-icons">view_list</i>
                    Sidebar - <span id="current-gender-title"><?php echo esc_html($gender_titles[$selected_gender]); ?></span>
                </h3>
                <div class="sidebar-info">
                        <button id="add-category-btn" class="btn waves-effect waves-light white-text">
                            <i class="material-icons left">add</i>
                            Agregar Categoría
                        </button>
                    <span class="tag-count">0 elementos</span>
                </div>
            </div>
            
            <!-- Área de drop para categorías -->
            <div class="sidebar-categories" id="sidebar-categories">
                <!-- Categoría por defecto: Sin categoría -->
                <div class="category-container" data-category-id="uncategorized">
                    <div class="category-header">
                        <input type="text" class="category-title-input" value="Sin categoría" placeholder="Nombre de la categoría" readonly>
                        <div class="category-actions">
                            <button class="add-subcategory-btn" title="Agregar subcategoría">
                                <i class="material-icons">add</i>
                            </button>
                        </div>
                    </div>
                    <div class="category-content" data-category="uncategorized">
                        <div class="empty-category">
                            <!--<i class="material-icons">drag_indicator</i>-->
                            <p>Arrastra tags aquí</p>
                        </div>
                    </div>
                </div>
                
                <!-- Área para agregar nuevas categorías -->
                <div class="add-category-area">
                    <div class="add-category-input-container">
                        <input type="text" id="new-category-input" class="new-category-input" placeholder="Escribe el nombre de una nueva categoría...">
                        <button id="create-category-btn" class="create-category-btn">
                            <i class="material-icons">add</i>
                            Crear
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel derecho: Tags disponibles -->
        <div class="available-tags-panel">
            <div class="panel-header">
                <h3>
                    <i class="material-icons">label</i>
                    Tags Disponibles
                </h3>
                <div class="search-container">
                    <input type="text" id="tag-search" placeholder="Buscar tags..." class="search-input">
                    <i class="material-icons search-icon">search</i>
                </div>
            </div>
            <div class="tags-list" id="available-tags">
                <!-- Los tags se cargarán dinámicamente -->
                <div class="loading-spinner">
                    <i class="material-icons spinning">refresh</i>
                    Cargando tags...
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Estilos CSS -->
<style>
.sidebar-management-container {
    max-width: 1400px;
    margin: 20px auto;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.sidebar-header {
    margin-bottom: 30px;
    text-align: center;
}

.page-title {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-size: 28px;
    color: #333;
    margin: 0 0 10px 0;
}

.page-description {
    color: #666;
    font-size: 16px;
    margin: 0;
}

.gender-selector-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.gender-selector {
    display: flex;
    align-items: center;
    gap: 15px;
}

.selector-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: #495057;
}

.gender-dropdown {
    padding: 10px 15px;
    border: 2px solid #dee2e6;
    border-radius: 6px;
    font-size: 16px;
    background: white;
    min-width: 150px;
    cursor: pointer;
    transition: border-color 0.3s ease;
}

.gender-dropdown:focus {
    outline: none;
    border-color: var(--color_principal);
    box-shadow: 0 0 0 3px rgba(0,123,255,0.25);
}

/* Solución agresiva: Desactivar completamente Materialize para el selector de géneros */
.gender-selector-container .select-wrapper {
    position: relative !important;
}

/* Ocultar el elemento transformado por Materialize */
.gender-selector-container .select-wrapper input.select-dropdown.dropdown-trigger,
.gender-selector-container .select-wrapper input.select-dropdown,
.gender-selector-container .select-wrapper .caret {
    display: none !important;
}

/* Mostrar y estilizar el select original */
.gender-selector-container select.gender-dropdown,
.gender-selector-container #gender-select {
    display: block !important;
    visibility: visible !important;
    position: relative !important;
    width: 100% !important;
    height: auto !important;
    opacity: 1 !important;
    pointer-events: auto !important;
    background-color: white !important;
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    padding: 8px 12px !important;
    font-size: 14px !important;
    color: #333 !important;
    text-align: left !important;
    text-indent: 0 !important;
    box-sizing: border-box !important;
    -webkit-appearance: menulist !important;
    -moz-appearance: menulist !important;
    appearance: menulist !important;
}

/* Estilos de focus para el select original */
.gender-selector-container select.gender-dropdown:focus,
.gender-selector-container #gender-select:focus {
    outline: none !important;
    border-color: var(--color_principal) !important;
    box-shadow: 0 0 0 3px rgba(0,123,255,0.25) !important;
}

/* Asegurar que el dropdown de Materialize no aparezca */
.gender-selector-container .dropdown-content {
    display: none !important;
}

.sidebar-actions {
    display: flex;
    gap: 10px;
}

.btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn-primary {
    background: var(--color_principal);
    color: white;
}

.btn-primary:hover {
    background: #0056b3;
    transform: translateY(-1px);
}

.btn-success {
    background: #28a745;
    color: white;
}

.btn-success:hover {
    background: #1e7e34;
    transform: translateY(-1px);
}

.btn-outline {
    background: transparent;
    color:#fff;/* #6c757d;*/
    border: 2px solid #6c757d;
}

.btn-outline:hover {
    background: #6c757d;
    color: white;
}

.sidebar-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.available-tags-panel,
.sidebar-config-panel {
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    overflow: hidden;
}

.panel-header {
    padding: 20px;
    background: white;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.panel-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    color: #495057;
    font-size: 18px;
}

.search-container {
    position: relative;
    display: flex;
    align-items: center;
}

.search-input {
    padding: 8px 35px 8px 12px;
    border: 2px solid #dee2e6;
    border-radius: 20px;
    font-size: 14px;
    width: 200px;
    transition: border-color 0.3s ease;
}

.search-input:focus {
    outline: none;
    border-color: var(--color_principal);
}

.search-icon {
    position: absolute;
    right: 10px;
    color: #6c757d;
    font-size: 18px;
}

.sidebar-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.tag-count {
    background: var(--color_principal);
    color: white;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.tags-list,
.sidebar-categories {
    padding: 20px;
    min-height: 400px;
    /* max-height: 500px; */
    overflow-y: auto;
}

.loading-spinner {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    color: #6c757d;
    font-style: italic;
    padding: 40px;
}

.spinning {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.empty-sidebar {
    text-align: center;
    padding: 60px 20px;
    color: #6c757d;
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    background: white;
}

.empty-sidebar i {
    font-size: 48px;
    margin-bottom: 15px;
    opacity: 0.5;
}

.empty-sidebar p {
    margin: 10px 0;
    font-size: 16px;
}

.empty-sidebar .hint {
    font-size: 14px;
    opacity: 0.7;
}

.sidebar-preview-container {
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    overflow: hidden;
}

.preview-header {
    padding: 15px 20px;
    background: white;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.preview-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    color: #495057;
    font-size: 16px;
}

.sidebar-preview {
    padding: 20px;
    background: white;
    min-height: 200px;
    display: none;
}

.sidebar-preview.show {
    display: block;
}
#sidebar-preview, #sidebar-preview iframe {
    min-height: 520px;
}

/* Estilos para elementos draggables 
.tag-item {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 12px 15px;
    margin-bottom: 8px;
    cursor: grab;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.tag-item:hover {
    border-color: var(--color_principal);
    box-shadow: 0 2px 8px rgba(0,123,255,0.15);
    transform: translateY(-1px);
}

.tag-item.dragging {
    opacity: 0.5;
    transform: rotate(5deg);
}*/

.tag-item .tag-name {
    font-weight: 500;
    color: #495057;
}

.tag-item .drag-handle {
    color: #6c757d;
    cursor: grab;
}

.category-container {
    background: white;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    margin-bottom: 15px;
    overflow: hidden;
}

.category-header {
    background: #f8f9fa;
    padding: 12px 15px;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.category-title {
    font-weight: 600;
    color: #495057;
    margin: 0;
}

.category-actions {
    display: flex;
    gap: 5px;
}

.category-actions button {
    background: none;
    border: none;
    color: #6c757d;
    cursor: pointer;
    padding: 4px;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.category-actions button:hover {
    background: #e9ecef;
    color: #495057;
}

.category-content {
    padding: 15px;
    min-height: 60px;
    border: 2px dashed transparent;
    transition: all 0.3s ease;
}

.category-content.drag-over {
    border-color: var(--color_principal);
    background: rgba(0,123,255,0.05);
}

.category-content.empty {
    text-align: center;
    color: #6c757d;
    font-style: italic;
    padding: 30px 15px;
}

/* Drag & Drop mejorado */
.available-tag, .tag-item {
    cursor: grab;
    transition: all 0.3s ease;
    padding: 8px 12px;
    margin: 4px;
    background: #fff;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    display: inline-block;
}

.available-tag:hover, .tag-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    border-color: var(--color_principal);
}

.available-tag.dragging, .tag-item.dragging {
    opacity: 0.5;
    cursor: grabbing;
}

/* Categorías */
.category-container {
    margin-bottom: 20px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    background: white;
}

.category-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 16px;
    background: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    border-radius: 8px 8px 0 0;
}

.category-title-input {
    border: none;
    background: transparent;
    font-weight: 600;
    font-size: 16px;
    color: #495057;
    flex: 1;
    padding: 4px 8px;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.category-title-input:not([readonly]):hover,
.category-title-input:focus {
    background: white;
    border: 1px solid var(--color_principal);
    outline: none;
}

.category-actions {
    display: flex;
    gap: 8px;
}

.add-subcategory-btn,
.edit-category-btn,
.delete-category-btn {
    background: none;
    border: none;
    padding: 4px;
    border-radius: 4px;
    cursor: pointer;
    color: #6c757d;
    transition: all 0.3s ease;
}

.add-subcategory-btn:hover,
.edit-category-btn:hover {
    background: #e9ecef;
    color: var(--color_principal);
}

.delete-category-btn:hover {
    background: #f8d7da;
    color: #dc3545;
}

.category-content {
    min-height: 80px;
    padding: 16px;
    border: 2px dashed #dee2e6;
    border-radius: 0 0 6px 6px;
    transition: all 0.3s ease;
    margin: 0;
}

.category-content.drag-over {
    border-color: var(--color_principal);
    background: rgba(0,123,255,0.1);
    transform: scale(1.02);
}

.empty-category {
    text-align: center;
    color: #6c757d;
    font-style: italic;
}

.empty-category i {
    font-size: 24px;
    margin-bottom: 8px;
    display: block;
}

/* Área para agregar categorías */
.add-category-area {
    margin-top: 20px;
    padding: 16px;
    border: 2px dashed #28a745;
    border-radius: 8px;
    background: rgba(40,167,69,0.05);
}

.add-category-input-container {
    display: flex;
    gap: 10px;
    align-items: center;
}

.new-category-input {
    flex: 1;
    padding: 10px 12px;
    border: 2px solid #dee2e6;
    border-radius: 6px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.new-category-input:focus {
    outline: none;
    border-color: #28a745;
    box-shadow: 0 0 0 3px rgba(40,167,69,0.25);
}

.create-category-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 10px 16px;
    background: #28a745;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
}

.create-category-btn:hover {
    background: #1e7e34;
    transform: translateY(-1px);
}

/* Tags en el sidebar 
.tag-item {
    display: inline-block;
    padding: 6px 12px;
    margin: 4px;
    background: var(--sp_color_gris_claro);
    color: white;
    border-radius: 20px;
    font-size: 12px;
    cursor: move;
    transition: all 0.3s ease;
}

.tag-item:hover {
    background: var(--color_acento);
    transform: translateY(-1px);
}

.tag-item.dragging {
    opacity: 0.5;
}
*/
/* Modal para editar categorías */
.category-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    justify-content: center;
    align-items: center;
}

.category-modal.active {
    display: flex;
}

.modal-content {
    background: white;
    padding: 30px;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e9ecef;
}

.modal-title {
    margin: 0;
    color: #333;
}

.close-modal {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #6c757d;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.form-group {
    margin-bottom: 20px;
}

.form-label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #495057;
}

.form-input {
    width: 100%;
    padding: 12px;
    border: 2px solid #dee2e6;
    border-radius: 6px;
    font-size: 16px;
    transition: border-color 0.3s ease;
}

.form-input:focus {
    outline: none;
    border-color: var(--color_principal);
    box-shadow: 0 0 0 3px rgba(0,123,255,0.25);
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 25px;
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar-content {
        grid-template-columns: 1fr;
    }
    
    .gender-selector-container {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .sidebar-actions {
        justify-content: center;
    }
    
    .modal-content {
        margin: 20px;
        width: calc(100% - 40px);
    }
}
/* Efecto de parpadeo para cambio de género */
.sidebar-updating {
    animation: sidebar-blink 0.5s ease-in-out 2;
}

@keyframes sidebar-blink {
    0% { opacity: 1; }
    50% { opacity: 0.3; }
    100% { opacity: 1; }
}

#current-gender-title {
    transition: all 0.3s ease;
}

/* placeholder visual para categorías */
.category-placeholder {
  border: 2px dashed #bbb;
  border-radius: 6px;
  height: 48px;      /* ajústalo a tu header */
  margin: 8px 0;
  background: #f9f9f9;
}

/* placeholder visual para tags */
.tag-placeholder {
  border: 2px dashed #bbb;
  border-radius: 4px;
  height: 38px;     /* altura aproximada de un .tag-item */
  margin: 6px 0;
  background: #fcfcfc;
}

/* Añade un toque visual al elemento fantasma de ordenacion */
.sortable-ghost {
  opacity: .6;
  background: #ffe;
}

.tag-actions {
    display: inline-block;
    vertical-align: middle;
}
.remove-tag-btn {
    padding: 0;
}
.tag-item.special-tag .tag-actions {
    display: inline-block;
    vertical-align: middle;
}
/*Ocultar ultimo boton añadir categoria*/
.add-category-area {
    display: none;
}

</style>

<!-- Modal para editar categorías -->
<div id="category-modal" class="category-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Agregar Categoría</h3>
            <button class="close-modal" onclick="closeCategoryModal()">
                <i class="material-icons">close</i>
            </button>
        </div>
        <form id="category-form">
            <div class="form-group">
                <label for="category-name" class="form-label">Nombre de la categoría:</label>
                <input type="text" id="category-name" class="form-input" placeholder="Ej: Categorías Populares" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeCategoryModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Crear Categoría</button>
            </div>
        </form>
    </div>
</div>

<!-- JavaScript se maneja desde erp-admin.js -->