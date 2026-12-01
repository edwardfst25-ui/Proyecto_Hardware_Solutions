<?php
/**
 * IMPORTADOR DE APORTES — Hardware Solutions
 *
 * Lee las plantillas .xlsx que el equipo sube a database/aportes/, valida cada
 * fila con las MISMAS reglas del panel de administración (config/categorias.php
 * + nucleo/Validador.php) y luego agrega o actualiza los componentes.
 *
 * Uso (desde la carpeta raíz del proyecto, con Laragon iniciado):
 *     php database/importar_aportes.php            -> SIMULACIÓN: solo muestra el informe
 *     php database/importar_aportes.php --aplicar  -> guarda los cambios
 * O más fácil: doble clic en database\importar_aportes.bat
 *
 * Reglas:
 *   - Fila con ID vacío  -> componente nuevo.
 *   - Fila con ID        -> actualiza ese componente (solo si algo cambió).
 *   - Con --aplicar se guarda TODO o NADA: si una sola fila tiene errores, no se
 *     guarda ninguna (transacción). Primero se corrigen los errores del informe.
 *   - Las imágenes se buscan en database/aportes/imagenes/<categoría>/ y se copian a
 *     galeria/componentes/<categoría>/{id}_{nombre}.ext (la convención del proyecto).
 *   - Al aplicar, las plantillas se mueven a database/aportes/procesados/ y las
 *     imágenes originales se borran (ya quedaron copiadas en la galería).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (function_exists('sapi_windows_cp_set')) {
    sapi_windows_cp_set(65001); // tildes y ñ bien en la consola de Windows
}

define('RAIZ', dirname(__DIR__));
const CARPETA_APORTES = RAIZ . '/database/aportes';
const IMAGEN_MAX      = 2 * 1024 * 1024; // 2 MB, igual que el panel
const TIPOS_IMAGEN    = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const COL_ID          = 'ID (no modificar)';
const COL_IMAGEN      = 'Archivo de imagen';

require RAIZ . '/config/conexion.php';            // crea $pdo (se detiene si MySQL está apagado)
$categorias = require RAIZ . '/config/categorias.php';
require RAIZ . '/nucleo/Validador.php';
require RAIZ . '/nucleo/SubidaImagen.php';        // se usa su slug() para nombrar las imágenes

$aplicar = in_array('--aplicar', $argv, true);

if (!class_exists('ZipArchive')) {
    salir('Falta la extensión "zip" de PHP. En Laragon: menú > PHP > Extensions > zip, y vuelve a intentarlo.');
}

/* =====================================================================
 * 1) Leer las plantillas
 * ===================================================================== */

$archivos = array_values(array_filter(
    glob(CARPETA_APORTES . '/*.xlsx') ?: [],
    fn($f) => !str_starts_with(basename($f), '~$') // archivos temporales de Excel abierto
));
if (!$archivos) {
    salir('No hay plantillas .xlsx en database/aportes/. Haz "git pull" para traer las de tus compañeros.');
}

// Hoja -> tabla, según el nombre en plural de cada categoría ("Procesadores" -> cpu).
$tablaPorHoja = [];
foreach ($categorias as $tabla => $def) {
    $tablaPorHoja[normalizar($def['plural'])] = $tabla;
}

$operaciones = [];   // lo que se va a hacer, fila por fila
$errores     = [];   // ["archivo › hoja › fila N: mensaje"]
$nombresLote = [];   // [tabla][nombre en minúsculas] => "archivo fila", para detectar repetidos entre plantillas

foreach ($archivos as $archivo) {
    try {
        $libro = leerXlsx($archivo);
    } catch (RuntimeException $e) {
        $errores[] = basename($archivo) . ': ' . $e->getMessage();
        continue;
    }
    foreach ($libro as $nombreHoja => $filas) {
        $tabla = $tablaPorHoja[normalizar($nombreHoja)] ?? null;
        if ($tabla === null) {
            continue; // "Instrucciones" u otra hoja que no es de componentes
        }
        $lugar = basename($archivo) . " › $nombreHoja";
        procesarHoja($tabla, $categorias[$tabla], $filas, $lugar);
    }
}

/* =====================================================================
 * 2) Informe
 * ===================================================================== */

$nuevos = $actualizados = $sinCambios = 0;
echo PHP_EOL . '=== Hardware Solutions — Importar aportes (' . ($aplicar ? 'APLICAR' : 'SIMULACIÓN') . ') ===' . PHP_EOL;
foreach ($operaciones as $op) {
    if ($op['accion'] === 'igual') {
        $sinCambios++;
        continue;
    }
    if ($op['accion'] === 'nuevo') {
        $nuevos++;
        echo "  + NUEVO       {$op['lugar']}: {$op['datos']['nombre']}" . ($op['imagen'] ? ' (con imagen)' : '') . PHP_EOL;
    } else {
        $actualizados++;
        echo "  ~ ACTUALIZAR  {$op['lugar']}: ID {$op['id']} {$op['datos']['nombre']} — " . implode('; ', $op['cambios']) . PHP_EOL;
    }
}
echo PHP_EOL . "Resumen: $nuevos nuevos, $actualizados para actualizar, $sinCambios sin cambios." . PHP_EOL;

if ($errores) {
    echo PHP_EOL . 'ERRORES (' . count($errores) . '):' . PHP_EOL;
    foreach ($errores as $e) {
        echo "  ✗ $e" . PHP_EOL;
    }
    echo PHP_EOL . 'No se guardó nada. Corrige las plantillas (o pídele la corrección a quien la llenó) y vuelve a ejecutar.' . PHP_EOL;
    exit(1);
}
if (!$aplicar) {
    echo PHP_EOL . 'Simulación sin errores. Para guardar: php database/importar_aportes.php --aplicar' . PHP_EOL;
    exit(0);
}
if ($nuevos + $actualizados === 0) {
    echo 'No hay nada que guardar.' . PHP_EOL;
    exit(0);
}

/* =====================================================================
 * 3) Aplicar: todo dentro de una transacción
 * ===================================================================== */

$copiadas = [];      // imágenes nuevas en la galería (se borran si algo falla)
$reemplazadas = [];  // imágenes viejas que se borran solo si todo sale bien
$pdo->beginTransaction();
try {
    foreach ($operaciones as $op) {
        if ($op['accion'] === 'igual') {
            continue;
        }
        $tabla = $op['tabla'];
        $cols = array_keys($categorias[$tabla]['campos']);
        $valores = array_map(fn($c) => $op['datos'][$c], $cols);

        if ($op['accion'] === 'nuevo') {
            $lista = implode(', ', array_map(fn($c) => "`$c`", $cols));
            $marcas = implode(', ', array_fill(0, count($cols), '?'));
            $pdo->prepare("INSERT INTO `$tabla` ($lista) VALUES ($marcas)")->execute($valores);
            $id = (int)$pdo->lastInsertId();
        } else {
            $id = $op['id'];
            $asignar = implode(', ', array_map(fn($c) => "`$c` = ?", $cols));
            $pdo->prepare("UPDATE `$tabla` SET $asignar WHERE id = ?")->execute([...$valores, $id]);
        }

        if ($op['sockets'] !== null) {
            $pdo->prepare('DELETE FROM cooler_socket WHERE cooler_id = ?')->execute([$id]);
            $ins = $pdo->prepare('INSERT INTO cooler_socket (cooler_id, socket) VALUES (?, ?)');
            foreach ($op['sockets'] as $s) {
                $ins->execute([$id, $s]);
            }
        }

        if ($op['imagen'] !== null) {
            $ruta = $tabla . '/' . $id . '_' . SubidaImagen::slug($op['datos']['nombre']) . '.' . $op['imagen']['ext'];
            $destino = RAIZ . '/galeria/componentes/' . $ruta;
            if (!is_dir(dirname($destino))) {
                mkdir(dirname($destino), 0775, true);
            }
            if (!copy($op['imagen']['origen'], $destino)) {
                throw new RuntimeException("No se pudo copiar la imagen de {$op['datos']['nombre']}.");
            }
            $copiadas[] = $destino;
            $pdo->prepare("UPDATE `$tabla` SET imagen = ? WHERE id = ?")->execute([$ruta, $id]);
            if (!empty($op['imagenActual']) && $op['imagenActual'] !== $ruta) {
                $reemplazadas[] = $op['imagenActual'];
            }
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    foreach ($copiadas as $f) {
        @unlink($f);
    }
    salir('Falló al guardar y se deshizo todo: ' . $e->getMessage());
}

// Limpieza después de guardar con éxito.
foreach ($reemplazadas as $ruta) {
    SubidaImagen::borrar($ruta);
}
foreach ($operaciones as $op) {
    if ($op['imagen'] !== null) {
        @unlink($op['imagen']['origen']);
    }
}
$procesados = CARPETA_APORTES . '/procesados';
if (!is_dir($procesados)) {
    mkdir($procesados, 0775, true);
}
foreach ($archivos as $archivo) {
    rename($archivo, $procesados . '/' . date('Y-m-d_His') . '_' . basename($archivo));
}

echo PHP_EOL . "Guardado: $nuevos nuevos y $actualizados actualizados." . PHP_EOL;
echo 'Las plantillas se movieron a database/aportes/procesados/.' . PHP_EOL;
echo 'Ahora ejecuta database\\exportar_bdd.bat y haz commit (incluye galeria/componentes/).' . PHP_EOL;
exit(0);

/* =====================================================================
 * Funciones
 * ===================================================================== */

/** Valida las filas de una hoja y las agrega a $operaciones o $errores. */
function procesarHoja(string $tabla, array $def, array $filas, string $lugar): void
{
    global $pdo, $operaciones, $errores, $nombresLote;

    if (!$filas) {
        return;
    }
    // Encabezados: "Socket *" -> "Socket" (el asterisco marca los obligatorios).
    $encabezados = array_map(fn($h) => trim(preg_replace('/\s*\*$/', '', (string)$h)), $filas[1] ?? []);
    $columna = array_flip(array_filter($encabezados, fn($h) => $h !== ''));

    // Qué columna corresponde a cada campo de la base de datos.
    $mapa = [];
    foreach ($def['campos'] as $campo => $d) {
        if (!isset($columna[$d['etiqueta']])) {
            $errores[] = "$lugar: falta la columna «{$d['etiqueta']}». No modifiques los encabezados de la plantilla.";
            return;
        }
        $mapa[$campo] = $columna[$d['etiqueta']];
    }
    if (!isset($columna[COL_ID])) {
        $errores[] = "$lugar: falta la columna «" . COL_ID . '».';
        return;
    }
    $colSockets = [];
    foreach ($def['sockets'] ?? [] as $s) {
        if (!isset($columna["Socket $s"])) {
            $errores[] = "$lugar: falta la columna «Socket $s».";
            return;
        }
        $colSockets[$s] = $columna["Socket $s"];
    }

    $buscar = $pdo->prepare("SELECT * FROM `$tabla` WHERE id = ?");
    $porNombre = $pdo->prepare("SELECT id FROM `$tabla` WHERE nombre = ? AND id <> ?");

    foreach ($filas as $n => $fila) {
        if ($n === 1) {
            continue;
        }
        $celda = fn(int $c) => trim((string)($fila[$c] ?? ''));
        $aqui = "$lugar › fila $n";
        $erroresAntes = count($errores);

        // Fila vacía (sin nombre ni ningún otro dato de la BDD): se ignora.
        $hayAlgo = false;
        foreach ($mapa as $c) {
            if ($celda($c) !== '') { $hayAlgo = true; break; }
        }
        if (!$hayAlgo) {
            continue;
        }

        // ID: vacío = nuevo; con número = debe existir.
        $textoId = $celda($columna[COL_ID]);
        $actual = null;
        if ($textoId !== '') {
            if (!ctype_digit($textoId)) {
                $errores[] = "$aqui: el ID «{$textoId}» no es válido. En los componentes nuevos el ID va vacío.";
                continue;
            }
            $buscar->execute([(int)$textoId]);
            $actual = $buscar->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($actual === null) {
                $errores[] = "$aqui: no existe un componente con ID $textoId en esta categoría. ¿Lo escribiste a mano? En los nuevos el ID va vacío.";
                continue;
            }
        }
        $id = $actual ? (int)$actual['id'] : 0;

        // Valores tal como los espera el Validador (Sí/No -> 1/0).
        $entrada = [];
        foreach ($mapa as $campo => $c) {
            $v = $celda($c);
            if ($def['campos'][$campo]['tipo'] === 'sino') {
                $v = siNo($v) ?? $v;
            }
            $entrada[$campo] = $v;
        }
        [$datos, $errs] = Validador::validar($def['campos'], $entrada);
        foreach ($errs as $msg) {
            $errores[] = "$aqui: $msg";
        }

        // Nombre único: contra la base de datos y contra las demás plantillas.
        $nombre = (string)($datos['nombre'] ?? '');
        if ($nombre !== '') {
            $porNombre->execute([$nombre, $id]);
            $clave = mb_strtolower($nombre);
            if ($porNombre->fetch()) {
                $errores[] = "$aqui: ya existe otro componente llamado «{$nombre}» en esta categoría."
                    . ($id === 0 ? ' Si es el mismo, corrígelo en su fila con ID en vez de agregarlo de nuevo.' : '');
            } elseif (isset($nombresLote[$tabla][$clave])) {
                $errores[] = "$aqui: «{$nombre}» está repetido (también en {$nombresLote[$tabla][$clave]}).";
            }
            $nombresLote[$tabla][$clave] = $aqui;
        }

        // Sockets del cooler: al menos uno, igual que en el panel.
        $sockets = null;
        if ($colSockets) {
            $sockets = [];
            foreach ($colSockets as $s => $c) {
                $v = siNo($celda($c));
                if ($v === null && $celda($c) !== '') {
                    $errores[] = "$aqui: en «Socket $s» escribe Sí o No.";
                }
                if ($v === '1') {
                    $sockets[] = $s;
                }
            }
            if (!$sockets) {
                $errores[] = "$aqui: marca al menos un socket compatible con «Sí».";
            }
        }

        // Imagen (opcional).
        $imagen = null;
        $archivoImg = isset($columna[COL_IMAGEN]) ? $celda($columna[COL_IMAGEN]) : '';
        if ($archivoImg !== '') {
            $imagen = revisarImagen($tabla, $archivoImg, $aqui);
        }

        if (count($errores) > $erroresAntes) {
            continue; // la fila tiene errores: no se agrega a las operaciones
        }

        // ¿Qué cambia respecto a lo guardado?
        $cambios = [];
        if ($actual) {
            foreach ($def['campos'] as $campo => $d) {
                $antes = $actual[$campo];
                $despues = $datos[$campo];
                if (!iguales($antes, $despues, $d['tipo'])) {
                    $cambios[] = "{$d['etiqueta']}: " . mostrar($antes) . ' → ' . mostrar($despues);
                }
            }
            if ($sockets !== null) {
                $st = $pdo->prepare('SELECT socket FROM cooler_socket WHERE cooler_id = ?');
                $st->execute([$id]);
                $antesS = $st->fetchAll(PDO::FETCH_COLUMN);
                sort($antesS);
                $despuesS = $sockets;
                sort($despuesS);
                if ($antesS !== $despuesS) {
                    $cambios[] = 'Sockets: ' . implode(', ', $antesS) . ' → ' . implode(', ', $despuesS);
                }
            }
            if ($imagen !== null) {
                $cambios[] = 'Imagen: ' . $archivoImg;
            }
        }

        $operaciones[] = [
            'tabla'        => $tabla,
            'lugar'        => $aqui,
            'accion'       => $actual === null ? 'nuevo' : ($cambios ? 'actualizar' : 'igual'),
            'id'           => $id,
            'datos'        => $datos,
            'cambios'      => $cambios,
            'sockets'      => $sockets,
            'imagen'       => $imagen,
            'imagenActual' => $actual['imagen'] ?? null,
        ];
    }
}

/** Comprueba que la imagen exista y sea JPG, PNG o WebP de máximo 2 MB. */
function revisarImagen(string $tabla, string $archivo, string $aqui): ?array
{
    global $errores;
    if (basename($archivo) !== $archivo) {
        $errores[] = "$aqui: en «" . COL_IMAGEN . "» va solo el nombre del archivo, sin carpetas.";
        return null;
    }
    $ruta = CARPETA_APORTES . "/imagenes/$tabla/$archivo";
    if (!is_file($ruta)) {
        $errores[] = "$aqui: no se encontró la imagen database/aportes/imagenes/$tabla/$archivo (revisa el nombre y la carpeta).";
        return null;
    }
    if (filesize($ruta) > IMAGEN_MAX) {
        $errores[] = "$aqui: la imagen $archivo pesa más de 2 MB.";
        return null;
    }
    $info = @getimagesize($ruta);
    if ($info === false || !isset(TIPOS_IMAGEN[$info['mime']])) {
        $errores[] = "$aqui: $archivo no es una imagen JPG, PNG o WebP válida.";
        return null;
    }
    return ['origen' => $ruta, 'ext' => TIPOS_IMAGEN[$info['mime']]];
}

/** "Sí"/"No" (y variantes) -> '1'/'0'; null si no es ninguno. */
function siNo(string $v): ?string
{
    $v = normalizar($v);
    return match ($v) {
        'si', '1', 'true', 'verdadero' => '1',
        'no', '0', 'false', 'falso'    => '0',
        default                        => null,
    };
}

/** Compara un valor guardado con el nuevo según el tipo de campo. */
function iguales($antes, $despues, string $tipo): bool
{
    if ($antes === null || $despues === null) {
        return $antes === null && $despues === null;
    }
    return match ($tipo) {
        'entero', 'sino'     => (int)$antes === (int)$despues,
        'decimal', 'precio'  => abs((float)$antes - (float)$despues) < 0.001,
        default              => (string)$antes === (string)$despues,
    };
}

function mostrar($v): string
{
    if ($v === null || $v === '') {
        return '(vacío)';
    }
    $v = (string)$v;
    return mb_strlen($v) > 40 ? mb_substr($v, 0, 37) . '...' : $v;
}

/** Minúsculas y sin tildes, para comparar nombres de hojas y respuestas Sí/No. */
function normalizar(string $t): string
{
    $t = mb_strtolower(trim($t));
    return strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
}

function salir(string $mensaje): void
{
    fwrite(STDERR, PHP_EOL . 'ERROR: ' . $mensaje . PHP_EOL);
    exit(1);
}

/**
 * Lector mínimo de .xlsx (un .xlsx es un .zip con archivos XML).
 * Devuelve ['Nombre de hoja' => [númeroDeFila => [númeroDeColumna => 'texto']]].
 */
function leerXlsx(string $archivo): array
{
    $zip = new ZipArchive();
    if ($zip->open($archivo) !== true) {
        throw new RuntimeException('no se pudo abrir (¿es realmente un .xlsx?).');
    }
    $xml = function (string $ruta) use ($zip): ?SimpleXMLElement {
        $contenido = $zip->getFromName($ruta);
        return $contenido === false ? null : simplexml_load_string($contenido);
    };

    // Textos compartidos: Excel guarda cada texto una sola vez y las celdas lo referencian.
    $textos = [];
    if ($ss = $xml('xl/sharedStrings.xml')) {
        foreach ($ss->si as $si) {
            $t = '';
            if (isset($si->t)) {
                $t = (string)$si->t;
            } else {
                foreach ($si->r as $r) { $t .= (string)$r->t; } // texto con formato mixto
            }
            $textos[] = $t;
        }
    }

    // Hojas: nombre -> archivo XML (vía las relaciones del libro).
    $libro = $xml('xl/workbook.xml');
    $rels = $xml('xl/_rels/workbook.xml.rels');
    if (!$libro || !$rels) {
        throw new RuntimeException('el archivo no tiene la estructura de un libro de Excel.');
    }
    $destinos = [];
    foreach ($rels->Relationship as $rel) {
        $destinos[(string)$rel['Id']] = ltrim(preg_replace('#^/?xl/#', '', (string)$rel['Target']), '/');
    }
    $resultado = [];
    foreach ($libro->sheets->sheet as $hoja) {
        $rid = (string)$hoja->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $datos = isset($destinos[$rid]) ? $xml('xl/' . $destinos[$rid]) : null;
        $filas = [];
        if ($datos && isset($datos->sheetData)) {
            foreach ($datos->sheetData->row as $row) {
                $numFila = (int)$row['r'];
                foreach ($row->c as $c) {
                    preg_match('/^([A-Z]+)(\d+)$/', (string)$c['r'], $m);
                    $col = 0;
                    foreach (str_split($m[1]) as $letra) {
                        $col = $col * 26 + (ord($letra) - 64);
                    }
                    $tipo = (string)$c['t'];
                    if ($tipo === 's') {
                        $valor = $textos[(int)$c->v] ?? '';
                    } elseif ($tipo === 'inlineStr') {
                        $valor = (string)$c->is->t;
                    } elseif ($tipo === 'b') {
                        $valor = (string)$c->v === '1' ? 'Sí' : 'No';
                    } else {
                        $valor = numero((string)$c->v);
                    }
                    if ($valor !== '') {
                        $filas[$numFila][$col] = $valor;
                    }
                }
            }
        }
        $resultado[(string)$hoja['name']] = $filas;
    }
    $zip->close();
    return $resultado;
}

/** Excel guarda 3.7 como 3.7000000000000002: se limpia a 3.7; 1250000.0 queda 1250000. */
function numero(string $v): string
{
    if ($v === '' || !is_numeric($v)) {
        return $v;
    }
    $f = (float)$v;
    if (floor($f) == $f && abs($f) < 1e15) {
        return (string)(int)$f;
    }
    return rtrim(rtrim(sprintf('%.6F', $f), '0'), '.');
}
