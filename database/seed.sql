SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'; -- E7
USE preverix;
SET NAMES utf8mb4;
-- E6: importar después de schema.sql en una base vacía.
START TRANSACTION;

INSERT INTO organizacion (id, razon_social, nombre_comercial, dominio_oficial)
VALUES (1, 'Minera Las Bambas S.A.', 'Las Bambas', 'lasbambas.com');

INSERT INTO organizacion_alias (organizacion_id, alias, idioma) VALUES
    (1, 'Minera Las Bambas', 'es'),
    (1, 'Las Bambas', 'en');

INSERT INTO sede (organizacion_id, nombre, tipo) VALUES
    (1, 'Sede corporativa', 'corporativo'),
    (1, 'Unidad de operaciones', 'operaciones');

-- Ficha y matriz del D0. Las celdas son tareas de investigación, no hallazgos.
INSERT INTO expediente (
    organizacion_id, pais, sector, oferta, relacion_actual, areas_interes,
    ruta, objetivo, hitos, idiomas, profundidad, modo, formato_reporte, estado_r00
) VALUES (
    1, 'Perú', 'Minería',
    'Productos de plástico reforzado con fibra de vidrio (FRP / PRFV): rejillas, plataformas y tuberías',
    'El proveedor nunca le ha vendido', 'Logística, compras, abastecimiento, contratos, materiales y almacenes',
    'R00', 'Identificar un cargo o canal adecuado con evidencia (R00) y recibir una primera solicitud de cotización por un medio oficial (R01)',
    'R00: cargo o canal pertinente identificado. R01: primera RFQ recibida por vía oficial',
    'español e inglés', 'estándar', 'desde cero', 'PDF', 'en_curso'
);

INSERT INTO celda_matriz (familia_funcional, nivel, aplica, prioridad, orden_critico, estado_investigacion) VALUES
    ('compras_bienes', 'gerencia', 1, 'media', NULL, 'sin_iniciar'),
    ('compras_bienes', 'jefatura_superintendencia', 1, 'alta', 1, 'sin_iniciar'),
    ('compras_bienes', 'profesional', 1, 'alta', 2, 'sin_iniciar'),
    ('contratos', 'gerencia', 1, 'baja', NULL, 'sin_iniciar'),
    ('contratos', 'jefatura_superintendencia', 1, 'media', NULL, 'sin_iniciar'),
    ('contratos', 'profesional', 1, 'media', NULL, 'sin_iniciar'),
    ('materiales_almacenes', 'gerencia', 1, 'baja', NULL, 'sin_iniciar'),
    ('materiales_almacenes', 'jefatura_superintendencia', 1, 'alta', 3, 'sin_iniciar'),
    ('materiales_almacenes', 'profesional', 1, 'media', NULL, 'sin_iniciar');

INSERT INTO fuente (
    id, tipo, referencia, codigo, es_simulada, autor, seccion, es_oficial_cliente,
    fuente_origen_id, fecha_consulta, fecha_dato, texto_fuente
) VALUES
    (1, 'enlace', 'https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad',
        NULL, 0, 'Minera Las Bambas', 'Política de privacidad', 1, NULL, '2026-12-06', '2023-12-20',
        'Minera Las Bambas S.A.'),
    (2, 'enlace', 'https://www.lasbambas.com/index.php/menu-principal-2-about-las-bambas-our-operations',
        NULL, 0, 'Minera Las Bambas', 'About Las Bambas · Our Operations', 1, NULL, '2026-12-06', NULL,
        'Las Bambas is an open-pit mine'),
    (3, 'enlace', 'https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores',
        NULL, 0, 'Minera Las Bambas', 'Registro para proveedores', 1, NULL, '2026-12-06', NULL,
        'llevamos a cabo procesos de homologación de nuestros proveedores'),
    (4, 'enlace', 'https://demo.preverix.local/DEMO-F01', 'DEMO-F01', 1, 'Autor Demo Uno',
        'DEMO: directorio y notas de ejercicios', 0, NULL, '2026-12-06', '2025-09-15', CONCAT_WS(CHAR(10),
            'DEMO-C01: Procurement Manager',
            'DEMO-C02: Jefatura de Compras',
            'DEMO-C03: Analista de Compras',
            'DEMO-C04: Gerencia de Contratos',
            'DEMO-C05: Jefatura de Contratos',
            'DEMO-C06: Analista de Contratos',
            'DEMO-C07: Warehouse Manager',
            'DEMO-C08: Superintendencia de Materiales',
            'DEMO-C09: Analista de Inventarios',
            'DEMO-C10: Especialista de Abastecimiento',
            'DEMO-C02: se sugiere revisar la pertinencia de este perfil para compras.',
            'DEMO-C08: se sugiere explorar su relación con el manejo de materiales.',
            'DEMO-C03: el alcance informado en este ejercicio es de compras locales.',
            'DEMO-002: en el ejercicio declaro que mi área es Compras.',
            'DEMO-003: el área consignada en el ejercicio es Contratos.',
            'DEMO-C05: el alcance actualizado en el ejercicio es la revisión de contratos.')),
    (5, 'enlace', 'https://demo.preverix.local/DEMO-F02', 'DEMO-F02', 1, 'Autor Demo Dos',
        'DEMO: archivo independiente de ejercicios', 0, NULL, '2026-12-06', '2023-05-10', CONCAT_WS(CHAR(10),
            'DEMO-C01: Procurement Manager',
            'DEMO-C03: el alcance informado en este ejercicio es de compras regionales.',
            'DEMO-008: el ejercicio archivado registró un puesto sin identificar.',
            'DEMO-C05: el alcance anterior en el ejercicio era el control documental.',
            'DEMO-C09: el ejercicio archivado incluía recuentos de inventario.')),
    (6, 'atestacion_usuario', 'https://demo.preverix.local/DEMO-F03', 'DEMO-F03', 1, 'Autor Demo Tres',
        'DEMO: atestaciones del usuario de prueba', 0, NULL, '2026-12-06', NULL, CONCAT_WS(CHAR(10),
            'DEMO-001: valido que el área de este perfil de prueba es Compras.',
            'DEMO-007: valido que el ejercicio no tiene un cargo asociado.'));

-- INV-2 / INV-8: títulos ficticios separados de su traducción, donde corresponda.
INSERT INTO cargo (
    id, organizacion_id, codigo, es_simulado, titulo_original, idioma_titulo,
    titulo_traducido, familia_funcional, nivel, area
) VALUES
    (1, 1, 'DEMO-C01', 1, 'Procurement Manager', 'en', 'Gerencia de Compras', 'compras_bienes', 'gerencia', 'Compras'),
    (2, 1, 'DEMO-C02', 1, 'Jefatura de Compras', 'es', NULL, 'compras_bienes', 'jefatura_superintendencia', 'Compras'),
    (3, 1, 'DEMO-C03', 1, 'Analista de Compras', 'es', NULL, 'compras_bienes', 'profesional', 'Compras'),
    (4, 1, 'DEMO-C04', 1, 'Gerencia de Contratos', 'es', NULL, 'contratos', 'gerencia', 'Contratos'),
    (5, 1, 'DEMO-C05', 1, 'Jefatura de Contratos', 'es', NULL, 'contratos', 'jefatura_superintendencia', 'Contratos'),
    (6, 1, 'DEMO-C06', 1, 'Analista de Contratos', 'es', NULL, 'contratos', 'profesional', 'Contratos'),
    (7, 1, 'DEMO-C07', 1, 'Warehouse Manager', 'en', 'Gerencia de Almacenes', 'materiales_almacenes', 'gerencia', 'Almacenes'),
    (8, 1, 'DEMO-C08', 1, 'Superintendencia de Materiales', 'es', NULL, 'materiales_almacenes', 'jefatura_superintendencia', 'Materiales'),
    (9, 1, 'DEMO-C09', 1, 'Analista de Inventarios', 'es', NULL, 'materiales_almacenes', 'profesional', 'Inventarios'),
    (10, 1, 'DEMO-C10', 1, 'Especialista de Abastecimiento', 'es', NULL, 'compras_bienes', 'profesional', 'Abastecimiento');

INSERT INTO persona (id, codigo, nombre, es_simulada, fuente_nombre_id) VALUES
    (1, 'DEMO-001', 'Persona Demo Uno', 1, NULL),
    (2, 'DEMO-002', 'Persona Demo Dos', 1, NULL),
    (3, 'DEMO-003', 'Persona Demo Tres', 1, NULL),
    (4, 'DEMO-004', 'Persona Demo Cuatro', 1, NULL),
    (5, 'DEMO-005', 'Persona Demo Cinco', 1, NULL),
    (6, 'DEMO-006', 'Persona Demo Seis', 1, NULL),
    (7, 'DEMO-007', 'Persona Demo Siete', 1, NULL),
    (8, 'DEMO-008', 'Persona Demo Ocho', 1, NULL);

-- INV-3: seis cargos ocupados, cuatro sin vínculo y dos personas con cargo desconocido.
INSERT INTO vinculo (persona_id, organizacion_id, cargo_id) VALUES
    (1, 1, 1), (2, 1, 2), (3, 1, 5), (4, 1, 6),
    (5, 1, 7), (6, 1, 8), (7, 1, NULL), (8, 1, NULL);

-- A1 a A3 son las únicas afirmaciones sobre datos reales.
INSERT INTO afirmacion (
    id, linaje_id, version, es_historico, sujeto_tipo, sujeto_id, atributo, valor,
    texto_literal, fuente_id, estado_evidencia, estado_vigencia
) VALUES
    (1, UUID(), 1, 0, 'organizacion', 1, 'razon_social', 'Minera Las Bambas S.A.',
        'Minera Las Bambas S.A.', 1, 'confirmado_cliente', 'vigente'),
    (2, UUID(), 1, 0, 'organizacion', 1, 'tipo_operacion', 'open-pit mine',
        'Las Bambas is an open-pit mine', 2, 'confirmado_cliente', 'pendiente'),
    (3, UUID(), 1, 0, 'organizacion', 1, 'proceso_evaluacion_proveedores', 'Homologación',
        'llevamos a cabo procesos de homologación de nuestros proveedores', 3, 'confirmado_cliente', 'pendiente');

-- INV-5 / E13: los hechos y las sugerencias del ejercicio citan únicamente fuentes DEMO.
INSERT INTO afirmacion (
    id, linaje_id, version, sujeto_tipo, sujeto_id, atributo, valor,
    texto_literal, fuente_id, estado_evidencia, estado_vigencia
) VALUES
    (4, UUID(), 1, 'cargo', 1, 'titulo_original', 'Procurement Manager',
        'Procurement Manager', 4, 'corroborado_independiente', 'vigente'),
    (5, UUID(), 1, 'cargo', 2, 'titulo_original', 'Jefatura de Compras',
        'Jefatura de Compras', 4, 'reportado_tercero', 'vigente'),
    (6, UUID(), 1, 'cargo', 3, 'titulo_original', 'Analista de Compras',
        'Analista de Compras', 4, 'reportado_tercero', 'vigente'),
    (7, UUID(), 1, 'cargo', 4, 'titulo_original', 'Gerencia de Contratos',
        'Gerencia de Contratos', 4, 'reportado_tercero', 'vigente'),
    (8, UUID(), 1, 'cargo', 5, 'titulo_original', 'Jefatura de Contratos',
        'Jefatura de Contratos', 4, 'reportado_tercero', 'vigente'),
    (9, UUID(), 1, 'cargo', 6, 'titulo_original', 'Analista de Contratos',
        'Analista de Contratos', 4, 'reportado_tercero', 'vigente'),
    (10, UUID(), 1, 'cargo', 7, 'titulo_original', 'Warehouse Manager',
        'Warehouse Manager', 4, 'reportado_tercero', 'vigente'),
    (11, UUID(), 1, 'cargo', 8, 'titulo_original', 'Superintendencia de Materiales',
        'Superintendencia de Materiales', 4, 'reportado_tercero', 'vigente'),
    (12, UUID(), 1, 'cargo', 9, 'titulo_original', 'Analista de Inventarios',
        'Analista de Inventarios', 4, 'reportado_tercero', 'vigente'),
    (13, UUID(), 1, 'cargo', 10, 'titulo_original', 'Especialista de Abastecimiento',
        'Especialista de Abastecimiento', 4, 'reportado_tercero', 'vigente'),
    (14, UUID(), 1, 'cargo', 2, 'pertinencia', 'Revisar su pertinencia para compras',
        'se sugiere revisar la pertinencia de este perfil para compras.', 4, 'sugerido_preverix', 'pendiente'),
    (15, UUID(), 1, 'cargo', 8, 'pertinencia', 'Explorar su relación con el manejo de materiales',
        'se sugiere explorar su relación con el manejo de materiales.', 4, 'sugerido_preverix', 'pendiente'),
    (16, UUID(), 1, 'cargo', 3, 'alcance', 'Compras locales',
        'el alcance informado en este ejercicio es de compras locales.', 4, 'pendiente_conflicto', 'pendiente'),
    (17, UUID(), 1, 'cargo', 3, 'alcance', 'Compras regionales',
        'el alcance informado en este ejercicio es de compras regionales.', 5, 'pendiente_conflicto', 'pendiente'),
    (18, UUID(), 1, 'persona', 1, 'area', 'Compras',
        'valido que el área de este perfil de prueba es Compras.', 6, 'validado_usuario', 'pendiente'),
    (19, UUID(), 1, 'persona', 2, 'area', 'Compras',
        'en el ejercicio declaro que mi área es Compras.', 4, 'declarado_profesional', 'vigente'),
    (20, UUID(), 1, 'persona', 3, 'area', 'Contratos',
        'el área consignada en el ejercicio es Contratos.', 4, 'reportado_tercero', 'vigente'),
    (21, UUID(), 1, 'persona', 7, 'situacion', 'Cargo desconocido',
        'valido que el ejercicio no tiene un cargo asociado.', 6, 'validado_usuario', 'pendiente'),
    (22, UUID(), 1, 'persona', 8, 'situacion', 'Puesto sin identificar',
        'el ejercicio archivado registró un puesto sin identificar.', 5, 'reportado_tercero', 'historico'),
    (25, UUID(), 1, 'cargo', 9, 'funcion', 'Recuentos de inventario',
        'el ejercicio archivado incluía recuentos de inventario.', 5, 'reportado_tercero', 'historico');

-- R-05: DEMO-F01 y DEMO-F02 tienen orígenes distintos y citan el mismo título.
INSERT INTO afirmacion_respaldo (afirmacion_id, fuente_id) VALUES (4, 5);

-- INV-6 / ADR-002: insertar v1 activa, archivarla y crear v2 en la misma transacción.
SET @preverix_demo_linaje = UUID();
INSERT INTO afirmacion (
    id, linaje_id, version, es_historico, sujeto_tipo, sujeto_id, atributo, valor,
    texto_literal, fuente_id, estado_evidencia, estado_vigencia
) VALUES (
    23, @preverix_demo_linaje, 1, 0, 'cargo', 5, 'alcance', 'Control documental',
    'el alcance anterior en el ejercicio era el control documental.', 5, 'reportado_tercero', 'historico'
);

UPDATE afirmacion SET es_historico = 1 WHERE id = 23 AND es_historico = 0;

INSERT INTO afirmacion (
    id, linaje_id, version, es_historico, sujeto_tipo, sujeto_id, atributo, valor,
    texto_literal, fuente_id, estado_evidencia, estado_vigencia, afirmacion_anterior_id, motivo_correccion
) VALUES (
    24, @preverix_demo_linaje, 2, 0, 'cargo', 5, 'alcance', 'Revisión de contratos',
    'el alcance actualizado en el ejercicio es la revisión de contratos.', 4, 'reportado_tercero', 'vigente',
    23, 'DEMO: sustituir el alcance anterior por el documentado en el ejercicio actualizado.'
);

-- E6 / R-21.1: planificación DEMO, con fechas relativas a la carga y homologación como contexto oficial.
SET @preverix_demo_canal = 'Registro de proveedores de Minera Las Bambas (canal oficial)';
INSERT INTO accion (
    id, paso, cargo_id, canal, objetivo, responsable, fecha_prevista,
    estado, pertinencia, confianza, es_sugerida
) VALUES
    (1, 1, NULL, @preverix_demo_canal, 'DEMO: preparar el registro como proveedor.', 'DEMO-Responsable', CURRENT_DATE + INTERVAL 7 DAY, 'pendiente', 'alta', 'media', 0),
    (2, 2, NULL, @preverix_demo_canal, 'DEMO: revisar la categoría aplicable a la oferta FRP / PRFV.', 'DEMO-Responsable', CURRENT_DATE + INTERVAL 14 DAY, 'pendiente', 'alta', 'media', 0),
    (3, 3, NULL, @preverix_demo_canal, 'DEMO: identificar un interlocutor por el canal de proveedores.', 'DEMO-Responsable', CURRENT_DATE + INTERVAL 21 DAY, 'pendiente', 'alta', 'baja', 0),
    (4, 4, NULL, @preverix_demo_canal, 'DEMO: preparar una presentación de la oferta técnica.', 'DEMO-Responsable', CURRENT_DATE + INTERVAL 28 DAY, 'pendiente', 'media', 'media', 0),
    (5, 5, NULL, @preverix_demo_canal, 'DEMO: revisar los requisitos aplicables a la evaluación y homologación.', 'DEMO-Responsable', CURRENT_DATE + INTERVAL 35 DAY, 'pendiente', 'alta', 'media', 0),
    (6, 6, NULL, @preverix_demo_canal, 'DEMO: dar seguimiento a una eventual solicitud de cotización por la vía oficial.', 'DEMO-Responsable', CURRENT_DATE + INTERVAL 42 DAY, 'pendiente', 'alta', 'baja', 0);

INSERT INTO accion_evidencia (accion_id, afirmacion_id) VALUES
    (1, 3), (2, 3), (3, 3), (4, 3), (5, 3), (6, 3);

COMMIT;

-- Conteos esperados tras cargar en una base vacía:
-- organizacion: 1; organizacion_alias: 2; sede: 2; expediente: 1.
-- fuente: 6; cargo: 10; persona: 8; vinculo: 8.
-- afirmacion: 25; afirmacion_respaldo: 1; celda_matriz: 9.
-- accion: 6; accion_evidencia: 6.
-- registro_rechazo: 0; extraccion: 0; busqueda_celda: 0; auditoria: 0; vacio: 0.
