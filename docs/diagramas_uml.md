# Diagramas UML — Sistema de Inventario (`INVENTO`)

Este documento contiene el modelado arquitectónico y funcional del sistema en formato **Mermaid** (renderizado nativamente por GitHub).

---

## 1. Diagrama de Casos de Uso (Actores y Permisos RBAC)

```mermaid
flowchart LR
    Admin((Administrador))
    Empleado((Empleado))

    subgraph Sistema_INVENTO ["Sistema de Inventario INVENTO"]
        UC1([Iniciar / Cerrar Sesión])
        UC2([Consultar Dashboard y Stock])
        UC3([Listar / Buscar Productos])
        UC4([Crear Producto + Stock Inicial])
        UC5([Editar Producto])
        UC6([Eliminar Producto])
        UC7([Registrar Entrada / Salida])
        UC8([Consultar Historial de Movimientos])
        UC9([Gestionar Usuarios])
        UC10([Consumir API REST GET])
        UC11([Consumir API REST POST / PUT / DELETE])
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

    Empleado --> UC1
    Empleado --> UC2
    Empleado --> UC3
    Empleado --> UC7
    Empleado --> UC8
    Empleado --> UC10
```

---

## 2. Diagrama de Clases y Modelo de Datos

```mermaid
classDiagram
    class Usuario {
        +int id
        +string nombre
        +string usuario
        +string password_hash
        +string rol
        +iniciarSesion() bool
        +cerrarSesion() void
        +verificarRol(string rolRequerido) bool
    }

    class Producto {
        +int id
        +string codigo
        +string nombre
        +string descripcion
        +decimal precio
        +int stock
        +int stock_minimo
        +crear() bool
        +actualizar() bool
        +eliminar() bool
        +listarTodos() array
    }

    class Movimiento {
        +int id
        +int producto_id
        +int usuario_id
        +string tipo
        +int cantidad
        +datetime fecha
        +string observacion
        +registrarEntrada() bool
        +registrarSalida() bool
        +obtenerHistorial() array
    }

    class ApiProductosController {
        +validarSesion() void
        +validarRolAdmin() void
        +handleGet() JSON
        +handlePost(JSON data) JSON
        +handlePut(JSON data) JSON
        +handleDelete(int id) JSON
    }

    Usuario "1" --> "0..*" Movimiento : registra
    Producto "1" --> "0..*" Movimiento : tiene historial
    ApiProductosController ..> Producto : gestiona CRUD
    ApiProductosController ..> Usuario : valida sesión/rol
```

---

## 3. Diagrama de Secuencia — Creación de Producto con Stock Inicial (RF02) y API

```mermaid
sequenceDiagram
    actor Admin
    participant UI as crear.php / API
    participant Auth as Control Sesión & RBAC
    participant DB as MariaDB (Prepared Statements)

    Admin->>UI: POST datos producto (código, nombre, precio, stock_inicial > 0)
    UI->>Auth: Verificar PHPSESSID y rol == 'Admin'
    alt Sin sesión activa
        Auth-->>Admin: HTTP 401 Unauthorized / Redirección a Login
    else Rol != Admin (Empleado)
        Auth-->>Admin: HTTP 403 Forbidden / Acceso denegado
    else Autorizado (Admin)
        Auth-->>UI: Sesión válida
        UI->>DB: SELECT id FROM productos WHERE codigo = ?
        alt Código ya existe
            DB-->>UI: Registro encontrado
            UI-->>Admin: HTTP 409 Conflict ("Ya existe un producto con ese código")
        else Código disponible
            UI->>DB: INSERT INTO productos (...) VALUES (?, ?, ?, ?)
            DB-->>UI: ID del nuevo producto
            opt stock_inicial > 0
                UI->>DB: INSERT INTO movimientos (producto_id, tipo='entrada', cantidad=stock_inicial)
                DB-->>UI: Movimiento registrado en historial
            end
            UI-->>Admin: HTTP 201 Created / Producto creado con éxito
        end
    end
```
