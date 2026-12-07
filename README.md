<div align="center">
  <img src="docs/assets/logo.gif" alt="Logo animado INVENTO" width="260"/>
  <h1>INVENTO — Sistema de Control de Inventario y API REST</h1>
  <p>
    Aplicación web y API RESTful desarrollada en <strong>PHP 8.3</strong> y <strong>MariaDB / MySQL</strong> para la gestión de stock, trazabilidad de movimientos y control de acceso basado en roles (RBAC).
  </p>
</div>

---

## 🎥 Presentación y Demostración del Sistema

* 🎬 **[Ver Video de Presentación y Demostración Funcional en YouTube](https://youtu.be/GGAqCgRROKw?si=ilWaKMUjisd6tUjs)**

---

## 🖥️ Vistas del Sistema

| Panel Principal y Alertas de Stock | Gestión de Inventario |
| :---: | :---: |
| <img src="docs/assets/dashboard.png" alt="Dashboard INVENTO y Alertas" width="400"/> | <img src="docs/assets/inventario_productos.png" alt="Listado de Productos" width="400"/> |

| Registro de Producto (Stock Inicial y Mínimo) | Módulo de Proveedores |
| :---: | :---: |
| <img src="docs/assets/registrar_producto.png" alt="Registrar Producto" width="400"/> | <img src="docs/assets/proveedores.png" alt="Módulo de Proveedores" width="400"/> |

---

## 🏗️ Arquitectura y Decisiones Técnicas

* **Seguridad contra Inyección SQL:** Uso estricto de consultas preparadas (*Prepared Statements*) en todas las operaciones con datos del usuario tanto en la interfaz web (`productos/crear.php`) como en la API.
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
   git clone https://github.com/AkenoSnowball/sistema-inventario-php.git
   ```
2. **Base de datos:**
   * Crea una base de datos llamada `bd_inventario` en MariaDB o MySQL.
   * Importa el archivo `bd_inventario.sql` ubicado en la raíz del proyecto.
3. **Despliegue:**
   * Ubica la carpeta del proyecto en el directorio raíz de tu servidor web (`/var/www/html/inventario` en Apache/Linux o `htdocs/inventario` en XAMPP) y accede a `http://localhost/inventario`.

---

> ⚠️ **Nota de seguridad:** las credenciales de prueba de `bd_inventario.sql` (como `Admin1234!`) son solo para entornos locales; cámbialas tras el primer ingreso.

## 🚚 Proveedores y Alertas de Bajo Inventario (Sprint 2)

* **Módulo de Proveedores (`/proveedores`):** CRUD con nombre, NIT (único), teléfono, correo y dirección. `Admin` gestiona; `Empleado` solo consulta.
* **Stock mínimo por producto:** cada producto tiene su propio `stock_minimo` (por defecto `5`). Hay alerta cuando `stock < stock_minimo`.
* **Alertas visibles:** tarjeta y panel de alertas en el inicio (con el proveedor para reponer), banner y filtro `?filtro=bajo` en el listado, y aviso al registrar una salida que deja el producto bajo su mínimo.
* **Relación producto–proveedor:** un proveedor por producto (opcional). Si se elimina un proveedor, sus productos quedan "Sin asignar" (`ON DELETE SET NULL`).
* **API:** `GET /API/productos.php?bajo=1` devuelve solo los productos en alerta; `POST` y `PUT` aceptan `stock_minimo` y `proveedor_id`.
* **Base de datos ya instalada:** ejecutar `sudo mariadb < db/migracion_sprint2.sql` (no borra datos y puede repetirse).

---

## 📂 Documentación Adicional
* [Arquitectura de Seguridad, Control de Acceso (RBAC) y API REST](docs/arquitectura_seguridad_api.md)
* [Diagramas UML: Casos de Uso, Clases y Secuencia](docs/diagramas_uml.md)
* [Sprint 2: Proveedores, stock mínimo y alertas (modelo, reglas y pruebas)](docs/sprint2_proveedores_alertas.md)
* [Tablero Kanban del Proyecto (GitHub Projects)](https://github.com/users/AkenoSnowball/projects/1)

---

## 👤 Autor
**J.P. Ospina C.** — [GitHub @AkenoSnowball](https://github.com/AkenoSnowball)
