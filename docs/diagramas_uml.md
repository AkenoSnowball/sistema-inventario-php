# Diagramas UML — Sistema de Inventario (`INVENTO`)

Este documento contiene el modelado arquitectónico y funcional del sistema en formato **Mermaid** (renderizado nativamente por GitHub), sincronizado con la versión **`v2.0`** (incluyendo módulo de Proveedores y alertas de stock bajo).

---

## 1. Diagrama de Casos de Uso (Actores y Permisos RBAC)

```mermaid
flowchart LR
    Admin((Administrador))
    Empleado((Empleado))

    subgraph Sistema_INVENTO ["Sistema de Inventario INVENTO (v2.0)"]
        UC1([Iniciar / Cerrar Sesión])
        UC2([Consultar Dashboard y Alertas de Stock])
        UC3([Listar / Filtrar Productos])
        UC4([Crear Producto + Stock Inicial y Mínimo])
        UC5([Editar Producto y Proveedor])
        UC6([Eliminar Producto])
        UC7([Registrar Entrada / Salida])
        UC8([Consultar Historial de Movimientos])
        UC9([Gestionar Usuarios])
        UC10([Consultar Proveedores])
        UC11([Gestionar CRUD de Proveedores])
        UC12([Consumir API REST GET / Filtro ?bajo=1])
        UC13([Consumir API REST POST / PUT / DELETE])
    end

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC5
    Admin --> UC6
    Admin --> UC7
    Admin --> UC8
    Admin --> UC9
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12
    Admin --> UC13

    Empleado --> UC1
    Empleado --> UC2
    Empleado --> UC3
    Empleado --> UC7
    Empleado --> UC8
    Empleado --> UC10
    Empleado --> UC12
```

---

## 2. Diagrama de Clases y Modelo de Datos

```mermaid
classDiagram
    class Usuario {
        +int id
        +string nombre
        +string correo
        +string contraseña_hash
        +enum rol
        +iniciarSesion() bool
        +cerrarSesion() void
        +verificarRol(string rolRequerido) bool
    }

    class Proveedor {
        +int id
        +string nombre
        +string nit
        +string telefono
        +string correo
        +string direccion
        +crear() bool
        +actualizar() bool
        +eliminar() bool
        +listarTodos() array
    }

    class Producto {
        +int id
        +string nombre
        +string codigo
        +decimal precio
        +int stock
        +int stock_minimo
        +int proveedor_id
        +crear() bool
        +actualizar() bool
        +eliminar() bool
        +listarTodos(bool soloBajo) array
        +estaEnAlerta() bool
    }

    class Movimiento {
        +int id
        +int producto_id
        +int usuario_id
        +enum tipo
        +int cantidad
        +timestamp fecha
        +registrarEntrada() bool
        +registrarSalida() bool
        +obtenerHistorial() array
    }

    class ApiProductosController {
        +validarSesion() void
        +validarRolAdmin() void
        +handleGet(bool filtroBajo) JSON
        +handlePost(JSON data) JSON
        +handlePut(JSON data) JSON
        +handleDelete(int id) JSON
    }

    Proveedor "0..1" --> "0..*" Producto : abastece (SET NULL)
    Usuario "1" --> "0..*" Movimiento : registra
    Producto "1" --> "0..*" Movimiento : tiene historial
    ApiProductosController ..> Producto : gestiona CRUD
    ApiProductosController ..> Usuario : valida sesión/rol
```

---

## 3. Diagrama de Secuencia — Creación de Producto (RF02) y Control de Alertas

```mermaid
sequenceDiagram
    actor Admin
    participant UI as crear.php / API
    participant Auth as Control Sesión & RBAC
    participant DB as MariaDB (MySQLi Prepared)

    Admin->>UI: POST producto (código, nombre, precio, stock, stock_minimo, proveedor_id)
    UI->>Auth: Verificar PHPSESSID y rol == 'Admin'
    alt Sin sesión activa
        Auth-->>Admin: HTTP 401 Unauthorized / Redirección a Login
    else Rol != Admin (Empleado)
        Auth-->>Admin: HTTP 403 Forbidden / Acceso denegado
    else Autorizado (Admin)
        Auth-->>UI: Sesión válida
        UI->>DB: Validar proveedor_id (si aplica) e INSERT INTO productos
        alt Código duplicado (Error 1062 UNIQUE)
            DB-->>UI: Excepción UNIQUE
            UI-->>Admin: HTTP 409 Conflict ("Ya existe un producto con ese código")
        else Registro exitoso
            DB-->>UI: ID del nuevo producto
            opt stock > 0
                UI->>DB: INSERT INTO movimientos (producto_id, tipo='entrada', cantidad=stock)
                DB-->>UI: Movimiento inicial registrado en historial
            end
            opt stock < stock_minimo
                UI-->>Admin: Alerta visual activa en Dashboard y ?filtro=bajo
            end
            UI-->>Admin: HTTP 201 Created / Producto creado con éxito
        end
    end
```
