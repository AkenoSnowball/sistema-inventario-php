<?php
// Validación de datos de proveedores (compartida por crear.php y editar.php).
// Devuelve [datos_limpios, mensaje_de_error|null]

// Largo en caracteres (no en bytes) sin depender de la extensión mbstring, que no viene instalada por defecto.
function largo(string $s): int {
    $n = preg_match_all('/./su', $s);
    return ($n === false) ? strlen($s) : $n;
}

function validar_proveedor(array $in): array {
    $d = [
        'nombre'    => trim($in['nombre'] ?? ''),
        'nit'       => trim($in['nit'] ?? ''),
        'telefono'  => trim($in['telefono'] ?? ''),
        'correo'    => trim($in['correo'] ?? ''),
        'direccion' => trim($in['direccion'] ?? ''),
    ];
    if ($d['nombre'] === '' || $d['nit'] === '') {
        return [$d, "El nombre y el NIT son obligatorios."];
    }
    if (largo($d['nombre']) > 100 || largo($d['direccion']) > 150) {
        return [$d, "El nombre admite hasta 100 caracteres y la dirección hasta 150."];
    }
    if (!preg_match('/^[0-9A-Za-z.\-]{3,30}$/', $d['nit'])) {
        return [$d, "El NIT solo admite letras, números, puntos y guiones (3 a 30 caracteres)."];
    }
    if ($d['telefono'] !== '' && !preg_match('/^[0-9+\-\s()]{5,30}$/', $d['telefono'])) {
        return [$d, "El teléfono solo admite números, espacios, +, - y paréntesis."];
    }
    if ($d['correo'] !== '' && (largo($d['correo']) > 100 || !filter_var($d['correo'], FILTER_VALIDATE_EMAIL))) {
        return [$d, "El correo no tiene un formato válido."];
    }
    // Los campos opcionales vacíos se guardan como NULL
    foreach (['telefono', 'correo', 'direccion'] as $k) {
        if ($d[$k] === '') $d[$k] = null;
    }
    return [$d, null];
}
