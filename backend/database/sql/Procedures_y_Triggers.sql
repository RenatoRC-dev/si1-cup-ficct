-- ============================================================
-- PROCEDURES AND TRIGGERS
-- SISTEMA WEB DE ADMISIÓN UNIVERSITARIA CUP - FICCT
-- PostgreSQL
-- Basado en la base de datos definitiva.
-- No incluye inserts.
-- No reemplaza la lógica del backend.
-- ============================================================

-- ============================================================
-- LIMPIEZA DE TRIGGERS
-- ============================================================

DROP TRIGGER IF EXISTS trg_control_bloqueo_usuario ON "USUARIO";
DROP TRIGGER IF EXISTS trg_validar_pago ON "PAGO";
DROP TRIGGER IF EXISTS trg_validar_grupo_postulante ON "GRUPO_POSTULANTE";
DROP TRIGGER IF EXISTS trg_validar_asignacion_academica ON "ASIGNACION_ACADEMICA";
DROP TRIGGER IF EXISTS trg_validar_calificacion ON "CALIFICACION";

-- ============================================================
-- LIMPIEZA DE FUNCIONES
-- ============================================================

DROP FUNCTION IF EXISTS fn_control_bloqueo_usuario();
DROP FUNCTION IF EXISTS fn_validar_pago();
DROP FUNCTION IF EXISTS fn_validar_grupo_postulante();
DROP FUNCTION IF EXISTS fn_validar_asignacion_academica();
DROP FUNCTION IF EXISTS fn_validar_calificacion();

-- ============================================================
-- LIMPIEZA DE PROCEDIMIENTOS
-- ============================================================

DROP PROCEDURE IF EXISTS sp_habilitar_postulante(BIGINT, BIGINT);
DROP PROCEDURE IF EXISTS sp_calcular_resultados_academicos_gestion(BIGINT, BIGINT);
DROP PROCEDURE IF EXISTS sp_asignar_admision_gestion(BIGINT, BIGINT);
DROP PROCEDURE IF EXISTS sp_publicar_resultados_gestion(BIGINT, BIGINT);

-- ============================================================
-- 1. TRIGGER: CONTROL DE BLOQUEO DE USUARIO
-- Responsabilidad:
-- Si el usuario llega a 3 intentos fallidos, queda bloqueado.
-- El backend incrementa intentos; la BD solo asegura el bloqueo.
-- ============================================================

CREATE OR REPLACE FUNCTION fn_control_bloqueo_usuario()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.intentos_fallidos >= NEW.max_intentos THEN
        NEW.estado = 'BLOQUEADO';

        IF NEW.bloqueado_en IS NULL THEN
            NEW.bloqueado_en = NOW();
        END IF;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_control_bloqueo_usuario
BEFORE INSERT OR UPDATE OF intentos_fallidos ON "USUARIO"
FOR EACH ROW
EXECUTE FUNCTION fn_control_bloqueo_usuario();

-- ============================================================
-- 2. TRIGGER: VALIDAR PAGO
-- Responsabilidad:
-- Evitar pagos confirmados incompletos.
-- La integración real con la pasarela la maneja el backend.
-- ============================================================

CREATE OR REPLACE FUNCTION fn_validar_pago()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.estado = 'CONFIRMADO' THEN
        IF NEW.monto <= 0 THEN
            RAISE EXCEPTION 'No se puede confirmar un pago con monto menor o igual a cero.';
        END IF;

        IF NEW.codigo_transaccion IS NULL OR TRIM(NEW.codigo_transaccion) = '' THEN
            RAISE EXCEPTION 'No se puede confirmar el pago sin código de transacción.';
        END IF;

        IF NEW.fecha_confirmacion IS NULL THEN
            RAISE EXCEPTION 'No se puede confirmar el pago sin fecha de confirmación.';
        END IF;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_validar_pago
BEFORE INSERT OR UPDATE ON "PAGO"
FOR EACH ROW
EXECUTE FUNCTION fn_validar_pago();

-- ============================================================
-- 3. TRIGGER: VALIDAR ASIGNACIÓN DE POSTULANTE A GRUPO
-- Responsabilidad:
-- Evitar asignar postulantes no habilitados o superar capacidad del grupo.
-- El cálculo automático de grupos sigue siendo del backend.
-- ============================================================

CREATE OR REPLACE FUNCTION fn_validar_grupo_postulante()
RETURNS TRIGGER AS $$
DECLARE
    v_gestion_grupo BIGINT;
    v_capacidad INTEGER;
    v_gestion_postulante BIGINT;
    v_estado_postulante VARCHAR(30);
    v_ocupados INTEGER;
BEGIN
    SELECT gestion_id, capacidad_maxima
    INTO v_gestion_grupo, v_capacidad
    FROM "GRUPO"
    WHERE id = NEW.grupo_id;

    SELECT gestion_id, estado
    INTO v_gestion_postulante, v_estado_postulante
    FROM "POSTULANTE"
    WHERE id = NEW.postulante_id;

    IF v_gestion_grupo IS NULL THEN
        RAISE EXCEPTION 'El grupo indicado no existe.';
    END IF;

    IF v_gestion_postulante IS NULL THEN
        RAISE EXCEPTION 'El postulante indicado no existe.';
    END IF;

    IF v_gestion_grupo <> v_gestion_postulante THEN
        RAISE EXCEPTION 'El postulante y el grupo pertenecen a gestiones diferentes.';
    END IF;

    IF v_estado_postulante <> 'HABILITADO' THEN
        RAISE EXCEPTION 'Solo se pueden asignar postulantes habilitados a un grupo.';
    END IF;

    SELECT COUNT(*)
    INTO v_ocupados
    FROM "GRUPO_POSTULANTE"
    WHERE grupo_id = NEW.grupo_id
      AND id <> COALESCE(NEW.id, 0);

    IF v_ocupados + 1 > v_capacidad THEN
        RAISE EXCEPTION 'No se puede asignar el postulante: el grupo supera su capacidad máxima.';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_validar_grupo_postulante
BEFORE INSERT OR UPDATE ON "GRUPO_POSTULANTE"
FOR EACH ROW
EXECUTE FUNCTION fn_validar_grupo_postulante();

-- ============================================================
-- 4. TRIGGER: VALIDAR ASIGNACIÓN ACADÉMICA
-- Responsabilidad:
-- Evitar asignar docentes no contratados, docentes sin materia,
-- cruces de aula y cruces de docente.
-- ============================================================

CREATE OR REPLACE FUNCTION fn_validar_asignacion_academica()
RETURNS TRIGGER AS $$
DECLARE
    v_docente_id BIGINT;
    v_estado_contratacion VARCHAR(30);
    v_gestion_docente BIGINT;
    v_materia_id BIGINT;
    v_conflicto_aula BOOLEAN;
    v_conflicto_docente BOOLEAN;
BEGIN
    SELECT docente_id, gestion_id, estado_contratacion
    INTO v_docente_id, v_gestion_docente, v_estado_contratacion
    FROM "DOCENTE_GESTION"
    WHERE id = NEW.docente_gestion_id;

    IF v_docente_id IS NULL THEN
        RAISE EXCEPTION 'El docente de la gestión no existe.';
    END IF;

    IF v_gestion_docente <> NEW.gestion_id THEN
        RAISE EXCEPTION 'El docente no pertenece a la gestión seleccionada.';
    END IF;

    IF v_estado_contratacion <> 'CONTRATADO' THEN
        RAISE EXCEPTION 'Solo se puede asignar un docente contratado.';
    END IF;

    SELECT m.id
    INTO v_materia_id
    FROM "GRUPO_MATERIA" gm
    INNER JOIN "GESTION_MATERIA" gma ON gma.id = gm.gestion_materia_id
    INNER JOIN "MATERIA" m ON m.id = gma.materia_id
    WHERE gm.id = NEW.grupo_materia_id;

    IF v_materia_id IS NULL THEN
        RAISE EXCEPTION 'No se pudo identificar la materia del grupo.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM "DOCENTE_MATERIA"
        WHERE docente_id = v_docente_id
          AND materia_id = v_materia_id
    ) THEN
        RAISE EXCEPTION 'El docente no está habilitado para dictar la materia seleccionada.';
    END IF;

    SELECT EXISTS (
        SELECT 1
        FROM "ASIGNACION_ACADEMICA"
        WHERE gestion_id = NEW.gestion_id
          AND aula_id = NEW.aula_id
          AND dia_semana = NEW.dia_semana
          AND bloque_horario_id = NEW.bloque_horario_id
          AND estado = 'ACTIVO'
          AND id <> COALESCE(NEW.id, 0)
    )
    INTO v_conflicto_aula;

    IF v_conflicto_aula THEN
        RAISE EXCEPTION 'El aula ya está ocupada en ese día y bloque horario.';
    END IF;

    SELECT EXISTS (
        SELECT 1
        FROM "ASIGNACION_ACADEMICA"
        WHERE gestion_id = NEW.gestion_id
          AND docente_gestion_id = NEW.docente_gestion_id
          AND dia_semana = NEW.dia_semana
          AND bloque_horario_id = NEW.bloque_horario_id
          AND estado = 'ACTIVO'
          AND id <> COALESCE(NEW.id, 0)
    )
    INTO v_conflicto_docente;

    IF v_conflicto_docente THEN
        RAISE EXCEPTION 'El docente ya tiene una asignación en ese día y bloque horario.';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_validar_asignacion_academica
BEFORE INSERT OR UPDATE ON "ASIGNACION_ACADEMICA"
FOR EACH ROW
EXECUTE FUNCTION fn_validar_asignacion_academica();

-- ============================================================
-- 5. TRIGGER: VALIDAR CALIFICACIÓN
-- Responsabilidad:
-- Evitar notas para postulantes que no pertenecen a la materia/grupo.
-- No calcula promedios; eso se hace con procedure o backend.
-- ============================================================

CREATE OR REPLACE FUNCTION fn_validar_calificacion()
RETURNS TRIGGER AS $$
DECLARE
    v_gestion_evaluacion BIGINT;
    v_gestion_materia_id BIGINT;
    v_gestion_postulante BIGINT;
    v_estado_postulante VARCHAR(30);
BEGIN
    SELECT gestion_id, gestion_materia_id
    INTO v_gestion_evaluacion, v_gestion_materia_id
    FROM "EVALUACION_CONFIG"
    WHERE id = NEW.evaluacion_config_id;

    SELECT gestion_id, estado
    INTO v_gestion_postulante, v_estado_postulante
    FROM "POSTULANTE"
    WHERE id = NEW.postulante_id;

    IF v_gestion_evaluacion IS NULL THEN
        RAISE EXCEPTION 'La evaluación indicada no existe.';
    END IF;

    IF v_gestion_postulante IS NULL THEN
        RAISE EXCEPTION 'El postulante indicado no existe.';
    END IF;

    IF NEW.gestion_id <> v_gestion_evaluacion THEN
        RAISE EXCEPTION 'La calificación no corresponde a la gestión de la evaluación.';
    END IF;

    IF NEW.gestion_id <> v_gestion_postulante THEN
        RAISE EXCEPTION 'La calificación no corresponde a la gestión del postulante.';
    END IF;

    IF v_estado_postulante <> 'HABILITADO' THEN
        RAISE EXCEPTION 'Solo se pueden registrar calificaciones a postulantes habilitados.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM "GRUPO_POSTULANTE" gp
        INNER JOIN "GRUPO_MATERIA" gm ON gm.grupo_id = gp.grupo_id
        WHERE gp.postulante_id = NEW.postulante_id
          AND gm.gestion_materia_id = v_gestion_materia_id
    ) THEN
        RAISE EXCEPTION 'El postulante no pertenece al grupo/materia de la evaluación.';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_validar_calificacion
BEFORE INSERT OR UPDATE ON "CALIFICACION"
FOR EACH ROW
EXECUTE FUNCTION fn_validar_calificacion();

-- ============================================================
-- PROCEDURE 1: HABILITAR POSTULANTE
-- Responsabilidad:
-- Habilita al postulante solo si tiene código, requisitos válidos
-- y pago confirmado.
-- ============================================================

CREATE OR REPLACE PROCEDURE sp_habilitar_postulante(
    p_postulante_id BIGINT,
    p_usuario_id BIGINT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_gestion_id BIGINT;
    v_codigo_registro VARCHAR(40);
    v_requisitos_pendientes INTEGER;
    v_pagos_confirmados INTEGER;
BEGIN
    SELECT gestion_id, codigo_registro
    INTO v_gestion_id, v_codigo_registro
    FROM "POSTULANTE"
    WHERE id = p_postulante_id;

    IF v_gestion_id IS NULL THEN
        RAISE EXCEPTION 'El postulante no existe.';
    END IF;

    IF v_codigo_registro IS NULL OR TRIM(v_codigo_registro) = '' THEN
        RAISE EXCEPTION 'El postulante no puede ser habilitado sin código de registro.';
    END IF;

    SELECT COUNT(*)
    INTO v_requisitos_pendientes
    FROM "REQUISITO" r
    LEFT JOIN "POSTULANTE_REQUISITO" pr
        ON pr.requisito_id = r.id
       AND pr.postulante_id = p_postulante_id
    WHERE r.gestion_id = v_gestion_id
      AND r.obligatorio = TRUE
      AND r.estado = 'ACTIVO'
      AND COALESCE(pr.estado, 'PENDIENTE') <> 'VALIDO';

    IF v_requisitos_pendientes > 0 THEN
        RAISE EXCEPTION 'No se puede habilitar: existen requisitos obligatorios pendientes o no válidos.';
    END IF;

    SELECT COUNT(*)
    INTO v_pagos_confirmados
    FROM "PAGO"
    WHERE postulante_id = p_postulante_id
      AND estado = 'CONFIRMADO';

    IF v_pagos_confirmados = 0 THEN
        RAISE EXCEPTION 'No se puede habilitar: no existe pago confirmado.';
    END IF;

    UPDATE "POSTULANTE"
    SET estado = 'HABILITADO',
        actualizado_en = NOW()
    WHERE id = p_postulante_id;

    INSERT INTO "BITACORA" (
        usuario_id,
        accion,
        tabla_afectada,
        registro_id,
        modulo,
        descripcion
    )
    VALUES (
        p_usuario_id,
        'VALIDAR_REQUISITO',
        'POSTULANTE',
        p_postulante_id,
        'GESTION_POSTULANTE',
        'Postulante habilitado para cursar el CUP'
    );
END;
$$;

-- ============================================================
-- PROCEDURE 2: CALCULAR RESULTADOS ACADÉMICOS POR GESTIÓN
-- Responsabilidad:
-- Calcula resultado por materia y resultado académico general.
-- Regla:
-- - Cada materia debe tener sus evaluaciones completas.
-- - Aprobación por materia: promedio_materia >= nota mínima.
-- - Aprobación general: todas las materias aprobadas.
-- ============================================================

CREATE OR REPLACE PROCEDURE sp_calcular_resultados_academicos_gestion(
    p_gestion_id BIGINT,
    p_usuario_id BIGINT
)
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO "RESULTADO_MATERIA" (
        gestion_id,
        postulante_id,
        gestion_materia_id,
        promedio_materia,
        estado,
        calculado_en,
        actualizado_en
    )
    WITH base AS (
        SELECT
            p.gestion_id,
            p.id AS postulante_id,
            gm.gestion_materia_id,
            g.nota_minima_aprobacion,
            COUNT(ec.id) AS evaluaciones_esperadas,
            COUNT(c.id) AS notas_registradas,
            ROUND(
                COALESCE(
                    SUM(c.nota * ec.ponderacion) / NULLIF(SUM(ec.ponderacion), 0),
                    0
                ),
                2
            ) AS promedio_materia
        FROM "POSTULANTE" p
        INNER JOIN "GESTION" g ON g.id = p.gestion_id
        INNER JOIN "GRUPO_POSTULANTE" gp ON gp.postulante_id = p.id
        INNER JOIN "GRUPO_MATERIA" gm ON gm.grupo_id = gp.grupo_id
        INNER JOIN "EVALUACION_CONFIG" ec
            ON ec.gestion_materia_id = gm.gestion_materia_id
           AND ec.gestion_id = p.gestion_id
           AND ec.estado = 'ACTIVO'
        LEFT JOIN "CALIFICACION" c
            ON c.evaluacion_config_id = ec.id
           AND c.postulante_id = p.id
        WHERE p.gestion_id = p_gestion_id
          AND p.estado = 'HABILITADO'
        GROUP BY
            p.gestion_id,
            p.id,
            gm.gestion_materia_id,
            g.nota_minima_aprobacion
    )
    SELECT
        gestion_id,
        postulante_id,
        gestion_materia_id,
        promedio_materia,
        CASE
            WHEN evaluaciones_esperadas = 3
             AND notas_registradas = 3
             AND promedio_materia >= nota_minima_aprobacion
                THEN 'APROBADO'
            WHEN evaluaciones_esperadas = 3
             AND notas_registradas = 3
             AND promedio_materia < nota_minima_aprobacion
                THEN 'REPROBADO'
            ELSE 'PENDIENTE'
        END,
        NOW(),
        NOW()
    FROM base
    ON CONFLICT (postulante_id, gestion_materia_id)
    DO UPDATE SET
        promedio_materia = EXCLUDED.promedio_materia,
        estado = EXCLUDED.estado,
        calculado_en = NOW(),
        actualizado_en = NOW();

    INSERT INTO "RESULTADO_ACADEMICO" (
        gestion_id,
        postulante_id,
        promedio_general,
        estado,
        calculado_en,
        actualizado_en
    )
    WITH resumen AS (
        SELECT
            p.gestion_id,
            p.id AS postulante_id,
            ROUND(COALESCE(AVG(rm.promedio_materia), 0), 2) AS promedio_general,
            COUNT(rm.id) AS total_materias,
            COUNT(rm.id) FILTER (WHERE rm.estado = 'PENDIENTE') AS materias_pendientes,
            COUNT(rm.id) FILTER (WHERE rm.estado = 'REPROBADO') AS materias_reprobadas
        FROM "POSTULANTE" p
        LEFT JOIN "RESULTADO_MATERIA" rm ON rm.postulante_id = p.id
        WHERE p.gestion_id = p_gestion_id
          AND p.estado = 'HABILITADO'
        GROUP BY p.gestion_id, p.id
    )
    SELECT
        gestion_id,
        postulante_id,
        promedio_general,
        CASE
            WHEN total_materias = 0 THEN 'PENDIENTE'
            WHEN materias_pendientes > 0 THEN 'PENDIENTE'
            WHEN materias_reprobadas = 0 THEN 'APROBADO'
            ELSE 'REPROBADO'
        END,
        NOW(),
        NOW()
    FROM resumen
    ON CONFLICT (postulante_id)
    DO UPDATE SET
        promedio_general = EXCLUDED.promedio_general,
        estado = EXCLUDED.estado,
        calculado_en = NOW(),
        actualizado_en = NOW();

    INSERT INTO "BITACORA" (
        usuario_id,
        accion,
        tabla_afectada,
        registro_id,
        modulo,
        descripcion
    )
    VALUES (
        p_usuario_id,
        'CALCULAR',
        'RESULTADO_ACADEMICO',
        p_gestion_id,
        'EVALUACION',
        'Cálculo de resultados académicos de la gestión'
    );
END;
$$;

-- ============================================================
-- PROCEDURE 3: ASIGNAR ADMISIÓN POR CUPOS
-- Responsabilidad:
-- Asigna admisión según:
-- - Aprobación académica.
-- - Primera opción de carrera.
-- - Cupos disponibles.
-- - Segunda opción cuando no alcanza cupo en primera.
-- ============================================================

CREATE OR REPLACE PROCEDURE sp_asignar_admision_gestion(
    p_gestion_id BIGINT,
    p_usuario_id BIGINT
)
LANGUAGE plpgsql
AS $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM "RESULTADO_ADMISION"
        WHERE gestion_id = p_gestion_id
          AND publicado = TRUE
    ) THEN
        RAISE EXCEPTION 'No se puede reasignar admisión: la gestión ya tiene resultados publicados.';
    END IF;

    DELETE FROM "RESULTADO_ADMISION"
    WHERE gestion_id = p_gestion_id
      AND publicado = FALSE;

    CREATE TEMP TABLE tmp_admision_candidato ON COMMIT DROP AS
    SELECT
        p.id AS postulante_id,
        p.carrera_primera_id,
        p.carrera_segunda_id,
        ra.promedio_general
    FROM "POSTULANTE" p
    INNER JOIN "RESULTADO_ACADEMICO" ra ON ra.postulante_id = p.id
    WHERE p.gestion_id = p_gestion_id
      AND p.estado = 'HABILITADO'
      AND ra.estado = 'APROBADO';

    INSERT INTO "RESULTADO_ADMISION" (
        gestion_id,
        postulante_id,
        estado,
        puntaje_admision,
        opcion_admision,
        observacion
    )
    SELECT
        p.gestion_id,
        p.id,
        CASE
            WHEN p.estado <> 'HABILITADO' THEN 'NO_HABILITADO'
            ELSE 'NO_ADMITIDO_REPROBACION'
        END,
        COALESCE(ra.promedio_general, 0),
        'NINGUNA',
        'Resultado generado automáticamente'
    FROM "POSTULANTE" p
    LEFT JOIN "RESULTADO_ACADEMICO" ra ON ra.postulante_id = p.id
    WHERE p.gestion_id = p_gestion_id
      AND (
            p.estado <> 'HABILITADO'
            OR COALESCE(ra.estado, 'PENDIENTE') <> 'APROBADO'
          );

    WITH primera_opcion AS (
        SELECT
            t.postulante_id,
            t.carrera_primera_id AS carrera_id,
            t.promedio_general,
            ROW_NUMBER() OVER (
                PARTITION BY t.carrera_primera_id
                ORDER BY t.promedio_general DESC, t.postulante_id ASC
            ) AS orden
        FROM tmp_admision_candidato t
    )
    INSERT INTO "RESULTADO_ADMISION" (
        gestion_id,
        postulante_id,
        estado,
        carrera_admitida_id,
        opcion_admision,
        puntaje_admision,
        orden_merito,
        observacion
    )
    SELECT
        p_gestion_id,
        po.postulante_id,
        'ADMITIDO_PRIMERA_OPCION',
        po.carrera_id,
        'PRIMERA',
        po.promedio_general,
        po.orden,
        'Admitido por primera opción'
    FROM primera_opcion po
    INNER JOIN "GESTION_CARRERA_CUPO" gcc
        ON gcc.gestion_id = p_gestion_id
       AND gcc.carrera_id = po.carrera_id
       AND gcc.estado = 'ACTIVO'
    WHERE po.orden <= gcc.cupo;

    WITH ocupados AS (
        SELECT
            carrera_admitida_id AS carrera_id,
            COUNT(*) AS total_ocupado
        FROM "RESULTADO_ADMISION"
        WHERE gestion_id = p_gestion_id
          AND estado IN ('ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION')
        GROUP BY carrera_admitida_id
    ),
    pendientes AS (
        SELECT
            t.postulante_id,
            t.carrera_segunda_id AS carrera_id,
            t.promedio_general
        FROM tmp_admision_candidato t
        LEFT JOIN "RESULTADO_ADMISION" r
            ON r.postulante_id = t.postulante_id
        WHERE r.id IS NULL
          AND t.carrera_segunda_id IS NOT NULL
    ),
    segunda_opcion AS (
        SELECT
            p.postulante_id,
            p.carrera_id,
            p.promedio_general,
            ROW_NUMBER() OVER (
                PARTITION BY p.carrera_id
                ORDER BY p.promedio_general DESC, p.postulante_id ASC
            ) AS orden
        FROM pendientes p
    )
    INSERT INTO "RESULTADO_ADMISION" (
        gestion_id,
        postulante_id,
        estado,
        carrera_admitida_id,
        opcion_admision,
        puntaje_admision,
        orden_merito,
        observacion
    )
    SELECT
        p_gestion_id,
        so.postulante_id,
        'ADMITIDO_SEGUNDA_OPCION',
        so.carrera_id,
        'SEGUNDA',
        so.promedio_general,
        so.orden,
        'Admitido por segunda opción'
    FROM segunda_opcion so
    INNER JOIN "GESTION_CARRERA_CUPO" gcc
        ON gcc.gestion_id = p_gestion_id
       AND gcc.carrera_id = so.carrera_id
       AND gcc.estado = 'ACTIVO'
    LEFT JOIN ocupados o ON o.carrera_id = so.carrera_id
    WHERE so.orden <= (gcc.cupo - COALESCE(o.total_ocupado, 0));

    INSERT INTO "RESULTADO_ADMISION" (
        gestion_id,
        postulante_id,
        estado,
        opcion_admision,
        puntaje_admision,
        observacion
    )
    SELECT
        p_gestion_id,
        t.postulante_id,
        'APROBADO_SIN_CUPO',
        'NINGUNA',
        t.promedio_general,
        'Aprobó el CUP, pero no alcanzó cupo disponible'
    FROM tmp_admision_candidato t
    LEFT JOIN "RESULTADO_ADMISION" r
        ON r.postulante_id = t.postulante_id
    WHERE r.id IS NULL;

    INSERT INTO "BITACORA" (
        usuario_id,
        accion,
        tabla_afectada,
        registro_id,
        modulo,
        descripcion
    )
    VALUES (
        p_usuario_id,
        'CALCULAR',
        'RESULTADO_ADMISION',
        p_gestion_id,
        'ADMISION',
        'Asignación de admisión por cupos de carrera'
    );
END;
$$;

-- ============================================================
-- PROCEDURE 4: PUBLICAR RESULTADOS
-- Responsabilidad:
-- Publica resultados solo si todos los postulantes tienen resultado.
-- No crea una tabla extra de publicación.
-- ============================================================

CREATE OR REPLACE PROCEDURE sp_publicar_resultados_gestion(
    p_gestion_id BIGINT,
    p_usuario_id BIGINT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_total_postulantes INTEGER;
    v_total_resultados INTEGER;
BEGIN
    SELECT COUNT(*)
    INTO v_total_postulantes
    FROM "POSTULANTE"
    WHERE gestion_id = p_gestion_id;

    SELECT COUNT(*)
    INTO v_total_resultados
    FROM "RESULTADO_ADMISION"
    WHERE gestion_id = p_gestion_id;

    IF v_total_postulantes = 0 THEN
        RAISE EXCEPTION 'No se pueden publicar resultados: la gestión no tiene postulantes.';
    END IF;

    IF v_total_resultados < v_total_postulantes THEN
        RAISE EXCEPTION 'No se pueden publicar resultados: existen postulantes sin resultado de admisión.';
    END IF;

    UPDATE "RESULTADO_ADMISION"
    SET publicado = TRUE,
        publicado_en = NOW(),
        actualizado_en = NOW()
    WHERE gestion_id = p_gestion_id;

    UPDATE "GESTION"
    SET estado = 'PUBLICADA',
        actualizado_en = NOW()
    WHERE id = p_gestion_id;

    INSERT INTO "BITACORA" (
        usuario_id,
        accion,
        tabla_afectada,
        registro_id,
        modulo,
        descripcion
    )
    VALUES (
        p_usuario_id,
        'PUBLICAR',
        'RESULTADO_ADMISION',
        p_gestion_id,
        'ADMISION',
        'Publicación de resultados finales de admisión'
    );
END;
$$;