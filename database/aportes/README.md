# Aportes de componentes — Hardware Solutions

Meta: **mínimo 50 componentes por categoría**, con datos completos e imagen, y que el armador funcione en todos los sockets (LGA1700, LGA1851, AM4 y AM5).

| Responsable | Plantilla | Categorías |
|---|---|---|
| Frank | `Plantilla_Frank.xlsx` | Procesadores y Tarjetas gráficas |
| Juan David | `Plantilla_Juan_David.xlsx` | Placas madre y Fuentes de poder |
| Jhostin | `Plantilla_Jhostin.xlsx` | Memorias RAM y Almacenamiento |
| Richard | `Plantilla_Richard.xlsx` | Gabinetes y Refrigeración |

**Fecha límite:** viernes 11 de diciembre de 2026.

No hace falta instalar nada: todo se hace desde la página de GitHub y Excel (o Google Sheets).

---

## Para cada integrante

### 1. Descargar tu plantilla
En GitHub entra a `database/aportes/`, abre tu plantilla y pulsa el botón de descarga (**Download raw file**).

### 2. Llenarla
- Lee la hoja **Instrucciones**: tiene las reglas, las correcciones que debes hacer y una tabla de **Metas** que se actualiza sola mientras llenas.
- **Filas con ID (gris):** componentes que ya existen. Corrige y completa lo que falte. **No cambies el ID.**
- **Filas sin ID:** componentes nuevos. El ID se deja **vacío**; el sistema lo asigna.
- Usa las listas desplegables. Números sin unidades ni puntos: `125`, no `125W`; `1250000`, no `$1.250.000`.
- No borres filas, columnas ni hojas, y no cambies los encabezados.
- Si usas Google Sheets: Archivo → Importar la plantilla y, al terminar, Archivo → Descargar → **Microsoft Excel (.xlsx)**. Conserva el mismo nombre de archivo.

### 3. Imágenes
- Una por componente (existentes y nuevos): **JPG, PNG o WebP, máximo 2 MB**. Mejor la imagen oficial del fabricante, con fondo blanco.
- Nombre en minúsculas, con guiones, sin espacios ni tildes: `core-ultra-5-225.webp`.
- Escribe ese mismo nombre en la columna **«Archivo de imagen»** de la fila del componente.

| Categoría | Carpeta de las imágenes |
|---|---|
| Procesadores | `database/aportes/imagenes/cpu/` |
| Tarjetas gráficas | `database/aportes/imagenes/gpu/` |
| Placas madre | `database/aportes/imagenes/placa_madre/` |
| Fuentes de poder | `database/aportes/imagenes/fuente_poder/` |
| Memorias RAM | `database/aportes/imagenes/ram/` |
| Almacenamiento | `database/aportes/imagenes/almacenamiento/` |
| Gabinetes | `database/aportes/imagenes/gabinete/` |
| Refrigeración | `database/aportes/imagenes/cooler/` |

### 4. Subir todo a GitHub (desde el navegador, en una sola subida)
1. En tu PC arma una carpeta así (ejemplo de Frank):
   ```
   Aporte_Frank/
   ├── Plantilla_Frank.xlsx
   └── imagenes/
       ├── cpu/   (imágenes de procesadores)
       └── gpu/   (imágenes de tarjetas gráficas)
   ```
2. Entra al repositorio con tu cuenta (Edward debe haberte agregado como colaborador) y ve a `database/aportes/`.
3. **Add file → Upload files** y arrastra **el archivo `Plantilla_Frank.xlsx` y la carpeta `imagenes`** (lo que está *dentro* de `Aporte_Frank`, no la carpeta `Aporte_Frank`). GitHub respeta las subcarpetas. Usa Chrome o Edge.
4. Revisa que la plantilla tenga **el mismo nombre** que la original, para que la reemplace.
5. En *Commit changes* escribe un mensaje (ej. «Aporte de Frank: procesadores y gráficas»), elige **Create a new branch for this commit and start a pull request** y confirma con **Propose changes** → **Create pull request**.
6. Avísale a Edward por el grupo. Si luego subes más cosas, entra a tu rama (selector de ramas, arriba a la izquierda) y repite la subida ahí: se suman al mismo pull request.

---

## Para Edward (importar)

1. Revisa y fusiona (merge) los pull requests en GitHub.
2. En tu PC: `git pull`.
3. Con Laragon iniciado, doble clic en `database\importar_aportes.bat`.
   - Primero corre una **simulación**: muestra qué se va a agregar o actualizar, campo por campo, y los **errores con archivo, hoja y fila**.
   - Si hay errores, no guarda nada: corrige la plantilla (o pídeselo al responsable) y repite.
   - Si no hay errores, pregunta si guardar. Se guarda **todo o nada** (transacción).
4. Al guardar, las imágenes se copian a `galeria/componentes/<categoría>/{id}_{nombre}.ext`, las plantillas se mueven a `database/aportes/procesados/` y las imágenes originales se borran.
5. `database\exportar_bdd.bat` → `git add -A` → commit → push.

Importa **una sola vez, cuando estén todas las plantillas**. Si alguien entrega después, hay que generarle una plantilla nueva con los datos actualizados: si reutiliza la vieja, sus componentes nuevos aparecerán como repetidos.

También se puede ejecutar a mano desde la raíz del proyecto:
```
php database/importar_aportes.php            (simulación)
php database/importar_aportes.php --aplicar  (guardar)
```
