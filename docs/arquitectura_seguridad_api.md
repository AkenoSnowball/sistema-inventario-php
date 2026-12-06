# Arquitectura de Seguridad, Control de Acceso (RBAC) y API REST

**Sistema:** INVENTO — Sistema de Gestión de Inventario (`sistema-inventario-php`)  
**Versión:** `v2.0`  
**Stack:** PHP 8.3 · MariaDB/MySQL (**MySQLi**) · Apache  

---

## 1. Modelo de Seguridad e Integridad de Datos

### A. Protección contra Inyección SQL e Integridad (`productos/crear.php`)
* **Consultas preparadas (*Prepared Statements*):** Todas las operaciones con datos del usuario utilizan sentencias preparadas nativas con **MySQLi** (`prepare`, `bind_param`, `execute`), aislando los parámetros de la estructura SQL.
* **Control de duplicados a nivel de motor:** Captura controlada de excepciones por violación de la restricción `UNIQUE` en la columna `codigo`, devolviendo un mensaje claro al usuario (*"Ya existe un producto con ese código"*) sin exponer trazas internas de la base de datos.
* **Trazabilidad automática de inventario (RF02):** Al registrar un nuevo producto con `stock > 0`, el sistema inserta de forma automática el movimiento inicial de tipo `entrada` en la tabla `movimientos` vinculado al usuario autenticado.

### B. Codificación de Base de Datos (`bd_inventario.sql`)
* El esquema inicial incorpora `SET NAMES utf8mb4;` para garantizar soporte completo de caracteres especiales y acentos (como `contraseña`) independientemente de la configuración regional del servidor o cliente.

---

## 2. Control de Acceso Basado en Roles (RBAC)

El sistema exige una sesión activa (`PHPSESSID`) tanto en las vistas web como en los endpoints de la API REST:

| Módulo / Recurso | Sin Sesión | Rol `Empleado` | Rol `Admin` |
| :--- | :---: | :---: | :---: |
| **Interfaz Web — Consulta de inventario** | Redirige a Login | ✅ Permitido | ✅ Permitido |
| **Interfaz Web — Crear / Editar / Eliminar** | Redirige a Login | ❌ Denegado | ✅ Permitido |
| **API REST — `GET /API/productos.php`** | `401 Unauthorized` | ✅ `200 OK` | ✅ `200 OK` |
| **API REST — `POST`, `PUT`, `DELETE`** | `401 Unauthorized` | ❌ `403 Forbidden` | ✅ Permitido (`200`/`201`) |

---

## 3. Especificación de la API REST (`API/productos.php`)

### Autenticación
* Requiere cookie de sesión válida (`Cookie: PHPSESSID=<token>`) generada tras iniciar sesión en el sistema web.

### Códigos de Estado HTTP
* **`200 OK`:** Consulta o actualización procesada correctamente.
* **`201 Created`:** Nuevo producto registrado en la base de datos.
* **`400 Bad Request`:** Payload JSON o parámetros incompletos / inválidos.
* **`401 Unauthorized`:** Petición sin cookie de sesión válida.
* **`403 Forbidden`:** Sesión activa correspondiente a un usuario con rol `Empleado` intentando ejecutar operaciones de escritura.
* **`404 Not Found`:** El recurso o identificador solicitado no existe.
* **`409 Conflict`:** Intento de inserción con un `codigo` de producto ya existente.

---

## 4. Matriz de Validación Funcional y Seguridad (QA)

| ID | Caso de Prueba | Endpoint / Acción | Resultado Esperado | Resultado Verificado | Estado |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **CP-01** | Acceso a API sin sesión activa | `GET /API/productos.php` (Sin cookie) | `HTTP/1.1 401 Unauthorized` | [`HTTP/1.1 401 Unauthorized`](assets/prueba_401.png) | ✅ Aprobado |
| **CP-02** | Consulta autenticada de inventario | `GET /API/productos.php` (`Empleado`) | `HTTP/1.1 200 OK` + JSON | `HTTP/1.1 200 OK` (436 bytes) | ✅ Aprobado |
| **CP-03** | Registro de producto vía API | `POST /API/productos.php` (`Admin`) | `HTTP/1.1 201 Created` | [`HTTP/1.1 201 Created`](assets/prueba_201.png) (`id: 9`, `SSD-500`) | ✅ Aprobado |
| **CP-04** | Bloqueo de escritura por rol | `POST /API/productos.php` (`Empleado`) | `HTTP/1.1 403 Forbidden` | `HTTP/1.1 403 Forbidden` | ✅ Aprobado |
| **CP-05** | Alta web con stock inicial `> 0` | `productos/crear.php` (`Admin`) | Producto creado + movimiento `entrada` | Verificado en inventario e historial | ✅ Aprobado |

---

## 5. Hoja de Ruta Técnica (*Roadmap*)
* **Gestión de Proveedores:** CRUD completo de proveedores y vinculación relacional con el catálogo de productos.
* **Alertas de Stock Crítico:** Definición de umbral mínimo por producto y notificaciones visuales en el panel principal (*Dashboard*).
