<aside class="sidebar" id="sidebar" aria-label="Categorías">
    <div class="sidebar__inner"> 
     <!-- Botón cerrar --> 
     <button type="button" class="sidebar__close" id="sidebarClose" aria-label="Cerrar menú">×</button>
        <!-- Botones de autenticación para móvil -->
        <div class="sidebar__auth-buttons">
        <button class="btn btn--primary sidebar__auth-btn" id="btnRegisterMobile">Register</button>
        <button class="btn btn--ghost sidebar__auth-btn" id="btnLoginMobile">Login</button>
        </div>
        <div class="sidebar__selectors" id="sidebarSelectors">
        <!-- Los selectores se cargan aquí en móvil -->
        </div>
        <h2 class="sidebar__title">Categorías</h2>
        <div class="sidebar__sections" id="sidebarSections"><!-- JS injects --></div>
    </div>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>