-- ============================================================
--  GESTIONALE PRO — Schema Database
--  Versione: 1.0.0
--  Charset: utf8mb4 (supporto emoji e caratteri estesi)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `gestionale_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gestionale_db`;

-- ------------------------------------------------------------
--  Tabella: users
--  Contiene gli account di tutti gli utenti del sistema
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `nome`         VARCHAR(60)       NOT NULL,
  `cognome`      VARCHAR(60)       NOT NULL,
  `email`        VARCHAR(180)      NOT NULL,
  `password`     VARCHAR(255)      NOT NULL,           -- bcrypt hash
  `ruolo`        ENUM('admin','user') NOT NULL DEFAULT 'user',
  `attivo`       TINYINT(1)        NOT NULL DEFAULT 1, -- 0 = disabilitato
  `last_login`   DATETIME          NULL,
  `created_at`   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `idx_ruolo`  (`ruolo`),
  KEY `idx_attivo` (`attivo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Tabella: categorie
--  Lookup delle categorie associate ai dati
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorie` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `nome`        VARCHAR(100)  NOT NULL,
  `colore`      VARCHAR(7)    NOT NULL DEFAULT '#6c757d', -- hex color
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Tabella: dati
--  Record principali gestiti dal sistema
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `dati` (
  `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `titolo`          VARCHAR(255)  NOT NULL,
  `descrizione`     TEXT          NULL,
  `categoria_id`    INT UNSIGNED  NULL,
  `stato`           ENUM('attivo','archiviato','bozza') NOT NULL DEFAULT 'attivo',
  `priorita`        TINYINT(1)    NOT NULL DEFAULT 2,   -- 1=alta 2=media 3=bassa
  `data_creazione`  DATE          NOT NULL,
  `utente_id`       INT UNSIGNED  NOT NULL,
  `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_utente`    (`utente_id`),
  KEY `idx_categoria` (`categoria_id`),
  KEY `idx_stato`     (`stato`),
  KEY `idx_data`      (`data_creazione`),
  CONSTRAINT `fk_dati_utente`
    FOREIGN KEY (`utente_id`)    REFERENCES `users`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dati_categoria`
    FOREIGN KEY (`categoria_id`) REFERENCES `categorie` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Tabella: sessioni_log
--  Audit trail degli accessi (opzionale, utile per sicurezza)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessioni_log` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `utente_id`   INT UNSIGNED  NOT NULL,
  `ip`          VARCHAR(45)   NOT NULL,
  `user_agent`  VARCHAR(300)  NULL,
  `azione`      VARCHAR(50)   NOT NULL, -- login / logout / failed
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_utente` (`utente_id`),
  KEY `idx_azione` (`azione`),
  CONSTRAINT `fk_log_utente`
    FOREIGN KEY (`utente_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  DATI DI SEED — popolamento iniziale
-- ============================================================

-- Utente Admin (password: Admin@1234)
INSERT INTO `users` (`nome`, `cognome`, `email`, `password`, `ruolo`) VALUES
('Super', 'Admin', 'admin@gestionale.it',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uSUlWbBey', -- Admin@1234
 'admin');

-- Utente demo (password: User@1234)
INSERT INTO `users` (`nome`, `cognome`, `email`, `password`, `ruolo`) VALUES
('Mario', 'Rossi', 'mario@gestionale.it',
 '$2y$12$tDZHE5oJxvAL1aaVqDPlxuVhMGHEhWgRHp3dTrYWAbI60YxBvv1eC', -- User@1234
 'user');

-- Categorie di esempio
INSERT INTO `categorie` (`nome`, `colore`) VALUES
('Commerciale',  '#0d6efd'),
('Tecnico',      '#198754'),
('Amministrativo','#ffc107'),
('Marketing',    '#dc3545'),
('HR',           '#6f42c1');

-- Dati di esempio
INSERT INTO `dati` (`titolo`, `descrizione`, `categoria_id`, `stato`, `priorita`, `data_creazione`, `utente_id`) VALUES
('Contratto Cliente ABC',      'Contratto annuale di fornitura servizi per il cliente ABC SpA.', 1, 'attivo',     1, '2024-01-15', 1),
('Manutenzione Server',        'Intervento programmato di aggiornamento sistemi operativi.',    2, 'attivo',     2, '2024-02-20', 1),
('Budget Q1 2024',             'Pianificazione budget del primo trimestre 2024.',               3, 'archiviato', 2, '2024-01-01', 1),
('Campagna Email Primavera',   'Lancio newsletter stagionale per clienti premium.',             4, 'attivo',     1, '2024-03-10', 2),
('Selezione Sviluppatore PHP', 'Ricerca e selezione profilo backend per progetto interno.',    5, 'bozza',      3, '2024-03-05', 2),
('Offerta Progetto XYZ',       'Preventivo per sviluppo portale e-commerce cliente XYZ.',      1, 'attivo',     1, '2024-03-18', 2),
('Backup Settimanale',         'Verifica e documentazione backup automatici infrastruttura.',  2, 'attivo',     3, '2024-03-22', 1),
('Report Vendite Febbraio',    'Analisi andamento vendite del mese di febbraio 2024.',         3, 'archiviato', 2, '2024-03-01', 1);
