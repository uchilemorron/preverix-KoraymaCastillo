-- Solo para instalaciones anteriores al Día 6. Seleccionar primero la base de destino.
-- No inventa nombres ni sobrescribe filas. Si hay datos incompatibles, ALTER falla.
ALTER TABLE persona ADD CONSTRAINT ck_persona_demo_pmv CHECK (
        es_simulada = 1 AND codigo LIKE 'DEMO-_%'
        AND LOWER(TRIM(nombre)) REGEXP '^(persona demo |demo[ -])[[:alnum:]]'
    );
