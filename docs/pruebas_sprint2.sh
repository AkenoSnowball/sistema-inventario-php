#!/usr/bin/env bash
# Pruebas HTTP del Sprint 2 (proveedores, stock mínimo y API). No toca la base directamente.
# Uso: ADMIN_PASS='...' EMP_MAIL='...' EMP_PASS='...' bash docs/pruebas_sprint2.sh [URL_BASE]
BASE="${1:-http://localhost/inventario}"
ADMIN_MAIL="${ADMIN_MAIL:-admin@invento.local}"
: "${ADMIN_PASS:?Falta ADMIN_PASS}" "${EMP_MAIL:?Falta EMP_MAIL}" "${EMP_PASS:?Falta EMP_PASS}"

ADM=$(mktemp); EMP=$(mktemp); trap 'rm -f "$ADM" "$EMP"' EXIT
login() { curl -s -c "$1" -o /dev/null --data-urlencode "correo=$2" --data-urlencode "password=$3" -d "login=1" "$BASE/auth/login.php"; }
http()  { curl -s -o /dev/null -w "%{http_code}" "$@"; }
OK=0; FALLOS=0
t() { # t "ID descripción" esperado obtenido
  if [ "$2" = "$3" ]; then echo "  PASS  $1  (HTTP $3)"; OK=$((OK+1)); else echo "  FAIL  $1  (esperado $2, obtenido $3)"; FALLOS=$((FALLOS+1)); fi; }

login "$ADM" "$ADMIN_MAIL" "$ADMIN_PASS"; login "$EMP" "$EMP_MAIL" "$EMP_PASS"
[ "$(http -b "$ADM" "$BASE/proveedores/listar.php")" = 200 ] || { echo "No se pudo iniciar sesión como Admin."; exit 1; }
[ "$(http -b "$EMP" "$BASE/proveedores/listar.php")" = 200 ] || { echo "No se pudo iniciar sesión como Empleado."; exit 1; }

NIT="T$(date +%s)-1"; COD="TEST-$(date +%s)"
echo "== Proveedores =="
t "CP-06 sin sesión → login"            302 "$(http "$BASE/proveedores/listar.php")"
t "CP-07 Empleado consulta"             200 "$(http -b "$EMP" "$BASE/proveedores/listar.php")"
t "CP-08 Empleado no puede crear"       302 "$(http -b "$EMP" -d "nombre=Hack&nit=$NIT&guardar=1" "$BASE/proveedores/crear.php")"
t "CP-09 Admin crea proveedor"          302 "$(http -b "$ADM" -d "nombre=Proveedor Prueba&nit=$NIT&guardar=1" "$BASE/proveedores/crear.php")"
t "CP-10 NIT repetido → mensaje"        200 "$(http -b "$ADM" -d "nombre=Otro&nit=$NIT&guardar=1" "$BASE/proveedores/crear.php")"

PID=$(curl -s -b "$ADM" "$BASE/proveedores/listar.php?q=$NIT" | grep -o 'editar.php?id=[0-9]*' | head -1 | cut -d= -f2)
echo "== API de productos =="
t "CP-11 crear con stock_minimo y proveedor" 201 "$(http -b "$ADM" -X POST -d "{\"nombre\":\"Producto prueba\",\"codigo\":\"$COD\",\"precio\":10,\"stock\":3,\"stock_minimo\":10,\"proveedor_id\":${PID:-0}}" "$BASE/API/productos.php")"
t "CP-12 proveedor inexistente"         400 "$(http -b "$ADM" -X POST -d "{\"nombre\":\"x\",\"codigo\":\"$COD-2\",\"precio\":1,\"proveedor_id\":99999999}" "$BASE/API/productos.php")"
t "CP-13 stock_minimo negativo"         400 "$(http -b "$ADM" -X POST -d "{\"nombre\":\"x\",\"codigo\":\"$COD-3\",\"precio\":1,\"stock_minimo\":-1}" "$BASE/API/productos.php")"
t "CP-14 GET ?bajo=1 como Empleado"     200 "$(http -b "$EMP" "$BASE/API/productos.php?bajo=1")"
t "     Empleado no puede escribir (API)" 403 "$(http -b "$EMP" -X POST -d '{"nombre":"x","codigo":"y","precio":1}' "$BASE/API/productos.php")"
t "     sin sesión (API)"               401 "$(http "$BASE/API/productos.php")"

echo "== Limpieza =="
PROD=$(curl -s -b "$ADM" "$BASE/API/productos.php" | grep -o "\"id\":\"[0-9]*\",\"nombre\":\"Producto prueba\"" | head -1 | grep -o '[0-9]*' | head -1)
[ -n "$PROD" ] && t "     eliminar producto de prueba" 200 "$(http -b "$ADM" -X DELETE "$BASE/API/productos.php?id=$PROD")"
[ -n "$PID" ]  && t "CP-15 eliminar proveedor (POST)" 302 "$(http -b "$ADM" -d "id=$PID" "$BASE/proveedores/eliminar.php")"

echo; echo "Resultado: $OK correctas, $FALLOS fallidas"; [ "$FALLOS" = 0 ]
