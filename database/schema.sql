SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'; -- E7
CREATE DATABASE IF NOT EXISTS preverix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE preverix;
SET NAMES utf8mb4;
-- E1: reinstalación del esquema. Estas sentencias eliminan los datos existentes.
DROP VIEW IF EXISTS v_auditoria_dia5; DROP TABLE IF EXISTS informe_auditoria; DROP VIEW IF EXISTS v_afirmacion_vigente; DROP TABLE IF EXISTS descarte; -- E17 (Día 4): la tabla de descartes depende de extraccion.
DROP TABLE IF EXISTS accion_evidencia;
DROP TABLE IF EXISTS accion; DROP TABLE IF EXISTS plan_r01;
DROP TABLE IF EXISTS vacio;
DROP TABLE IF EXISTS auditoria;
DROP TABLE IF EXISTS busqueda_celda;
DROP TABLE IF EXISTS celda_matriz;
DROP TABLE IF EXISTS extraccion;
DROP TABLE IF EXISTS registro_rechazo;
DROP TABLE IF EXISTS afirmacion_respaldo;
DROP TABLE IF EXISTS afirmacion;
DROP TABLE IF EXISTS vinculo;
DROP TABLE IF EXISTS persona;
DROP TABLE IF EXISTS fuente;
DROP TABLE IF EXISTS cargo;
DROP TABLE IF EXISTS expediente;
DROP TABLE IF EXISTS sede;
DROP TABLE IF EXISTS organizacion_alias;
DROP TABLE IF EXISTS organizacion;

CREATE TABLE organizacion (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    razon_social VARCHAR(200) NOT NULL,
    nombre_comercial VARCHAR(200) NOT NULL,
    dominio_oficial VARCHAR(253) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE organizacion_alias (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    alias VARCHAR(200) NOT NULL,
    idioma ENUM('es', 'en') NOT NULL, -- E6: alias en español e inglés.
    CONSTRAINT fk_alias_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sede (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    tipo ENUM('corporativo', 'operaciones') NOT NULL, -- R-11: clasificación documentada de sede.
    CONSTRAINT fk_sede_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expediente (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organizacion_id BIGINT UNSIGNED NOT NULL, -- R-09: cliente obligatorio.
    pais VARCHAR(100) NOT NULL, -- E3: país obligatorio en P1.
    sector VARCHAR(150) NOT NULL,
    oferta VARCHAR(500) NOT NULL,
    relacion_actual VARCHAR(500) NULL,
    ruta ENUM('R00', 'R01') NOT NULL, -- R-09: rutas del caso.
    objetivo TEXT NOT NULL,
    profundidad VARCHAR(100) NOT NULL DEFAULT 'estándar',
    modo VARCHAR(100) NOT NULL DEFAULT 'desde cero',
    formato_reporte VARCHAR(50) NOT NULL DEFAULT 'PDF',
    estado_r00 ENUM('en_curso', 'cerrado_parcial', 'cerrado_total') NOT NULL DEFAULT 'en_curso', -- R-10.
    areas_interes TEXT NULL,
    hitos TEXT NULL,
    idiomas VARCHAR(100) NULL,
    fecha_cierre DATE NULL,
    UNIQUE KEY uq_expediente_organizacion (organizacion_id), -- R-09: máximo un expediente por cliente.
    CONSTRAINT fk_expediente_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT ck_expediente_obligatorios CHECK (CHAR_LENGTH(TRIM(pais)) > 0 AND CHAR_LENGTH(TRIM(oferta)) > 0 AND CHAR_LENGTH(TRIM(objetivo)) > 0) -- E3 / R-09: P1 no admite país, oferta ni objetivo vacíos.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cargo (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    codigo VARCHAR(30) COLLATE utf8mb4_bin NULL, -- E4: opcional para un cargo real.
    es_simulado TINYINT NOT NULL,
    titulo_original VARCHAR(255) NOT NULL, -- INV-2: título literal, idioma y traducción separados.
    idioma_titulo VARCHAR(15) NOT NULL,
    titulo_traducido VARCHAR(255) NULL, -- INV-2: traducción opcional.
    familia_funcional ENUM('compras_bienes', 'contratos', 'materiales_almacenes') NOT NULL, -- R-11.
    nivel ENUM('gerencia', 'jefatura_superintendencia', 'profesional') NOT NULL, -- R-11.
    area VARCHAR(200) NOT NULL,
    sede_id BIGINT UNSIGNED NULL, -- R-11: sede opcional.
    UNIQUE KEY uq_cargo_codigo (codigo), -- E4: código único cuando existe.
    CONSTRAINT ck_cargo_simulado_booleano CHECK (es_simulado IN (0, 1)), -- E4.
    CONSTRAINT ck_cargo_codigo_demo CHECK (
        es_simulado = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%')
    ), -- INV-8 / E4: prefijo obligatorio para cargos simulados.
    CONSTRAINT fk_cargo_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_cargo_sede FOREIGN KEY (sede_id) REFERENCES sede (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fuente (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('enlace', 'documento', 'atestacion_usuario') NOT NULL, -- R-13: tipos de fuente.
    referencia VARCHAR(500) NOT NULL, -- E10: contiene la URL si el tipo es enlace.
    codigo VARCHAR(30) COLLATE utf8mb4_bin NULL,
    es_simulada TINYINT NOT NULL,
    autor VARCHAR(200) NOT NULL,
    seccion VARCHAR(200) NOT NULL,
    es_oficial_cliente TINYINT NOT NULL,
    fuente_origen_id BIGINT UNSIGNED NULL, -- R-05: origen opcional de una republicación.
    fecha_consulta DATE NOT NULL, -- INV-4: consulta obligatoria.
    fecha_dato DATE NULL, -- INV-4: fecha del dato opcional.
    texto_fuente TEXT NOT NULL,
    UNIQUE KEY uq_fuente_codigo (codigo), -- E4: código único cuando existe.
    CONSTRAINT ck_fuente_simulada_booleana CHECK (es_simulada IN (0, 1)), -- E4.
    CONSTRAINT ck_fuente_oficial_booleana CHECK (es_oficial_cliente IN (0, 1)), -- R-13.
    CONSTRAINT ck_fuente_codigo_demo CHECK (
        es_simulada = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%')
    ), -- INV-8 / E4: prefijo obligatorio para fuentes simuladas.
    CONSTRAINT ck_fuente_simulada_no_oficial CHECK (es_simulada = 0 OR es_oficial_cliente = 0), -- E4.
    CONSTRAINT ck_fuente_fecha_consulta CHECK (fecha_consulta >= '1900-01-01'), -- INV-4 / E8.
    CONSTRAINT ck_fuente_fecha_dato CHECK (fecha_dato IS NULL OR fecha_dato <= fecha_consulta), -- INV-4 / E8.
    CONSTRAINT ck_fuente_referencia_enlace CHECK (
        tipo <> 'enlace' OR referencia LIKE 'http://%' OR referencia LIKE 'https://%'
    ), -- E10: un enlace usa la referencia HTTP(S) existente.
    CONSTRAINT ck_fuente_metadatos CHECK (
        CHAR_LENGTH(TRIM(referencia)) > 0 AND CHAR_LENGTH(TRIM(autor)) > 0
        AND CHAR_LENGTH(TRIM(seccion)) > 0 AND CHAR_LENGTH(texto_fuente) BETWEEN 1 AND 10000
    ), -- R-13: metadatos obligatorios y límite del texto.
    CONSTRAINT fk_fuente_origen FOREIGN KEY (fuente_origen_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INV-3 / INV-8: la persona carece de cargo y de columnas de contacto.
CREATE TABLE persona (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) COLLATE utf8mb4_bin NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    es_simulada TINYINT NOT NULL,
    fuente_nombre_id BIGINT UNSIGNED NULL,
    UNIQUE KEY uq_persona_codigo (codigo), -- INV-8.
    -- El PMV solo admite identidades expresamente simuladas (D0 R-07, Día 3 §3.3).
    CONSTRAINT ck_persona_demo_pmv CHECK (
        es_simulada = 1 AND codigo LIKE 'DEMO-_%'
        AND LOWER(TRIM(nombre)) REGEXP '^(persona demo |demo[ -])[[:alnum:]]'
    ),
    CONSTRAINT ck_persona_procedencia CHECK (
        (es_simulada = 1 AND codigo LIKE 'DEMO-%')
        OR (es_simulada = 0 AND fuente_nombre_id IS NOT NULL)
    ), -- INV-8: DEMO para simuladas y fuente obligatoria para reales.
    -- La referencia se conserva por compatibilidad con el modelo de procedencia.
    CONSTRAINT fk_persona_fuente_nombre FOREIGN KEY (fuente_nombre_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vinculo (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    persona_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    cargo_id BIGINT UNSIGNED NULL, -- INV-3: el vínculo puede existir sin un cargo conocido.
    fecha_inicio DATE NULL, -- INV-3: fechas opcionales.
    fecha_fin DATE NULL,
    CONSTRAINT fk_vinculo_persona FOREIGN KEY (persona_id) REFERENCES persona (id), -- INV-3.
    CONSTRAINT fk_vinculo_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id), -- INV-3.
    CONSTRAINT fk_vinculo_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id) -- INV-3.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    linaje_id CHAR(36) NOT NULL, -- INV-6: UUID del linaje.
    version INT UNSIGNED NOT NULL,
    es_historico TINYINT NOT NULL DEFAULT 0,
    linaje_vigente CHAR(36) GENERATED ALWAYS AS (IF(es_historico = 0, linaje_id, NULL)) STORED, -- INV-6 / E9.
    sujeto_tipo ENUM('cargo', 'persona', 'vinculo', 'sede', 'organizacion') NOT NULL,
    sujeto_id BIGINT UNSIGNED NOT NULL,
    atributo VARCHAR(150) NOT NULL,
    valor TEXT NOT NULL,
    texto_literal TEXT NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL, -- INV-1: fuente obligatoria incluso mediante SQL directo.
    estado_evidencia ENUM(
        'confirmado_cliente', 'declarado_profesional', 'corroborado_independiente',
        'reportado_tercero', 'sugerido_preverix', 'pendiente_conflicto', 'validado_usuario'
    ) NOT NULL, -- INV-5 / E8: siete valores, sin DEFAULT.
    estado_vigencia ENUM('vigente', 'pendiente', 'historico') NOT NULL, -- INV-5 / E8: tres valores, sin DEFAULT.
    afirmacion_anterior_id BIGINT UNSIGNED NULL,
    motivo_correccion VARCHAR(500) NULL,
    UNIQUE KEY uq_afirmacion_linaje_vigente (linaje_vigente), -- INV-6 / E9: máximo una activa por linaje.
    UNIQUE KEY uq_afirmacion_linaje_version (linaje_id, version), -- INV-6: número de versión único en su linaje.
    KEY ix_afirmacion_sujeto (sujeto_tipo, sujeto_id, atributo), -- E5: detalle por sujeto y atributo.
    CONSTRAINT ck_afirmacion_version CHECK (version >= 1), -- INV-6: las versiones empiezan en 1.
    CONSTRAINT ck_afirmacion_historico CHECK (es_historico IN (0, 1)), -- INV-6: indicador booleano.
    CONSTRAINT ck_afirmacion_motivo CHECK (
        version = 1 OR (motivo_correccion IS NOT NULL AND CHAR_LENGTH(TRIM(motivo_correccion)) > 0)
    ), -- INV-6 / R-14: motivo obligatorio en una corrección.
    CONSTRAINT ck_afirmacion_estado_evidencia CHECK (estado_evidencia <> ''), -- INV-5 / E8.
    CONSTRAINT ck_afirmacion_estado_vigencia CHECK (estado_vigencia <> ''), -- INV-5 / E8.
    CONSTRAINT fk_afirmacion_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id) ON DELETE RESTRICT, -- INV-1.
    CONSTRAINT fk_afirmacion_anterior FOREIGN KEY (afirmacion_anterior_id) REFERENCES afirmacion (id) -- INV-6.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion_respaldo (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    UNIQUE KEY uq_afirmacion_respaldo (afirmacion_id, fuente_id), -- R-05: una fila por fuente de respaldo.
    CONSTRAINT fk_respaldo_afirmacion FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id),
    CONSTRAINT fk_respaldo_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE registro_rechazo (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entidad VARCHAR(100) NOT NULL,
    motivo TEXT NOT NULL,
    datos_intentados JSON NOT NULL, -- INV-1 / ADR-001: PHP limita cada campo a 1000 caracteres.
    origen VARCHAR(20) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_rechazo_origen CHECK (origen IN ('formulario', 'extractor')) -- INV-1 / R-01.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE extraccion (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fuente_id BIGINT UNSIGNED NOT NULL,
    estado ENUM('pendiente', 'procesada', 'fallida') NOT NULL DEFAULT 'pendiente', -- R-17.
    respuesta_json JSON NULL,
    error TEXT NULL,
    intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT ck_extraccion_intentos CHECK (intentos <= 3), -- R-17: límite de intentos.
    CONSTRAINT fk_extraccion_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE celda_matriz (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    familia_funcional ENUM('compras_bienes', 'contratos', 'materiales_almacenes') NOT NULL, -- R-11.
    nivel ENUM('gerencia', 'jefatura_superintendencia', 'profesional') NOT NULL, -- R-11.
    aplica TINYINT NOT NULL DEFAULT 1,
    prioridad ENUM('alta', 'media', 'baja') NOT NULL, -- R-19: prioridad de investigación.
    orden_critico INT UNSIGNED NULL,
    estado_investigacion ENUM('sin_iniciar', 'en_curso', 'con_evidencia', 'vacio') NOT NULL DEFAULT 'sin_iniciar', -- R-18.
    UNIQUE KEY uq_celda_familia_nivel (familia_funcional, nivel), -- E6: una celda por combinación.
    CONSTRAINT ck_celda_aplica CHECK (aplica IN (0, 1)) -- R-08.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE busqueda_celda (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    celda_matriz_id BIGINT UNSIGNED NOT NULL,
    consulta VARCHAR(500) NOT NULL, -- R-18: máximo 500 caracteres.
    idioma ENUM('es', 'en') NOT NULL, -- R-18.
    fecha DATE NOT NULL,
    resultado VARCHAR(500) NOT NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    fuentes_oficiales TINYINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT ck_busqueda_revision CHECK (revision >= 1), -- R-18.
    CONSTRAINT ck_busqueda_fuentes_primera_revision CHECK (revision <> 1 OR fuentes_oficiales <= 3), -- R-18.2.
    CONSTRAINT fk_busqueda_celda FOREIGN KEY (celda_matriz_id) REFERENCES celda_matriz (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE auditoria (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    limitaciones TEXT NOT NULL,
    CONSTRAINT ck_auditoria_limitaciones CHECK (CHAR_LENGTH(TRIM(limitaciones)) > 0) -- R-19.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vacio (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    auditoria_id BIGINT UNSIGNED NOT NULL,
    celda_matriz_id BIGINT UNSIGNED NOT NULL,
    motivo VARCHAR(500) NOT NULL, -- R-19: motivo de la falta de evidencia.
    tarea_correctiva VARCHAR(500) NOT NULL, -- R-19: tarea asociada al vacío.
    CONSTRAINT fk_vacio_auditoria FOREIGN KEY (auditoria_id) REFERENCES auditoria (id),
    CONSTRAINT fk_vacio_celda FOREIGN KEY (celda_matriz_id) REFERENCES celda_matriz (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE accion (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    paso INT UNSIGNED NOT NULL,
    cargo_id BIGINT UNSIGNED NULL, -- R-20: una acción puede dirigirse solo a un canal.
    canal VARCHAR(200) NOT NULL,
    objetivo VARCHAR(500) NOT NULL,
    responsable VARCHAR(200) NOT NULL,
    fecha_prevista DATE NOT NULL,
    estado ENUM('pendiente', 'en_gestion', 'completado', 'bloqueado', 'no_requerido') NOT NULL DEFAULT 'pendiente', -- R-21 / E6.
    pertinencia ENUM('alta', 'media', 'baja') NOT NULL, -- R-20: pertinencia y confianza independientes.
    confianza ENUM('alta', 'media', 'baja') NOT NULL,
    es_sugerida TINYINT NOT NULL DEFAULT 0,
    resultado VARCHAR(1000) NULL, -- R-21: máximo 1000 caracteres.
    CONSTRAINT ck_accion_paso CHECK (paso >= 1), -- R-20: numeración de pasos.
    CONSTRAINT ck_accion_es_sugerida CHECK (es_sugerida IN (0, 1)), -- E6 / R-20.
    CONSTRAINT ck_accion_texto_obligatorio CHECK (
        CHAR_LENGTH(TRIM(canal)) > 0 AND CHAR_LENGTH(TRIM(objetivo)) > 0
        AND CHAR_LENGTH(TRIM(responsable)) > 0
    ), -- R-21.1: campos obligatorios de la acción.
    CONSTRAINT fk_accion_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE accion_evidencia (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    accion_id BIGINT UNSIGNED NOT NULL,
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    UNIQUE KEY uq_accion_evidencia (accion_id, afirmacion_id), -- R-21.1 / E6: evidencia vinculada sin duplicados.
    CONSTRAINT fk_evidencia_accion FOREIGN KEY (accion_id) REFERENCES accion (id),
    CONSTRAINT fk_evidencia_afirmacion FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

-- INV-5 / E8: validez de estados aunque la sesión que inserta carezca de modo estricto.
CREATE TRIGGER trg_afirmacion_valida_estados
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
    IF NEW.estado_evidencia IS NULL OR NEW.estado_evidencia = ''
       OR NEW.estado_vigencia IS NULL OR NEW.estado_vigencia = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los estados de evidencia y vigencia son obligatorios';
    END IF;

    -- R-04: solo una fuente oficial del cliente permite confirmado_cliente.
    IF NEW.estado_evidencia = 'confirmado_cliente' AND NEW.fuente_id IS NOT NULL
       AND NOT EXISTS (
           SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND es_oficial_cliente = 1
       ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'confirmado_cliente requiere una fuente oficial del cliente';
    END IF;

    -- INV-8 / E4 / Documento 3 §3.3. El NOT NULL de INV-1 conserva el error 1048 para una fuente nula.
    IF (NEW.sujeto_tipo = 'cargo' AND EXISTS (SELECT 1 FROM cargo WHERE id = NEW.sujeto_id AND es_simulado = 1))
       OR (NEW.sujeto_tipo = 'persona' AND EXISTS (SELECT 1 FROM persona WHERE id = NEW.sujeto_id AND es_simulada = 1)) THEN
        IF NEW.fuente_id IS NOT NULL
           AND NOT EXISTS (SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND es_simulada = 1) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un sujeto simulado solo admite fuentes simuladas';
        END IF;
    END IF;
END$$

-- INV-6 / ADR-002: solo se permite archivar. Las cadenas se comparan byte a byte.
CREATE TRIGGER trg_afirmacion_no_sobrescribe_update
BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
    IF OLD.es_historico <> 0 OR NOT (NEW.es_historico <=> 1)
       OR NOT (NEW.id <=> OLD.id)
       OR NOT (CAST(NEW.linaje_id AS BINARY) <=> CAST(OLD.linaje_id AS BINARY))
       OR NOT (NEW.version <=> OLD.version)
       OR NOT (NEW.sujeto_tipo <=> OLD.sujeto_tipo)
       OR NOT (NEW.sujeto_id <=> OLD.sujeto_id)
       OR NOT (CAST(NEW.atributo AS BINARY) <=> CAST(OLD.atributo AS BINARY))
       OR NOT (CAST(NEW.valor AS BINARY) <=> CAST(OLD.valor AS BINARY))
       OR NOT (CAST(NEW.texto_literal AS BINARY) <=> CAST(OLD.texto_literal AS BINARY))
       OR NOT (NEW.fuente_id <=> OLD.fuente_id)
       OR NOT (NEW.estado_evidencia <=> OLD.estado_evidencia)
       OR NOT (NEW.estado_vigencia <=> OLD.estado_vigencia)
       OR NOT (NEW.afirmacion_anterior_id <=> OLD.afirmacion_anterior_id)
       OR NOT (CAST(NEW.motivo_correccion AS BINARY) <=> CAST(OLD.motivo_correccion AS BINARY)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sobrescritura no permitida. Solo se permite archivar la version vigente';
    END IF;
END$$

-- INV-6 / ADR-002: conservar todas las versiones.
CREATE TRIGGER trg_afirmacion_no_sobrescribe_delete
BEFORE DELETE ON afirmacion
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado de afirmaciones no permitido';
END$$

-- INV-5 / R-04: una fuente utilizada conserva sus indicadores de procedencia.
CREATE TRIGGER trg_fuente_protege_procedencia
BEFORE UPDATE ON fuente
FOR EACH ROW
BEGIN
    IF (NOT (NEW.es_oficial_cliente <=> OLD.es_oficial_cliente)
        OR NOT (NEW.es_simulada <=> OLD.es_simulada))
       AND (EXISTS (SELECT 1 FROM afirmacion WHERE fuente_id = OLD.id)
            OR EXISTS (SELECT 1 FROM afirmacion_respaldo WHERE fuente_id = OLD.id)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede cambiar la procedencia de una fuente con afirmaciones';
    END IF;
END$$

-- INV-8 / Documento 3 §3.3: exigir una fuente oficial real para registrar una persona real.
CREATE TRIGGER trg_persona_valida_procedencia_ins
BEFORE INSERT ON persona
FOR EACH ROW
BEGIN
    IF NEW.es_simulada = 0 AND NOT EXISTS (
        SELECT 1 FROM fuente
        WHERE id = NEW.fuente_nombre_id AND es_oficial_cliente = 1 AND es_simulada = 0
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una persona real requiere una fuente oficial del cliente';
    END IF;
END$$

-- INV-8 / Documento 3 §3.3: conservar la procedencia exigida al editar una persona real.
CREATE TRIGGER trg_persona_valida_procedencia_upd
BEFORE UPDATE ON persona
FOR EACH ROW
BEGIN
    IF NEW.es_simulada = 0 AND NOT EXISTS (
        SELECT 1 FROM fuente
        WHERE id = NEW.fuente_nombre_id AND es_oficial_cliente = 1 AND es_simulada = 0
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una persona real requiere una fuente oficial del cliente';
    END IF;
END$$

-- INV-8 / Documento 3 §3.3: los respaldos de sujetos simulados también deben ser simulados.
CREATE TRIGGER trg_respaldo_valida_procedencia
BEFORE INSERT ON afirmacion_respaldo
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM afirmacion a
        LEFT JOIN cargo c ON a.sujeto_tipo = 'cargo' AND c.id = a.sujeto_id AND c.es_simulado = 1
        LEFT JOIN persona p ON a.sujeto_tipo = 'persona' AND p.id = a.sujeto_id AND p.es_simulada = 1
        WHERE a.id = NEW.afirmacion_id AND (c.id IS NOT NULL OR p.id IS NOT NULL)
    ) AND NOT EXISTS (SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND es_simulada = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un sujeto simulado solo admite fuentes simuladas';
    END IF;
END$$

DELIMITER ;

-- INV-6 / E9: versión activa, independiente del estado de vigencia del dato.
CREATE VIEW v_afirmacion_vigente AS
SELECT * FROM afirmacion WHERE es_historico = 0;
