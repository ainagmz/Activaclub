-- ActivaClub · Esquema de la base de dades (MySQL 8 / MariaDB 10.4+)
-- 4 taules, 3 relacions 1:N. «inscripcions» resol la relació N:M entre
-- persones usuàries i activitats.
-- A InfinityFree: seleccioneu primer la base de dades a phpMyAdmin i importeu aquest fitxer.

SET NAMES utf8mb4;

DROP TABLE IF EXISTS inscripcions;
DROP TABLE IF EXISTS activitats;
DROP TABLE IF EXISTS installacions;
DROP TABLE IF EXISTS usuaris;

CREATE TABLE usuaris (
    id_usuari       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom             VARCHAR(50)  NOT NULL,
    cognoms         VARCHAR(100) NOT NULL,
    email           VARCHAR(120) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,              -- mai la contrasenya en clar
    telefon         VARCHAR(15)  NULL,
    data_naixement  DATE         NOT NULL,
    rol             ENUM('admin','soci') NOT NULL DEFAULT 'soci',
    data_alta       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actiu           TINYINT(1)   NOT NULL DEFAULT 1,    -- baixa lògica
    PRIMARY KEY (id_usuari),
    UNIQUE KEY uq_usuaris_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE installacions (
    id_installacio  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom             VARCHAR(80)  NOT NULL,
    tipus           VARCHAR(40)  NOT NULL,
    capacitat       SMALLINT UNSIGNED NOT NULL,
    ubicacio        VARCHAR(120) NULL,
    PRIMARY KEY (id_installacio),
    UNIQUE KEY uq_installacions_nom (nom),
    CONSTRAINT chk_installacions_capacitat CHECK (capacitat > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activitats (
    id_activitat    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_installacio  INT UNSIGNED NOT NULL,
    nom             VARCHAR(80)  NOT NULL,
    descripcio      TEXT         NULL,
    categoria       VARCHAR(40)  NOT NULL,
    dia_setmana     TINYINT UNSIGNED  NOT NULL,         -- 1 = dilluns … 7 = diumenge
    hora_inici      TIME         NOT NULL,
    durada_min      SMALLINT UNSIGNED NOT NULL,
    places_max      SMALLINT UNSIGNED NOT NULL,
    preu_mensual    DECIMAL(6,2) NOT NULL DEFAULT 0,
    actiu           TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id_activitat),
    KEY idx_activitats_horari (dia_setmana, hora_inici),
    CONSTRAINT fk_activitats_installacio FOREIGN KEY (id_installacio)
        REFERENCES installacions (id_installacio) ON DELETE RESTRICT,
    CONSTRAINT chk_activitats_dia    CHECK (dia_setmana BETWEEN 1 AND 7),
    CONSTRAINT chk_activitats_durada CHECK (durada_min BETWEEN 15 AND 240),
    CONSTRAINT chk_activitats_places CHECK (places_max > 0),
    CONSTRAINT chk_activitats_preu   CHECK (preu_mensual >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inscripcions (
    id_inscripcio   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_usuari       INT UNSIGNED NOT NULL,
    id_activitat    INT UNSIGNED NOT NULL,
    data_inscripcio DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estat           ENUM('activa','cancel·lada') NOT NULL DEFAULT 'activa',
    PRIMARY KEY (id_inscripcio),
    UNIQUE KEY uq_inscripcions_persona_activitat (id_usuari, id_activitat),
    KEY idx_inscripcions_activitat_estat (id_activitat, estat),
    CONSTRAINT fk_inscripcions_usuari FOREIGN KEY (id_usuari)
        REFERENCES usuaris (id_usuari) ON DELETE CASCADE,
    CONSTRAINT fk_inscripcions_activitat FOREIGN KEY (id_activitat)
        REFERENCES activitats (id_activitat) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
