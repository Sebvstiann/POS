(function(){
  const fmt = n => new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP',maximumFractionDigits:0}).format(n);

  function show(tab){
    document.querySelectorAll('.admin-section').forEach(s=>s.style.display='none');
    document.getElementById('tab-'+tab).style.display='block';
    document.querySelectorAll('.admin-tab').forEach(t=>t.classList.remove('active'));
    const btn = document.querySelector('.admin-tab[data-tab="'+tab+'"]'); 
    if(btn) {
      btn.classList.add('active');
      // Animate indicator
      const indicator = document.querySelector('.tab-indicator');
      const tabRect = btn.getBoundingClientRect();
      const containerRect = btn.parentElement.getBoundingClientRect();
      const left = tabRect.left - containerRect.left;
      const width = tabRect.width;
      indicator.style.transform = `translateX(${left}px)`;
      indicator.style.width = `${width}px`;
    }
  }

  function createCategoryItem(cat) {
    return `
      <div class="category-item">
        <div class="category-info">
          <span class="category-name">${cat.name}</span>
          <span class="status-tag ${cat.active ? 'active' : 'inactive'}">${cat.active ? 'Activa' : 'Inactiva'}</span>
        </div>
        <div class="category-actions">
          <button class="toggle-switch ${cat.active ? 'active' : ''}" data-category-id="${cat.id}">
            ${cat.active ? 'Desactivar' : 'Activar'}
          </button>
          <div class="menu-container">
            <button class="menu-button" data-category-id="${cat.id}" title="Opciones">
              <span>⋮</span>
            </button>
            <div class="menu-dropdown" style="display: none;">
              <button class="menu-item edit-item" data-category-id="${cat.id}">
                <span>✏️</span> Editar
              </button>
              <button class="menu-item delete-item" data-category-id="${cat.id}">
                <span>🗑️</span> Eliminar
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
  }

  function createProductItem(prod) {
    return `
      <div class="product-item">
        <div class="product-image">
          <img src="${prod.image_url || 'https://via.placeholder.com/80x80?text=' + encodeURIComponent(prod.name)}" alt="${prod.name}">
        </div>
        <div class="product-info">
          <div class="product-name">${prod.name}</div>
          <div class="product-details">${prod.category_name} • ${fmt(prod.price_clp)}</div>
        </div>
        <div class="product-status">
          <span class="status-tag ${prod.active ? 'active' : 'inactive'}">${prod.active ? 'Activo' : 'Inactivo'}</span>
        </div>
        <div class="product-actions">
          <button class="toggle-switch ${prod.active ? 'active' : ''}" data-product-id="${prod.id}">
            ${prod.active ? 'Desactivar' : 'Activar'}
          </button>
          <div class="menu-container">
            <button class="menu-button" data-product-id="${prod.id}" title="Opciones">
              <span>⋮</span>
            </button>
            <div class="menu-dropdown" style="display: none;">
              <button class="menu-item edit-item" data-product-id="${prod.id}">
                <span>✏️</span> Editar
              </button>
              <button class="menu-item delete-item" data-product-id="${prod.id}">
                <span>🗑️</span> Eliminar
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
  }

  function createUserItem(user) {
    const roleColors = {
      'ADMIN': '#dc3545',
      'CASHIER': '#22c55e', 
      'KITCHEN': '#ffc107'
    };
    const roleNames = {
      'ADMIN': 'Administrador',
      'CASHIER': 'Cajero',
      'KITCHEN': 'Cocina'
    };
    const initials = user.username.substring(0, 2).toUpperCase();
    
    return `
      <div class="user-item">
        <div class="user-info">
          <div class="user-avatar">${initials}</div>
          <div class="user-details">
            <div class="user-name">${user.username}</div>
            <div class="user-email">${user.email}</div>
          </div>
        </div>
        <div class="user-role" style="color: white; font-weight: bold;">${roleNames[user.role] || user.role}</div>
        <div class="user-actions">
          <div class="menu-container">
            <button class="menu-button" data-user-id="${user.id}" title="Opciones">
              <span>⋮</span>
            </button>
            <div class="menu-dropdown" style="display: none;">
              <button class="menu-item edit-item" data-user-id="${user.id}">
                <span>✏️</span> Editar
              </button>
              <button class="menu-item delete-item" data-user-id="${user.id}">
                <span>🗑️</span> Eliminar
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
  }

  async function loadCategories() {
    try {
      const response = await fetch('?admin_api=categories');
      const data = await response.json();
      const catsList = document.getElementById('adminCatsList');
      if(catsList && data.categories) {
        catsList.innerHTML = data.categories.map(createCategoryItem).join('');
      }
    } catch (e) {
      console.error('Error loading categories:', e);
    }
  }

  async function loadProducts() {
    try {
      const response = await fetch('?admin_api=products');
      const data = await response.json();
      const prodsList = document.getElementById('adminProductsList');
      if(prodsList && data.products) {
        prodsList.innerHTML = data.products.map(createProductItem).join('');
      }
    } catch (e) {
      console.error('Error loading products:', e);
    }
  }

  async function loadUsers() {
    try {
      const response = await fetch('?admin_api=users');
      const data = await response.json();
      const usersList = document.getElementById('adminUsersList');
      if(usersList && data.users) {
        usersList.innerHTML = data.users.map(createUserItem).join('');
      }
    } catch (e) {
      console.error('Error loading users:', e);
    }
  }

  document.addEventListener('click', async (e)=>{
    const tab = e.target.closest('.admin-tab');
    if(tab){ 
      show(tab.dataset.tab);
      if(tab.dataset.tab === 'products') loadProducts();
      if(tab.dataset.tab === 'settings') loadUsers();
    }
    
    const toggle = e.target.closest('.toggle-switch');
    if(toggle) {
      const isActive = toggle.classList.contains('active');
      const newStatus = !isActive;
      
      // Actualizar visualmente
      toggle.classList.toggle('active');
      toggle.textContent = newStatus ? 'Desactivar' : 'Activar';
      
      // Determinar el tipo de elemento y actualizar en BD
      if(toggle.dataset.productId) {
        updateProductStatus(toggle.dataset.productId, newStatus);
      } else if(toggle.dataset.categoryId) {
        updateCategoryStatus(toggle.dataset.categoryId, newStatus);
      }
    }
    
    // Manejar clic en el botón de menú
    const menuButton = e.target.closest('.menu-button');
    if(menuButton) {
      // Cerrar otros menús abiertos
      document.querySelectorAll('.menu-dropdown').forEach(dropdown => {
        if(dropdown !== menuButton.nextElementSibling) {
          dropdown.style.display = 'none';
        }
      });
      
      // Toggle del menú actual
      const dropdown = menuButton.nextElementSibling;
      dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    }

    // Manejar clic en opciones del menú
    const editItem = e.target.closest('.edit-item');
    if(editItem) {
      if(editItem.dataset.userId) {
        // Editar usuario
        const userId = editItem.dataset.userId;
        const userItem = editItem.closest('.user-item');
        const username = userItem.querySelector('.user-name').textContent;
        const email = userItem.querySelector('.user-email').textContent;
        const role = userItem.querySelector('.user-role').textContent;
        
        const roleMap = {
          'Administrador': 'ADMIN',
          'Cajero': 'CASHIER', 
          'Cocina': 'KITCHEN'
        };
        
        const user = {
          id: userId,
          username: username,
          email: email,
          role: roleMap[role] || role
        };
        
        showUserModal(user);
      } else if(editItem.dataset.productId) {
        // Editar producto: obtener datos completos antes de abrir modal
        const productId = editItem.dataset.productId;
        try {
          const fullProduct = await getProductById(productId);
          if(fullProduct) {
            await showProductModal(fullProduct);
          } else {
            // fallback mínimo si no se encuentra
            const productItem = editItem.closest('.product-item');
            const productName = productItem?.querySelector('.product-name')?.textContent || '';
            showProductModal({ id: productId, name: productName });
          }
        } catch(err){
          console.error('Error al cargar producto:', err);
          alert('No se pudieron cargar los datos del producto.');
        }
      } else if(editItem.dataset.categoryId) {
        // Editar categoría: obtener datos completos (incluida posición)
        const categoryId = editItem.dataset.categoryId;
        try {
          const fullCategory = await getCategoryById(categoryId);
          if(fullCategory) {
            showCategoryModal(fullCategory);
          } else {
            const categoryItem = editItem.closest('.category-item');
            const categoryName = categoryItem?.querySelector('.category-name')?.textContent || '';
            showCategoryModal({ id: categoryId, name: categoryName });
          }
        } catch(err){
          console.error('Error al cargar categoría:', err);
          alert('No se pudieron cargar los datos de la categoría.');
        }
      }
      
      // Cerrar el menú
      editItem.closest('.menu-dropdown').style.display = 'none';
    }

    const deleteItem = e.target.closest('.delete-item');
    if(deleteItem) {
      if(deleteItem.dataset.userId) {
        // Eliminar usuario
        const userId = deleteItem.dataset.userId;
        deleteUser(userId);
      } else if(deleteItem.dataset.productId) {
        // Eliminar producto
        const productId = deleteItem.dataset.productId;
        if(confirm('¿Eliminar este producto?')) {
          deleteProduct(productId);
        }
      } else if(deleteItem.dataset.categoryId) {
        // Eliminar categoría
        const categoryId = deleteItem.dataset.categoryId;
        if(confirm('¿Eliminar esta categoría?')) {
          deleteCategory(categoryId);
        }
      }
      
      // Cerrar el menú
      deleteItem.closest('.menu-dropdown').style.display = 'none';
    }

  });

  // Helpers para obtener datos completos antes de editar
  async function getProductById(productId){
    try {
      // Preferir endpoint por id si existe
      const byId = await fetch(`?admin_api=product&id=${encodeURIComponent(productId)}`);
      if (byId.ok) {
        const data = await byId.json();
        if (data && (data.product || data.id)) {
          return data.product || data;
        }
      }
    } catch(_) { /* continuar con fallback */ }

    // Fallback: traer todos y buscar
    try {
      const res = await fetch('?admin_api=products');
      const data = await res.json();
      const list = data.products || [];
      return list.find(p => String(p.id) === String(productId));
    } catch(err){
      console.error('getProductById fallback error:', err);
      return null;
    }
  }

  async function getCategoryById(categoryId){
    try {
      // Preferir endpoint por id si existe
      const byId = await fetch(`?admin_api=category&id=${encodeURIComponent(categoryId)}`);
      if (byId.ok) {
        const data = await byId.json();
        if (data && (data.category || data.id)) {
          return data.category || data;
        }
      }
    } catch(_) { /* continuar con fallback */ }

    // Fallback: traer todas y buscar
    try {
      const res = await fetch('?admin_api=categories');
      const data = await res.json();
      const list = data.categories || [];
      return list.find(c => String(c.id) === String(categoryId));
    } catch(err){
      console.error('getCategoryById fallback error:', err);
      return null;
    }
  }

  // Modal functions
  function showUserModal(user = null) {
    const modal = document.getElementById('userModal');
    const form = document.getElementById('userForm');
    const title = document.getElementById('modalTitle');
    
    if (user) {
      title.textContent = 'Editar Usuario';
      document.getElementById('userId').value = user.id;
      document.getElementById('username').value = user.username;
      document.getElementById('email').value = user.email;
      document.getElementById('role').value = user.role;
      document.getElementById('password').required = false;
      document.getElementById('password').placeholder = 'Dejar vacío para mantener la contraseña actual';
    } else {
      title.textContent = 'Agregar Usuario';
      form.reset();
      document.getElementById('password').required = true;
      document.getElementById('password').placeholder = '';
    }
    
    modal.style.display = 'flex';
  }

  function hideUserModal() {
    document.getElementById('userModal').style.display = 'none';
  }

  async function saveUser(formData) {
    try {
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      
      if (result.success) {
        alert(result.message);
        hideUserModal();
        loadUsers(); // Recargar lista
      } else {
        alert('Error: ' + result.message);
      }
    } catch (e) {
      alert('Error al guardar usuario: ' + e.message);
    }
  }

  async function deleteProduct(productId, force = false) {
    try {
      const formData = new FormData();
      formData.append('admin_action', 'delete_product');
      formData.append('id', productId);
      if (force) {
        formData.append('force', 'true');
      }
      
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      
      if (result.success) {
        alert(result.message);
        loadProducts(); // Recargar lista
      } else {
        // Si no se puede eliminar porque está en uso, ofrecer eliminación forzada
        if (result.message.includes('está siendo usado')) {
          if (confirm(result.message + '\n\n¿Desea eliminar forzadamente? Esto eliminará también las referencias en pedidos.')) {
            await deleteProduct(productId, true);
          }
        } else {
          alert('Error: ' + result.message);
        }
      }
    } catch (e) {
      alert('Error al eliminar producto: ' + e.message);
    }
  }

  async function deleteCategory(categoryId) {
    try {
      const formData = new FormData();
      formData.append('admin_action', 'delete_category');
      formData.append('id', categoryId);
      
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      
      if (result.success) {
        alert(result.message);
        loadCategories(); // Recargar lista
      } else {
        alert('Error: ' + result.message);
      }
    } catch (e) {
      console.error('Error al eliminar categoría:', e);
      alert('Error al eliminar categoría: ' + e.message);
    }
  }

  async function updateProductStatus(productId, isActive) {
    try {
      const formData = new FormData();
      formData.append('admin_action', 'update_product_status');
      formData.append('id', productId);
      formData.append('active', isActive ? '1' : '0');
      
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      
      if (result.success) {
        // Actualizar la etiqueta de estado visualmente
        const productItem = document.querySelector(`[data-product-id="${productId}"]`).closest('.product-item');
        const statusTag = productItem.querySelector('.status-tag');
        const toggleButton = productItem.querySelector('.toggle-switch');
        
        if (statusTag) {
          statusTag.textContent = isActive ? 'Activo' : 'Inactivo';
          statusTag.className = `status-tag ${isActive ? 'active' : 'inactive'}`;
        }
        
        if (toggleButton) {
          toggleButton.textContent = isActive ? 'Desactivar' : 'Activar';
        }
      } else {
        // Si hay error, revertir el cambio visual
        const toggle = document.querySelector(`[data-product-id="${productId}"]`);
        if (toggle) {
          toggle.classList.toggle('active');
          toggle.textContent = !isActive ? 'Desactivar' : 'Activar';
        }
        alert('Error: ' + result.message);
      }
    } catch (e) {
      // Si hay error, revertir el cambio visual
      const toggle = document.querySelector(`[data-product-id="${productId}"]`);
      if (toggle) {
        toggle.classList.toggle('active');
        toggle.textContent = !isActive ? 'Desactivar' : 'Activar';
      }
      alert('Error al actualizar estado del producto: ' + e.message);
    }
  }

  async function updateCategoryStatus(categoryId, isActive) {
    try {
      const formData = new FormData();
      formData.append('admin_action', 'update_category_status');
      formData.append('id', categoryId);
      formData.append('active', isActive ? '1' : '0');
      
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      
      if (result.success) {
        // Actualizar la interfaz visualmente
        const categoryItem = document.querySelector(`[data-category-id="${categoryId}"]`).closest('.category-item');
        const statusTag = categoryItem.querySelector('.status-tag');
        const toggleButton = categoryItem.querySelector('.toggle-switch');
        
        if (statusTag) {
          statusTag.textContent = isActive ? 'Activa' : 'Inactiva';
          statusTag.className = `status-tag ${isActive ? 'active' : 'inactive'}`;
        }
        
        if (toggleButton) {
          toggleButton.textContent = isActive ? 'Desactivar' : 'Activar';
        }
      } else {
        // Si hay error, revertir el cambio visual
        const toggle = document.querySelector(`[data-category-id="${categoryId}"]`);
        if (toggle) {
          toggle.classList.toggle('active');
          toggle.textContent = !isActive ? 'Desactivar' : 'Activar';
        }
        alert('Error: ' + result.message);
      }
    } catch (e) {
      // Si hay error, revertir el cambio visual
      const toggle = document.querySelector(`[data-category-id="${categoryId}"]`);
      if (toggle) {
        toggle.classList.toggle('active');
        toggle.textContent = !isActive ? 'Desactivar' : 'Activar';
      }
      alert('Error al actualizar estado de la categoría: ' + e.message);
    }
  }

  // Funciones para modal de categorías
  async function showCategoryModal(category = null) {
    const modal = document.getElementById('categoryModal');
    const form = document.getElementById('categoryForm');
    const title = document.getElementById('categoryModalTitle');
    
    if (category) {
      title.textContent = 'Editar Categoría';
      document.getElementById('categoryId').value = category.id;
      document.getElementById('categoryName').value = category.name;
      document.getElementById('categoryPosition').value = category.position || 1;
    } else {
      title.textContent = 'Agregar Categoría';
      form.reset();
      document.getElementById('categoryId').value = '';
      
      // Obtener la siguiente posición disponible
      try {
        const response = await fetch('?admin_api=categories');
        const data = await response.json();
        const existingPositions = data.categories.map(cat => parseInt(cat.position) || 0);
        const maxPosition = Math.max(...existingPositions, 0);
        document.getElementById('categoryPosition').value = maxPosition + 1;
      } catch (e) {
        document.getElementById('categoryPosition').value = 1;
      }
    }
    
    modal.style.display = 'flex';
  }

  function hideCategoryModal() {
    const modal = document.getElementById('categoryModal');
    modal.style.display = 'none';
    document.getElementById('categoryForm').reset();
  }

  async function saveCategory(formData) {
    try {
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      
      if (result.success) {
        alert(result.message);
        hideCategoryModal();
        loadCategories(); // Recargar lista
      } else {
        alert('Error: ' + result.message);
      }
    } catch (e) {
      alert('Error al guardar categoría: ' + e.message);
    }
  }

  // Funciones para modal de productos
  async function showProductModal(product = null) {
    const modal = document.getElementById('productModal');
    const form = document.getElementById('productForm');
    const title = document.getElementById('productModalTitle');
    
    // Cargar categorías
    await loadCategoriesForSelect();
    
    if (product) {
      title.textContent = 'Editar Producto';
      document.getElementById('productId').value = product.id;
      document.getElementById('productName').value = product.name;
      document.getElementById('productDescription').value = product.description || '';
      document.getElementById('productCategory').value = product.category_id;
      document.getElementById('productPrice').value = product.price_clp;
      document.getElementById('productStock').value = product.stock || 0;
      document.getElementById('productImage').value = product.image_url || '';
    } else {
      title.textContent = 'Agregar Producto';
      form.reset();
      document.getElementById('productId').value = '';
    }
    
    modal.style.display = 'flex';
  }

  function hideProductModal() {
    document.getElementById('productModal').style.display = 'none';
  }

  async function loadCategoriesForSelect() {
    try {
      const response = await fetch('?admin_api=categories');
      const data = await response.json();
      const select = document.getElementById('productCategory');
      
      // Limpiar opciones existentes excepto la primera
      select.innerHTML = '<option value="">Seleccionar categoría</option>';
      
      if (data.categories) {
        data.categories.forEach(cat => {
          if (cat.active) {
            const option = document.createElement('option');
            option.value = cat.id;
            option.textContent = cat.name;
            select.appendChild(option);
          }
        });
      }
    } catch (e) {
      console.error('Error loading categories:', e);
    }
  }

  async function saveProduct(formData) {
    try {
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      
      if (result.success) {
        alert(result.message);
        hideProductModal();
        loadProducts(); // Recargar lista
      } else {
        alert('Error: ' + result.message);
      }
    } catch (e) {
      alert('Error al guardar producto: ' + e.message);
    }
  }

  async function deleteUser(userId) {
    if (!confirm('¿Estás seguro de eliminar este usuario?')) return;
    
    try {
      const formData = new FormData();
      formData.append('user_action', 'delete');
      formData.append('id', userId);
      
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      
      if (result.success) {
        alert(result.message);
        loadUsers(); // Recargar lista
      } else {
        alert('Error: ' + result.message);
      }
    } catch (e) {
      alert('Error al eliminar usuario: ' + e.message);
    }
  }

  // Event listeners para modal
  document.getElementById('btnAddUser').addEventListener('click', () => showUserModal());
  document.getElementById('cancelUser').addEventListener('click', hideUserModal);
  document.querySelector('.modal-close').addEventListener('click', hideUserModal);
  
  // Event listeners para modal de productos
  document.getElementById('btnAddProduct').addEventListener('click', () => showProductModal());
  document.getElementById('cancelProduct').addEventListener('click', hideProductModal);
  document.getElementById('closeProductModal').addEventListener('click', hideProductModal);

  // Event listeners para modal de categorías
  document.getElementById('btnAddCat').addEventListener('click', () => showCategoryModal());
  document.getElementById('cancelCategory').addEventListener('click', hideCategoryModal);
  document.getElementById('closeCategoryModal').addEventListener('click', hideCategoryModal);
  document.getElementById('categoryForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('admin_action', formData.get('id') ? 'update_category' : 'create_category');
    await saveCategory(formData);
  });
  
  // Removido: cerrar modal al hacer clic fuera (solo se cierra con botón Cancelar)
  
  // Cerrar modal con tecla Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      hideUserModal();
    }
  });

  // Cerrar menús desplegables al hacer clic fuera
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.menu-container')) {
      document.querySelectorAll('.menu-dropdown').forEach(dropdown => {
        dropdown.style.display = 'none';
      });
    }
  });
  
  // Enviar formulario
  document.getElementById('userForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('user_action', formData.get('id') ? 'update' : 'create');
    await saveUser(formData);
  });

  // Enviar formulario de producto
  document.getElementById('productForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('admin_action', formData.get('id') ? 'update_product' : 'create_product');
    await saveProduct(formData);
  });

  // Funciones para configuración
  async function loadSettings() {
    try {
      const response = await fetch('?admin_api=settings');
      const data = await response.json();
      
      if (data.success && data.settings) {
        const businessNameInput = document.getElementById('businessName');
        const taxRateInput = document.getElementById('taxRate');
        
        if (businessNameInput) {
          businessNameInput.value = data.settings.business_name || 'Mi Restaurante';
        }
        if (taxRateInput) {
          taxRateInput.value = data.settings.tax_rate || '19';
        }
      }
    } catch (error) {
      console.error('Error cargando configuración:', error);
      // Cargar valores por defecto si hay error
      const businessNameInput = document.getElementById('businessName');
      const taxRateInput = document.getElementById('taxRate');
      
      if (businessNameInput) {
        businessNameInput.value = 'Mi Restaurante';
      }
      if (taxRateInput) {
        taxRateInput.value = '19';
      }
    }
  }

  async function saveSettings() {
    const businessName = document.getElementById('businessName').value;
    const taxRate = document.getElementById('taxRate').value;
    
    if (!businessName.trim()) {
      alert('El nombre del negocio es requerido');
      return;
    }
    
    if (taxRate < 0 || taxRate > 100) {
      alert('El IVA debe estar entre 0 y 100');
      return;
    }
    
    try {
      const formData = new FormData();
      formData.append('admin_action', 'update_settings');
      formData.append('business_name', businessName);
      formData.append('tax_rate', taxRate);
      
      const response = await fetch('', {
        method: 'POST',
        body: formData
      });
      
      const data = await response.json();
      
      if (data.success) {
        alert('Configuración guardada exitosamente');
        console.log('Configuración guardada:', { businessName, taxRate });
      } else {
        alert('Error al guardar configuración: ' + (data.message || 'Error desconocido'));
      }
    } catch (error) {
      console.error('Error guardando configuración:', error);
      alert('Error al guardar configuración: ' + error.message);
    }
  }

  // Event listeners para configuración
  document.addEventListener('click', (e) => {
    if (e.target.id === 'btnSaveSettings') {
      saveSettings();
    }
  });

  // Initialize
  loadCategories();
  
  // Cargar configuración cuando se muestre la pestaña de configuración
  document.addEventListener('click', (e) => {
    if (e.target.closest('.admin-tab[data-tab="settings"]')) {
      loadSettings();
    }
  });
  
  // Set initial indicator position
  setTimeout(() => {
    const activeTab = document.querySelector('.admin-tab.active');
    if(activeTab) {
      const indicator = document.querySelector('.tab-indicator');
      const tabRect = activeTab.getBoundingClientRect();
      const containerRect = activeTab.parentElement.getBoundingClientRect();
      const left = tabRect.left - containerRect.left;
      const width = tabRect.width;
      indicator.style.transform = `translateX(${left}px)`;
      indicator.style.width = `${width}px`;
    }
  }, 100);
})();


