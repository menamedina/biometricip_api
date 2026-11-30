ALTER TABLE `users`
    ADD COLUMN `elimina_registro` TINYINT(1) NOT NULL DEFAULT 0
        COMMENT 'Permite al usuario eliminar registros de asistencia'
        AFTER `scope_registros`;
