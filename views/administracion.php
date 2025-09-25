<?php require 'header.php'; ?>
<script>document.body.classList.add('pos');</script>

<main class="admin-main">
    <h1 class="admin-title">Panel de Administración</h1>
    <div class="admin-tabs">
        <div class="tab-indicator"></div>
        <button class="admin-tab active" data-tab="cats">
            <span class="tab-icon">🏷️</span>
            Categorías
        </button>
        <button class="admin-tab" data-tab="products">
            <span class="tab-icon">📦</span>
            Productos
        </button>
        <button class="admin-tab" data-tab="settings">
            <span class="tab-icon">⚙️</span>
            Configuración
        </button>
    </div>

    <section id="tab-cats" class="admin-section">
        <div class="section-header">
            <h2 class="section-title">Gestión de Categorías</h2>
            <button class="btn-add" id="btnAddCat">
                <span class="btn-icon">+</span>
                Agregar Categoría
            </button>
        </div>
        <div id="adminCatsList" class="admin-list"></div>
    </section>

    <section id="tab-products" class="admin-section" style="display:none">
        <div class="section-header">
            <h2 class="section-title">Gestión de Productos</h2>
            <button class="btn-add" id="btnAddProduct">
                <span class="btn-icon">+</span>
                Agregar Producto
            </button>
        </div>
        <div id="adminProductsList" class="admin-list"></div>
    </section>

    <section id="tab-settings" class="admin-section" style="display:none">
        <div class="section-header">
            <h2 class="section-title">Configuración</h2>
        </div>
        <div class="settings-grid">
            <div class="setting-item">
                <label class="setting-label">Nombre del negocio</label>
                <input class="setting-input" id="businessName" placeholder="Mi Restaurante">
            </div>
            <div class="setting-item">
                <label class="setting-label">IVA (%)</label>
                <input class="setting-input" id="taxRate" type="number" value="19" min="0" max="100">
            </div>
        </div>
        <div class="settings-actions">
            <button class="btn-primary" id="btnSaveSettings">
                <span class="btn-icon">💾</span>
                Guardar
            </button>
        </div>
        
        <div class="users-section">
            <div class="section-header">
                <h3 class="subsection-title">Gestión de Usuarios</h3>
                <button class="btn-add" id="btnAddUser">
                    <span class="btn-icon">+</span>
                    Agregar Usuario
                </button>
            </div>
            <div id="adminUsersList" class="admin-list"></div>
        </div>
    </section>
</main>

<!-- Modal para agregar/editar usuario -->
<div id="userModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Agregar Usuario</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form id="userForm">
            <input type="hidden" id="userId" name="id">
            <div class="form-group">
                <label for="username">Usuario:</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="role">Rol:</label>
                <select id="role" name="role" required>
                    <option value="CASHIER">Cajero</option>
                    <option value="KITCHEN">Cocina</option>
                    <option value="ADMIN">Administrador</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" id="cancelUser">Cancelar</button>
                <button type="submit" class="btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para agregar/editar producto -->
<div id="productModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="productModalTitle">Agregar Producto</h3>
            <button class="modal-close" id="closeProductModal">&times;</button>
        </div>
        <form id="productForm">
            <input type="hidden" id="productId" name="id">
            <div class="form-group">
                <label for="productName">Nombre del producto:</label>
                <input type="text" id="productName" name="name" required>
            </div>
            <div class="form-group">
                <label for="productDescription">Descripción:</label>
                <textarea id="productDescription" name="description" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label for="productCategory">Categoría:</label>
                <select id="productCategory" name="category_id" required>
                    <option value="">Seleccionar categoría</option>
                </select>
            </div>
            <div class="form-group">
                <label for="productPrice">Precio (CLP):</label>
                <input type="number" id="productPrice" name="price_clp" min="0" required>
            </div>
            <div class="form-group">
                <label for="productStock">Stock:</label>
                <input type="number" id="productStock" name="stock" min="0" value="0">
            </div>
            <div class="form-group">
                <label for="productImage">URL de imagen:</label>
                <input type="url" id="productImage" name="image_url" placeholder="https://ejemplo.com/imagen.jpg">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" id="cancelProduct">Cancelar</button>
                <button type="submit" class="btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para agregar/editar categoría -->
<div id="categoryModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="categoryModalTitle">Agregar Categoría</h3>
            <button class="modal-close" id="closeCategoryModal">&times;</button>
        </div>
        <form id="categoryForm">
            <input type="hidden" id="categoryId" name="id">
            <div class="form-group">
                <label for="categoryName">Nombre de la categoría:</label>
                <input type="text" id="categoryName" name="name" required placeholder="Ej: Bebidas, Comida, Postres">
            </div>
            <div class="form-group">
                <label for="categoryPosition">Posición:</label>
                <input type="number" id="categoryPosition" name="position" min="1" value="1" placeholder="1">
                <small class="form-help">Las posiciones deben ser únicas. Se sugiere la siguiente posición disponible.</small>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" id="cancelCategory">Cancelar</button>
                <button type="submit" class="btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>

<?php require 'footer.php'; ?>


