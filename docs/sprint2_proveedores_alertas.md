# Sprint 2 — Proveedores, stock mínimo y alertas de bajo inventario

**Issue:** #5 · **Rama:** `v2.0` · **Cubre:** RF08 (reporte de bajo stock) y la relación producto–proveedor de la propuesta.

## 1. Modelo de datos

```mermaid
erDiagram
    PROVEEDORES ||--o{ PRODUCTOS : "abastece"
    PRODUCTOS   ||--o{ MOVIMIENTOS : "tiene"
    USUARIOS    ||--o{ MOVIMIENTOS : "realiza"

    PROVEEDORES {
        int id PK
        varchar nombre
        varchar nit UK
        varchar telefono
        varchar correo
        varchar direccion
    }
    PRODUCTOS {
        int id PK
        varchar nombre
        varchar codigo UK
        decimal precio
        int stock
        int stock_minimo
        int proveedor_id FK
    }
    MOVIMIENTOS {
        int id PK
        int producto_id FK
        int usuario_id FK
        enum tipo
        int cantidad
        timestamp fecha
    }
    USUARIOS {
        int id PK
        varchar nombre
        varchar correo UK
        varchar contrasena
        enum rol
    }
```

## 2. Reglas de negocio
| Regla | Detalle |
|---|---|
| Alerta de stock bajo | Un producto está en alerta cuando `stock < stock_minimo`. El mínimo es propio de cada producto (por defecto 5). `stock = 0` se muestra como "Agotado". |
| Proveedor del producto | Un producto tiene como máximo un proveedor (`proveedor_id`, opcional). |
| Eliminar un proveedor | Sus productos se conservan y quedan "Sin asignar" (`ON DELETE SET NULL`). |
| NIT | Único por proveedor; solo letras, números, puntos y guiones (3 a 30 caracteres). |
| Stock | Solo cambia con entradas y salidas (no se edita a mano). Una salida nunca deja el stock negativo. |
| Cantidades | Las entradas y salidas exigen una cantidad entera mayor que cero (validado en el servidor). |

## 3. Control de acceso (RBAC)
| Acción | Admin | Empleado | Sin sesión |
|---|:---:|:---:|:---:|
| Consultar proveedores y buscar | ✅ | ✅ | Redirige al login |
| Crear, editar y eliminar proveedores | ✅ | ❌ (redirige) | ❌ |
| Crear y editar productos (mínimo, proveedor) | ✅ | ❌ | ❌ |
| Ver alertas de bajo inventario | ✅ | ✅ | ❌ |
| `GET /API/productos.php?bajo=1` | ✅ | ✅ | `401` |
| `POST` / `PUT` / `DELETE` de la API | ✅ | `403` | `401` |

## 4. Cambios por archivo
| Archivo | Cambio |
|---|---|
| `proveedores/*.php`, `includes/validar.php` | Nuevo módulo: listado con búsqueda, crear, editar y eliminar (eliminar solo por `POST`). |
| `productos/crear.php`, `editar.php`, `_form.php` | Campos `stock_minimo` y `proveedor`; formulario compartido; el stock ya no se edita. |
| `productos/listar.php` | Columnas Mínimo y Proveedor, banner de alerta, filtro `?filtro=bajo`, botones solo para Admin. |
| `index.php` | Tarjeta "Stock bajo" según el mínimo de cada producto y panel de alertas con proveedor. |
| `movimientos/salida.php`, `entrada.php` | Transacciones, validación de cantidades y aviso si la salida deja el producto bajo su mínimo. |
| `API/productos.php` | `?bajo=1`, campos `stock_minimo` y `proveedor_id`, error `400` si el proveedor no existe. |
| `db/migracion_sprint2.sql`, `bd_inventario.sql` | Migración sin pérdida de datos e instalación nueva con las tablas nuevas. |

## 5. Casos de prueba
Se pueden repetir con `docs/pruebas_sprint2.sh` (ver sección 6). ![Evidencia pruebas Sprint 2](assets/pruebas_sprint2.png)

| ID | Prueba | Resultado esperado |
|---|---|---|
| CP-06 | Proveedores sin sesión | Redirige al login (`302`) |
| CP-07 | Proveedores como Empleado | `200` (solo consulta) |
| CP-08 | Crear proveedor como Empleado | Bloqueado (`302` a `acceso_denegado`) |
| CP-09 | Crear proveedor como Admin | Creado (`302`, `msg=creado`) |
| CP-10 | Crear proveedor con NIT repetido | Mensaje "Ya existe un proveedor con ese NIT" (`200`) |
| CP-11 | API: crear producto con `stock_minimo` y `proveedor_id` | `201` |
| CP-12 | API: `proveedor_id` inexistente | `400` |
| CP-13 | API: `stock_minimo` negativo | `400` |
| CP-14 | API: `GET ?bajo=1` como Empleado | `200` |
| CP-15 | Eliminar proveedor (POST) | `302`; el producto queda "Sin asignar" |
| CP-16 | Salida que deja el producto bajo el mínimo | Aviso de stock bajo en el listado |
| CP-17 | Salida mayor al stock o cantidad negativa | Error y el stock no cambia |

## 6. Cómo ejecutar
```bash
# Base ya instalada: aplicar la migración (se puede repetir sin problema)
sudo mariadb < db/migracion_sprint2.sql

# Pruebas automáticas (necesitan un usuario Empleado creado en Usuarios)
ADMIN_PASS='tu_clave_admin' EMP_MAIL='empleado@correo.com' EMP_PASS='clave_empleado' \
  bash docs/pruebas_sprint2.sh http://localhost/inventario
```
El script crea un proveedor y un producto de prueba y los elimina al terminar.

## 7. Limitaciones y siguiente sprint
* Los formularios aún no llevan token CSRF (pendiente en el Sprint 3, junto con paginación y reportes CSV).
* Un producto tiene un solo proveedor; si se necesitara más de uno habría que agregar una tabla intermedia.
