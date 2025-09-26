git branch -M main# Sistema POS (Point of Sale)

Un sistema de punto de venta completo desarrollado con PHP, JavaScript y MySQL, diseñado para restaurantes y comercios.

## 🚀 Características

- **Gestión de Productos**: Crear, editar y administrar productos con categorías
- **Carrito de Compras**: Sistema dinámico en tiempo real
- **Módulo de Administración**: Panel completo con roles de usuario
- **Panel de Cocina**: Seguimiento de pedidos en tiempo real
- **Generación de Comprobantes**: Recibos automáticos con información detallada
- **Interfaz Responsiva**: Diseño adaptativo para diferentes dispositivos
- **Sistema de Roles**: Administrador, Cajero y Cocina

## 🛠️ Tecnologías Utilizadas

- **Backend**: PHP 7.4+ con arquitectura MVC
- **Frontend**: JavaScript vanilla, HTML5, CSS3
- **Base de Datos**: MySQL
- **Diseño**: CSS Grid, Flexbox, diseño responsivo
- **Fuentes**: Inter (Google Fonts)

## 📋 Requisitos del Sistema

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor web (Apache/Nginx)
- XAMPP/WAMP/LAMP (recomendado para desarrollo)

## 🚀 Instalación

1. **Clona el repositorio**:
   ```bash
   git clone https://github.com/Sebvstiann/POS.git
   cd POS
   ```

2. **Configura la base de datos**:
   - Importa el archivo `pos_db.sql` en tu servidor MySQL
   - Actualiza la configuración en `config/Config.php`

3. **Configura el servidor web**:
   - Coloca el proyecto en la carpeta `htdocs` (XAMPP) o `www` (WAMP)
   - Asegúrate de que el servidor web apunte al directorio del proyecto

4. **Accede al sistema**:
   - Abre tu navegador y ve a `http://localhost/POS`
   - Usa las credenciales por defecto para iniciar sesión

## 📱 Capturas de Pantalla

### Dashboard Principal
![Dashboard](screenshots/dashboard.png)

### Panel de Administración
![Admin Panel](screenshots/admin.png)

### Carrito de Compras
![Shopping Cart](screenshots/cart.png)

## 🎯 Funcionalidades Principales

### Para Administradores
- Gestión completa de productos y categorías
- Administración de usuarios y roles
- Configuración del sistema
- Visualización de reportes

### Para Cajeros
- Procesamiento de ventas
- Gestión del carrito de compras
- Generación de comprobantes
- Consulta de pedidos

### Para Cocina
- Visualización de pedidos pendientes
- Actualización de estados de pedidos
- Seguimiento en tiempo real

## 🔧 Configuración

### Base de Datos
Edita el archivo `config/Config.php` con tus credenciales:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'pos_database');
define('DB_USER', 'tu_usuario');
define('DB_PASS', 'tu_contraseña');
```

### Personalización
- **IVA**: Modifica la variable `TAX_RATE` en `assets/js/pos.js`
- **Colores**: Personaliza las variables CSS en `assets/css/pos.css`
- **Configuración**: Ajusta parámetros en `config/Config.php`

## 📊 Estructura del Proyecto

```
POS/
├── assets/
│   ├── css/          # Estilos del sistema
│   └── js/           # JavaScript del frontend
├── config/           # Configuración de la base de datos
├── controllers/      # Controladores MVC
├── models/           # Modelos de datos
├── views/            # Vistas del sistema
├── utils/            # Utilidades y helpers
└── pos_db.sql        # Estructura de la base de datos
```

## 🤝 Contribuciones

Las contribuciones son bienvenidas. Para contribuir:

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

## 📝 Licencia

Este proyecto está bajo la Licencia MIT. Ver el archivo `LICENSE` para más detalles.

## 👨‍💻 Autor

**Sebastian**
- GitHub: [@Sebvstiann](https://github.com/Sebvstiann)
- LinkedIn: https://www.linkedin.com/in/sebastian-schafer-272046306/

## 🙏 Agradecimientos

- Inter font family por Google Fonts
- Comunidad de desarrolladores PHP
- Inspiración de sistemas POS existentes

---

⭐ Si te gusta este proyecto, ¡dale una estrella en GitHub!
