# Hardware Solutions

Plataforma web para la selección y personalización de componentes de computadores de escritorio. Permite verificar la compatibilidad entre piezas, comparar opciones y recibir configuraciones recomendadas según el uso y el presupuesto del usuario.

Proyecto formativo del programa **Análisis y Desarrollo de Software (ADSO)** del **Servicio Nacional de Aprendizaje SENA**, ficha 3235781.

## Funcionalidades

- **Catálogo de componentes:** búsqueda, filtros por categoría, ordenamiento, ficha técnica y comparación de hasta cuatro componentes.
- **Verificación de compatibilidad:** reglas para socket, tipo de memoria, factor de forma, refrigeración, potencia de la fuente, salida de video y dimensiones de la gráfica y del disipador.
- **Armado personalizado:** selección pieza por pieza, costo total, consumo estimado y control del presupuesto; el armado se puede compartir con un enlace.
- **Recomendaciones:** configuraciones sugeridas según el perfil de uso (gaming, edición de video, diseño gráfico u ofimática) y el presupuesto en pesos colombianos.
- **Glosario:** explicaciones en lenguaje sencillo para usuarios sin experiencia en hardware.
- **Panel de administración:** gestión de las ocho categorías de componentes, de los armados recomendados y de las cuentas de administrador.

El área pública no requiere registro. El panel de administración se abre desde el enlace «Administración» del pie de página.

## Tecnologías

| Capa | Herramientas |
|---|---|
| Servidor | PHP 8 con PDO, patrón MVC |
| Base de datos | MySQL 8 |
| Interfaz | HTML5, CSS3, JavaScript, Bootstrap 5 |
| Entorno | Laragon, Visual Studio Code, Git y GitHub |

## Instalación local

1. Instalar [Laragon](https://laragon.org/) e iniciar Apache y MySQL.
2. Clonar el repositorio dentro de `C:\laragon\www\`, en una carpeta llamada `proyecto`:

   ```
   cd C:\laragon\www
   git clone https://github.com/edwardfst25-ui/Proyecto_Hardware_Solutions.git proyecto
   ```

3. Ejecutar `database\importar_bdd.bat` para crear la base de datos `proyecto` con su contenido.
4. Abrir en el navegador: `http://localhost/proyecto`

Los scripts `.bat` usan la ruta de MySQL de Laragon (`C:\laragon\bin\mysql\mysql-8.4.3-winx64`). Si la versión instalada es otra, se debe ajustar esa línea en ambos archivos.

## Base de datos

- `database/proyecto.sql`: respaldo completo de la base de datos (estructura y datos).
- `database/exportar_bdd.bat`: guarda en `proyecto.sql` el estado actual de la base de datos local. Se ejecuta antes de hacer commit cuando hubo cambios.
- `database/importar_bdd.bat`: reemplaza la base de datos local por la del repositorio. Se ejecuta después de `git pull`.
- `database/migraciones/`: scripts de cada cambio de estructura, con fecha.

## Estructura del proyecto

```
proyecto/
├── index.php          Controlador frontal: única entrada de la aplicación
├── config/            Configuración general, categorías, perfiles de uso y glosario
├── controladores/     Reciben la petición y coordinan modelos y vistas
├── modelos/           Acceso a datos, motor de compatibilidad y recomendaciones
├── vistas/            Plantillas HTML de cada pantalla
├── nucleo/            Funciones de apoyo (validación, subida de imágenes)
├── recursos/          Hojas de estilo, JavaScript e imágenes de la interfaz
├── pruebas/           Scripts de pruebas
├── database/          Respaldo de la base de datos, migraciones y scripts
├── galeria/           Fotos de los componentes, diagramas y figuras del documento
└── Documentos/        Documento principal, informes, actas y guía de la base de datos
```

## Documentación

La documentación formal del proyecto está en la carpeta `Documentos/`:

- `Documento Principal/Hardware Solutions.docx`: documento del proyecto en formato APA 7.
- `Base de Datos/`: guía de la base de datos, diccionario de datos, restricciones de campos y esquema exportado.
- `Informes/`: informes de requisitos y de la propuesta técnica.
- `Actas de Sesiones/`: actas de avance del desarrollo.

## Equipo

| Integrante | Rol |
|---|---|
| Edward Steven Peñaranda Diaz | Líder del proyecto y desarrollador back-end |
| Frank Esneyder Villamizar Ramírez | Desarrollador front-end |
| Jhostin Sneyder Garza Llanes | Desarrollador front-end |
| Juan David Betancur Castro | Desarrollador front-end |
| Richard Albeiro Sepulveda Martínez | Desarrollador front-end |

**Instructora líder:** Jenniffer María Yepes Manjarres

## Estado

En desarrollo. La lógica del servidor y el panel de administración están terminados; las interfaces públicas están en desarrollo por el equipo de front-end.
