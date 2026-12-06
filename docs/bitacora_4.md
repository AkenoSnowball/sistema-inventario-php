# Bitácora 4 — Seguridad, Control de Roles y Pruebas de API

**Proyecto:** Sistema de Inventario PHP (`sistema-inventario-php`)  
**Rama:** `v2.0`  
**Fecha:** 06 de diciembre de 2026  

---

## 1. Objetivos del Sprint / Iteración
1. Mitigar vulnerabilidades de inyección SQL mediante consultas preparadas (*Prepared Statements*).
2. Implementar control de acceso basado en roles (**Admin** vs. **Empleado**) en el módulo web y en la API REST.
3. Incorporar el registro de **Stock inicial** con trazabilidad automática en el historial de movimientos (RF02).
4. Asegurar la codificación UTF-8 (`utf8mb4`) en el script de base de datos `bd_inventario.sql`.
5. Validar los nuevos controles mediante pruebas funcionales y de seguridad HTTP.

---

## 2. Cambios Técnicos Implementados

### A. Módulo Web (`productos/crear.php`)
* **Consultas preparadas:** Se reemplazaron las consultas concatenadas por sentencias preparadas con PDO/MySQLi para evitar inyección SQL.
* **Control de acceso:** Restricción estricta de sesión activa y rol `Admin` (alineado con `editar.php` y `eliminar.php`).
* **Stock inicial (RF02):** Si el stock inicial ingresado es mayor a `0`, el sistema registra automáticamente un movimiento de tipo `entrada` en el historial.
* **Validación de duplicados:** Verificación previa del código de producto con mensaje controlado (*"Ya existe un producto con ese código"*).

### B. API REST (`API/productos.php`)
* **Autenticación por sesión (`PHPSESSID`):** Todas las peticiones requieren una sesión válida; de lo contrario, responde con `401 Unauthorized`.
* **Autorización por rol:**
  * Rol `Empleado`: Permitido únicamente para consultas (`GET`). Las operaciones de escritura (`POST`, `PUT`, `DELETE`) devuelven `403 Forbidden`.
  * Rol `Admin`: Acceso completo (CRUD).
* **Códigos de estado HTTP estandarizados:**
  * `200 OK`: Consulta exitosa.
  * `201 Created`: Producto creado correctamente.
  * `400 Bad Request`: Datos de entrada incompletos o inválidos.
  * `401 Unauthorized`: Petición sin sesión activa.
  * `403 Forbidden`: Usuario autenticado sin permisos suficientes (rol Empleado).
  * `404 Not Found`: Recurso no encontrado.
  * `409 Conflict`: Intento de registro con código de producto duplicado.

### C. Base de Datos (`bd_inventario.sql`)
* Se añadió `SET NAMES utf8mb4;` al inicio del script SQL para garantizar la correcta importación de caracteres especiales y tildes (como `contraseña`) independientemente de la codificación de la terminal.

---

## 3. Evidencia de Pruebas Realizadas

| ID | Caso de Prueba | Método / Rol | Resultado Esperado | Resultado Obtenido | Estado |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **CP-01** | Consulta a API sin cookie de sesión | `GET /API/productos.php` (Sin sesión) | `HTTP/1.1 401 Unauthorized` | `HTTP/1.1 401 Unauthorized` | ✅ Aprobado |
| **CP-02** | Consulta de listado de productos autenticado | `GET /API/productos.php` (Empleado) | `HTTP/1.1 200 OK` + JSON | `HTTP/1.1 200 OK` (436 bytes) | ✅ Aprobado |
| **CP-03** | Creación de producto vía API con permisos | `POST /API/productos.php` (Admin) | `HTTP/1.1 201 Created` | Producto creado y reflejado en Dashboard | ✅ Aprobado |
| **CP-04** | Intento de creación vía API sin permisos | `POST /API/productos.php` (Empleado) | `HTTP/1.1 403 Forbidden` | `HTTP/1.1 403 Forbidden` | ✅ Aprobado |
| **CP-05** | Creación web con Stock inicial > 0 | Formulario `crear.php` (Admin) | Registro en productos y entrada en historial | Verificado en interfaz web | ✅ Aprobado |

---

## 4. Próximos Pasos (Sprint 2)
* Actualizar `README.md` con guía de despliegue, credenciales de prueba y documentación de endpoints.
* Elaborar diagramas UML (Casos de Uso, Clases y Secuencia) dentro de `/docs`.
* Desarrollar el módulo de **Proveedores** y sistema de alertas de stock crítico.
