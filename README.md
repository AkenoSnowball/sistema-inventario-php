<div align="center">
  <img src="docs/assets/logo.gif" alt="Logo animado INVENTO" width="260"/>
  <h1>INVENTO — Sistema de Control de Inventario y API REST</h1>
  <p>
    Aplicación web y API RESTful desarrollada en <strong>PHP 8.3</strong> y <strong>MariaDB / MySQL</strong> para la gestión de stock, trazabilidad de movimientos y control de acceso basado en roles (RBAC).
  </p>
</div>

---

## 🎥 Presentación y Demostración del Sistema

Haz clic en la imagen para ver el video de presentación del proyecto en YouTube:

<div align="center">
  <a href="https://youtu.be/GGAqCgRROKw" target="_blank">
    <img src="https://youtube.com" alt="Ver video de presentación de INVENTO en YouTube" width="720"/>
  </a>
</div>

---

## 🖥️ Vistas del Sistema

| Panel Principal (Dashboard) | Gestión de Inventario |
| :---: | :---: |
| <img src="docs/assets/dashboard.png" alt="Dashboard INVENTO" width="420"/> | <img src="docs/assets/inventario_productos.png" alt="Listado de Productos" width="420"/> |

| Registro de Productos y Stock Inicial | Esquema de Base de Datos (`utf8mb4`) |
| :---: | :---: |
| <img src="docs/assets/registrar_producto.png" alt="Registrar Producto" width="420"/> | <img src="docs/assets/base_datos_phpmyadmin.png" alt="Base de datos en phpMyAdmin" width="420"/> |

---

## 🏗️ Arquitectura y Decisiones Técnicas

* **Seguridad contra Inyección SQL:** Uso estricto de consultas preparadas (*Prepared Statements*) en todas las operaciones de lectura y escritura tanto en la interfaz web (`productos/crear.php`) como en la API.
* **Control de Acceso Basado en Roles (RBAC):**
  * **`Admin`:** Gestión completa de productos (crear, editar, eliminar), registro de stock inicial y control total sobre los endpoints de la API.
  * **`Empleado`:** Consulta de inventario y registro de movimientos operativos; acceso restringido a operaciones de escritura vía API (`403 Forbidden`).
* **Trazabilidad de Stock (RF02):** Al registrar un producto con stock inicial mayor a `0`, el sistema genera automáticamente un registro de entrada en el historial de movimientos.
* **Integridad de Datos:** Configuración explícita de codificación `utf8mb4` en el script SQL (`bd_inventario.sql`) para evitar corrupción de caracteres especiales.

---

## 🔌 Documentación de la API REST (`/API/productos.php`)

La API requiere autenticación mediante cookie de sesión activa (`PHPSESSID`) y responde en formato `application/json`.

| Método | Endpoint | Rol Requerido | Descripción | Códigos HTTP |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/API/productos.php` | `Admin` / `Empleado` | Lista todos los productos registrados | `200`, `401` |
| `POST` | `/API/productos.php` | `Admin` | Crea un nuevo producto | `201`, `400`, `401`, `403`, `409` |
| `PUT` | `/API/productos.php` | `Admin` | Actualiza datos de un producto existente | `200`, `400`, `401`, `403`, `404` |
| `DELETE` | `/API/productos.php` | `Admin` | Elimina un producto por ID | `200`, `401`, `403`, `404` |

### Ejemplo de verificación con `curl`

```bash
# 1. Petición sin sesión (Devuelve 401 Unauthorized)
curl -i -X GET http://localhost/inventario/API/productos.php

# 2. Petición autenticada con rol Empleado intentando crear (Devuelve 403 Forbidden)
curl -i -X POST http://localhost/inventario/API/productos.php \
  -H "Content-Type: application/json" \
  -H "Cookie: PHPSESSID=tu_session_id" \
  -d '{"nombre":"Teclado","codigo":"TEC-01","precio":25.00,"stock":10}'
```

---

## ⚙️ Instalación en Entorno Local

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com
   ```
2. **Base de datos:**
   * Crea una base de datos llamada `bd_inventario` en MariaDB o MySQL.
   * Importa el archivo `bd_inventario.sql` ubicado en la raíz del proyecto.
3. **Despliegue:**
   * Ubica la carpeta del proyecto en el directorio raíz de tu servidor web (`/var/www/html/inventario` en Apache/Linux o `htdocs/inventario` en XAMPP) y accede a `http://localhost/inventario`.

---

## 📂 Documentación Adicional
* [Bitácora 4: Auditoría de Seguridad y Matriz de Pruebas API](docs/bitacora_4.md)
* [Diagramas UML: Casos de Uso, Clases y Secuencia](docs/diagramas_uml.md)
* [Tablero Kanban del Proyecto (GitHub Projects)](https://github.com)

---

## 👤 Autor
**J.P. Ospina C.** — [GitHub @AkenoSnowball](https://github.com)
