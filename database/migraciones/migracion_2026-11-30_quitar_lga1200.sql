-- =====================================================================
-- Hardware Solutions - Migración del 30 de noviembre de 2026
--
-- Decisión del equipo: la plataforma solo maneja los sockets
-- LGA1700 y LGA1851 (Intel) y AM4 y AM5 (AMD). Se retira LGA1200.
--
-- Antes de este cambio no había procesadores ni placas madre LGA1200;
-- solo algunos coolers lo tenían marcado como socket compatible.
--
-- CÓMO EJECUTARLA (una sola vez):
--   phpMyAdmin -> base de datos "proyecto" -> Importar -> este archivo.
-- Después, ejecutar database\exportar_bdd.bat y hacer commit.
-- El cambio en config/categorias.php ya viene en el mismo commit.
-- =====================================================================

-- 1) Procesadores y placas madre. Van primero a propósito: si alguno
--    todavía usara LGA1200, MySQL rechaza el cambio con el error
--    "Data truncated for column 'socket'" y la migración se detiene
--    aquí, antes de borrar nada. En ese caso, cambia o elimina esos
--    componentes y vuelve a ejecutarla.
ALTER TABLE `cpu`
  MODIFY `socket` ENUM('LGA1700','LGA1851','AM4','AM5') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

ALTER TABLE `placa_madre`
  MODIFY `socket` ENUM('LGA1700','LGA1851','AM4','AM5') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

-- 2) Los coolers dejan de listar LGA1200 entre sus sockets compatibles.
DELETE FROM `cooler_socket` WHERE `socket` = 'LGA1200';

-- 3) La lista de sockets de los coolers queda con los cuatro sockets.
ALTER TABLE `cooler_socket`
  MODIFY `socket` ENUM('LGA1700','LGA1851','AM4','AM5') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;
