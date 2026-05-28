-- ============================================================
-- BASE DE DATOS: SISTEMA WEB DE ADMISIÓN UNIVERSITARIA CUP - FICCT
-- PostgreSQL
-- Tablas en MAYÚSCULA y singular.
-- Sin schemas, sin ENUM externos, sin procedures, sin triggers, sin inserts.
-- Sintaxis simple y legible para equipo junior.
-- ============================================================

-- ============================================================
-- LIMPIEZA
-- ============================================================

DROP TABLE IF EXISTS
    "BITACORA",
    "CONSULTA_VOZ",
    "RESULTADO_ADMISION",
    "RESULTADO_ACADEMICO",
    "RESULTADO_MATERIA",
    "CALIFICACION",
    "EVALUACION_CONFIG",
    "ASIGNACION_ACADEMICA",
    "GRUPO_POSTULANTE",
    "GRUPO_MATERIA",
    "GRUPO",
    "BLOQUE_HORARIO",
    "TURNO",
    "AULA",
    "DOCENTE_MATERIA",
    "DOCENTE_GESTION",
    "AUTORIDAD_CARGO",
    "DOCENTE_ESPECIALIDAD",
    "ESPECIALIDAD_CARGO",
    "AUTORIDAD_ACADEMICA",
    "DOCENTE",
    "PAGO",
    "PASARELA_PAGO",
    "POSTULANTE_REQUISITO",
    "REQUISITO",
    "POSTULANTE",
    "CIUDAD",
    "CLASIFICACION_LOCALIDAD",
    "GESTION_MATERIA",
    "MATERIA",
    "GESTION_CARRERA_CUPO",
    "CARRERA",
    "GESTION",
    "USUARIO_ROL",
    "ROL",
    "USUARIO",
    "PERSONA"
CASCADE;

-- ============================================================
-- 1. PERSONAS, USUARIOS Y ROLES
-- ============================================================

CREATE TABLE "PERSONA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ci VARCHAR(30) NOT NULL,
    nombres VARCHAR(120) NOT NULL,
    apellido_paterno VARCHAR(120) NOT NULL,
    apellido_materno VARCHAR(120) NOT NULL,
    fecha_nacimiento DATE,
    sexo CHAR(1) NOT NULL,
    direccion VARCHAR(250),
    telefono VARCHAR(40),
    correo VARCHAR(160) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_persona_ci UNIQUE (ci),
    CONSTRAINT uq_persona_correo UNIQUE (correo),
    CONSTRAINT chk_persona_sexo CHECK (sexo IN ('F', 'M')),
    CONSTRAINT chk_persona_estado CHECK (estado IN ('ACTIVO', 'INACTIVO')),
    CONSTRAINT chk_persona_correo CHECK (
        correo ~* '^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}$'
    )
);

CREATE TABLE "USUARIO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    persona_id BIGINT NOT NULL REFERENCES "PERSONA"(id),
    username VARCHAR(80) NOT NULL,
    password_hash TEXT NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    intentos_fallidos INTEGER NOT NULL DEFAULT 0,
    max_intentos INTEGER NOT NULL DEFAULT 3,
    bloqueado_en TIMESTAMPTZ,
    ultimo_acceso TIMESTAMPTZ,
    debe_cambiar_password BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_usuario_persona UNIQUE (persona_id),
    CONSTRAINT uq_usuario_username UNIQUE (username),
    CONSTRAINT chk_usuario_estado CHECK (estado IN ('ACTIVO', 'INACTIVO', 'BLOQUEADO')),
    CONSTRAINT chk_usuario_max_intentos CHECK (max_intentos = 3),
    CONSTRAINT chk_usuario_intentos CHECK (intentos_fallidos BETWEEN 0 AND max_intentos)
);

CREATE TABLE "ROL" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    descripcion TEXT,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_rol_nombre UNIQUE (nombre),
    CONSTRAINT chk_rol_nombre CHECK (
        nombre IN (
            'ADMINISTRADOR_ACADEMICO',
            'DOCENTE',
            'AUTORIDAD_ACADEMICA'
        )
    ),
    CONSTRAINT chk_rol_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "USUARIO_ROL" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    usuario_id BIGINT NOT NULL REFERENCES "USUARIO"(id) ON DELETE CASCADE,
    rol_id BIGINT NOT NULL REFERENCES "ROL"(id),
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_usuario_rol UNIQUE (usuario_id, rol_id),
    CONSTRAINT chk_usuario_rol_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

-- ============================================================
-- 2. CONFIGURACIÓN ACADÉMICA DEL CUP
-- ============================================================

CREATE TABLE "GESTION" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    capacidad_maxima_grupo INTEGER NOT NULL DEFAULT 70,
    nota_minima_aprobacion NUMERIC(5,2) NOT NULL DEFAULT 60,
    estado VARCHAR(30) NOT NULL DEFAULT 'PLANIFICADA',
    observacion TEXT,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_gestion_codigo UNIQUE (codigo),
    CONSTRAINT chk_gestion_fechas CHECK (fecha_fin >= fecha_inicio),
    CONSTRAINT chk_gestion_capacidad CHECK (capacidad_maxima_grupo BETWEEN 1 AND 70),
    CONSTRAINT chk_gestion_nota_minima CHECK (nota_minima_aprobacion BETWEEN 0 AND 100),
    CONSTRAINT chk_gestion_estado CHECK (
        estado IN (
            'PLANIFICADA',
            'ACTIVA',
            'EVALUACION',
            'ADMISION',
            'PUBLICADA',
            'CERRADA'
        )
    )
);

CREATE TABLE "CARRERA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL,
    nombre VARCHAR(160) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_carrera_codigo UNIQUE (codigo),
    CONSTRAINT uq_carrera_nombre UNIQUE (nombre),
    CONSTRAINT chk_carrera_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "GESTION_CARRERA_CUPO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id) ON DELETE CASCADE,
    carrera_id BIGINT NOT NULL REFERENCES "CARRERA"(id),
    cupo INTEGER NOT NULL DEFAULT 0,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_gestion_carrera_cupo UNIQUE (gestion_id, carrera_id),
    CONSTRAINT chk_gestion_carrera_cupo CHECK (cupo >= 0),
    CONSTRAINT chk_gestion_carrera_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "MATERIA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_materia_codigo UNIQUE (codigo),
    CONSTRAINT uq_materia_nombre UNIQUE (nombre),
    CONSTRAINT chk_materia_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "GESTION_MATERIA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id) ON DELETE CASCADE,
    materia_id BIGINT NOT NULL REFERENCES "MATERIA"(id),
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_gestion_materia UNIQUE (gestion_id, materia_id),
    CONSTRAINT chk_gestion_materia_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

-- ============================================================
-- 3. LOCALIDAD DEL POSTULANTE
-- ============================================================

CREATE TABLE "CLASIFICACION_LOCALIDAD" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',

    CONSTRAINT uq_clasificacion_localidad_nombre UNIQUE (nombre),
    CONSTRAINT chk_clasificacion_localidad_nombre CHECK (nombre IN ('CIUDAD', 'PROVINCIA')),
    CONSTRAINT chk_clasificacion_localidad_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "CIUDAD" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    clasificacion_localidad_id BIGINT NOT NULL REFERENCES "CLASIFICACION_LOCALIDAD"(id),
    nombre VARCHAR(120) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',

    CONSTRAINT uq_ciudad_nombre UNIQUE (nombre),
    CONSTRAINT chk_ciudad_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

-- ============================================================
-- 4. POSTULANTES, REQUISITOS Y PAGOS
-- ============================================================

CREATE TABLE "POSTULANTE" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id),
    persona_id BIGINT NOT NULL REFERENCES "PERSONA"(id),
    ciudad_id BIGINT NOT NULL REFERENCES "CIUDAD"(id),
    codigo_registro VARCHAR(40),
    colegio_procedencia VARCHAR(180) NOT NULL,
    carrera_primera_id BIGINT NOT NULL REFERENCES "CARRERA"(id),
    carrera_segunda_id BIGINT REFERENCES "CARRERA"(id),
    estado VARCHAR(30) NOT NULL DEFAULT 'PENDIENTE',
    observacion TEXT,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_postulante_persona_gestion UNIQUE (gestion_id, persona_id),
    CONSTRAINT chk_postulante_estado CHECK (
        estado IN ('PENDIENTE', 'OBSERVADO', 'RECHAZADO', 'HABILITADO')
    ),
    CONSTRAINT chk_postulante_carreras_diferentes CHECK (
        carrera_segunda_id IS NULL OR carrera_segunda_id <> carrera_primera_id
    )
);

CREATE UNIQUE INDEX uq_postulante_codigo_gestion
ON "POSTULANTE"(gestion_id, codigo_registro)
WHERE codigo_registro IS NOT NULL;

CREATE TABLE "REQUISITO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id) ON DELETE CASCADE,
    nombre VARCHAR(160) NOT NULL,
    descripcion TEXT,
    obligatorio BOOLEAN NOT NULL DEFAULT TRUE,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_requisito_gestion_nombre UNIQUE (gestion_id, nombre),
    CONSTRAINT chk_requisito_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "POSTULANTE_REQUISITO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    postulante_id BIGINT NOT NULL REFERENCES "POSTULANTE"(id) ON DELETE CASCADE,
    requisito_id BIGINT NOT NULL REFERENCES "REQUISITO"(id),
    estado VARCHAR(30) NOT NULL DEFAULT 'PENDIENTE',
    observacion TEXT,
    validado_por_usuario_id BIGINT REFERENCES "USUARIO"(id),
    fecha_validacion TIMESTAMPTZ,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_postulante_requisito UNIQUE (postulante_id, requisito_id),
    CONSTRAINT chk_postulante_requisito_estado CHECK (
        estado IN ('PENDIENTE', 'VALIDO', 'OBSERVADO', 'RECHAZADO')
    )
);

CREATE TABLE "PASARELA_PAGO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    proveedor VARCHAR(120) NOT NULL,
    ambiente VARCHAR(20) NOT NULL DEFAULT 'PRUEBA',
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_pasarela_nombre UNIQUE (nombre),
    CONSTRAINT chk_pasarela_ambiente CHECK (ambiente IN ('PRUEBA', 'PRODUCCION')),
    CONSTRAINT chk_pasarela_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "PAGO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    postulante_id BIGINT NOT NULL REFERENCES "POSTULANTE"(id) ON DELETE CASCADE,
    pasarela_pago_id BIGINT NOT NULL REFERENCES "PASARELA_PAGO"(id),
    monto NUMERIC(10,2) NOT NULL,
    moneda VARCHAR(10) NOT NULL DEFAULT 'BOB',
    codigo_transaccion VARCHAR(160),
    referencia_externa VARCHAR(200),
    url_comprobante TEXT,
    estado VARCHAR(30) NOT NULL DEFAULT 'PENDIENTE',
    fecha_solicitud TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    fecha_confirmacion TIMESTAMPTZ,
    respuesta_pasarela JSONB,
    confirmado_por_usuario_id BIGINT REFERENCES "USUARIO"(id),
    observacion TEXT,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT chk_pago_monto CHECK (monto >= 0),
    CONSTRAINT chk_pago_estado CHECK (
        estado IN ('PENDIENTE', 'CONFIRMADO', 'RECHAZADO', 'ANULADO')
    ),
    CONSTRAINT chk_pago_fecha_confirmacion CHECK (
        fecha_confirmacion IS NULL OR fecha_confirmacion >= fecha_solicitud
    )
);

-- ============================================================
-- 5. DOCENTES, AUTORIDADES, ESPECIALIDADES Y CARGOS
-- ============================================================

CREATE TABLE "DOCENTE" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    persona_id BIGINT NOT NULL REFERENCES "PERSONA"(id),
    codigo_docente VARCHAR(40),
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_docente_persona UNIQUE (persona_id),
    CONSTRAINT uq_docente_codigo UNIQUE (codigo_docente),
    CONSTRAINT chk_docente_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "AUTORIDAD_ACADEMICA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    persona_id BIGINT NOT NULL REFERENCES "PERSONA"(id),
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_autoridad_persona UNIQUE (persona_id),
    CONSTRAINT chk_autoridad_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "ESPECIALIDAD_CARGO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre VARCHAR(160) NOT NULL,
    tipo VARCHAR(30) NOT NULL,
    descripcion TEXT,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_especialidad_cargo_nombre_tipo UNIQUE (nombre, tipo),
    CONSTRAINT chk_especialidad_cargo_tipo CHECK (tipo IN ('ESPECIALIDAD', 'CARGO')),
    CONSTRAINT chk_especialidad_cargo_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "DOCENTE_ESPECIALIDAD" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    docente_id BIGINT NOT NULL REFERENCES "DOCENTE"(id) ON DELETE CASCADE,
    especialidad_cargo_id BIGINT NOT NULL REFERENCES "ESPECIALIDAD_CARGO"(id),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_docente_especialidad UNIQUE (docente_id, especialidad_cargo_id)
);

CREATE TABLE "AUTORIDAD_CARGO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    autoridad_academica_id BIGINT NOT NULL REFERENCES "AUTORIDAD_ACADEMICA"(id) ON DELETE CASCADE,
    especialidad_cargo_id BIGINT NOT NULL REFERENCES "ESPECIALIDAD_CARGO"(id),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_autoridad_cargo UNIQUE (autoridad_academica_id, especialidad_cargo_id)
);

CREATE TABLE "DOCENTE_GESTION" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    docente_id BIGINT NOT NULL REFERENCES "DOCENTE"(id),
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id) ON DELETE CASCADE,
    estado_contratacion VARCHAR(30) NOT NULL DEFAULT 'PENDIENTE',
    max_grupos_asignables INTEGER NOT NULL DEFAULT 4,
    fecha_contratacion DATE,
    observacion TEXT,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_docente_gestion UNIQUE (docente_id, gestion_id),
    CONSTRAINT chk_docente_gestion_estado CHECK (
        estado_contratacion IN ('PENDIENTE', 'CONTRATADO', 'RECHAZADO', 'INACTIVO')
    ),
    CONSTRAINT chk_docente_gestion_max_grupos CHECK (max_grupos_asignables BETWEEN 1 AND 4)
);

CREATE TABLE "DOCENTE_MATERIA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    docente_id BIGINT NOT NULL REFERENCES "DOCENTE"(id) ON DELETE CASCADE,
    materia_id BIGINT NOT NULL REFERENCES "MATERIA"(id),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_docente_materia UNIQUE (docente_id, materia_id)
);

-- ============================================================
-- 6. AULAS, TURNOS Y BLOQUES HORARIOS
-- ============================================================

CREATE TABLE "AULA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    codigo VARCHAR(40) NOT NULL,
    capacidad INTEGER NOT NULL,
    piso VARCHAR(50) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_aula_codigo UNIQUE (codigo),
    CONSTRAINT chk_aula_capacidad CHECK (capacidad > 0),
    CONSTRAINT chk_aula_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "TURNO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',

    CONSTRAINT uq_turno_nombre UNIQUE (nombre),
    CONSTRAINT chk_turno_nombre CHECK (nombre IN ('MANANA', 'TARDE', 'NOCHE')),
    CONSTRAINT chk_turno_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "BLOQUE_HORARIO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    turno_id BIGINT NOT NULL REFERENCES "TURNO"(id),
    nombre VARCHAR(80) NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',

    CONSTRAINT uq_bloque_turno_nombre UNIQUE (turno_id, nombre),
    CONSTRAINT chk_bloque_horas CHECK (hora_fin > hora_inicio),
    CONSTRAINT chk_bloque_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

-- ============================================================
-- 7. GRUPOS Y PLANIFICACIÓN ACADÉMICA
-- ============================================================

CREATE TABLE "GRUPO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id) ON DELETE CASCADE,
    codigo VARCHAR(40) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    capacidad_maxima INTEGER NOT NULL DEFAULT 70,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_grupo_gestion_codigo UNIQUE (gestion_id, codigo),
    CONSTRAINT chk_grupo_capacidad CHECK (capacidad_maxima BETWEEN 1 AND 70),
    CONSTRAINT chk_grupo_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "GRUPO_MATERIA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    grupo_id BIGINT NOT NULL REFERENCES "GRUPO"(id) ON DELETE CASCADE,
    gestion_materia_id BIGINT NOT NULL REFERENCES "GESTION_MATERIA"(id),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_grupo_materia UNIQUE (grupo_id, gestion_materia_id)
);

CREATE TABLE "GRUPO_POSTULANTE" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    grupo_id BIGINT NOT NULL REFERENCES "GRUPO"(id) ON DELETE CASCADE,
    postulante_id BIGINT NOT NULL REFERENCES "POSTULANTE"(id),
    fecha_asignacion TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_grupo_postulante UNIQUE (grupo_id, postulante_id),
    CONSTRAINT uq_postulante_un_grupo UNIQUE (postulante_id)
);

CREATE TABLE "ASIGNACION_ACADEMICA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id),
    grupo_materia_id BIGINT NOT NULL REFERENCES "GRUPO_MATERIA"(id) ON DELETE CASCADE,
    docente_gestion_id BIGINT NOT NULL REFERENCES "DOCENTE_GESTION"(id),
    aula_id BIGINT NOT NULL REFERENCES "AULA"(id),
    bloque_horario_id BIGINT NOT NULL REFERENCES "BLOQUE_HORARIO"(id),
    dia_semana INTEGER NOT NULL,
    fecha_inicio DATE,
    fecha_fin DATE,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT chk_asignacion_dia CHECK (dia_semana BETWEEN 1 AND 7),
    CONSTRAINT chk_asignacion_fechas CHECK (
        fecha_inicio IS NULL OR fecha_fin IS NULL OR fecha_fin >= fecha_inicio
    ),
    CONSTRAINT chk_asignacion_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

-- ============================================================
-- 8. EVALUACIONES, CALIFICACIONES Y RESULTADOS ACADÉMICOS
-- ============================================================

CREATE TABLE "EVALUACION_CONFIG" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id),
    gestion_materia_id BIGINT NOT NULL REFERENCES "GESTION_MATERIA"(id) ON DELETE CASCADE,
    numero_evaluacion INTEGER NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    ponderacion NUMERIC(5,2) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_evaluacion_config UNIQUE (gestion_materia_id, numero_evaluacion),
    CONSTRAINT chk_evaluacion_numero CHECK (numero_evaluacion BETWEEN 1 AND 3),
    CONSTRAINT chk_evaluacion_ponderacion CHECK (ponderacion > 0 AND ponderacion <= 100),
    CONSTRAINT chk_evaluacion_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))
);

CREATE TABLE "CALIFICACION" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id),
    evaluacion_config_id BIGINT NOT NULL REFERENCES "EVALUACION_CONFIG"(id) ON DELETE CASCADE,
    postulante_id BIGINT NOT NULL REFERENCES "POSTULANTE"(id),
    nota NUMERIC(5,2) NOT NULL,
    registrado_por_usuario_id BIGINT REFERENCES "USUARIO"(id),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_calificacion_evaluacion_postulante UNIQUE (evaluacion_config_id, postulante_id),
    CONSTRAINT chk_calificacion_nota CHECK (nota BETWEEN 0 AND 100)
);

CREATE TABLE "RESULTADO_MATERIA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id),
    postulante_id BIGINT NOT NULL REFERENCES "POSTULANTE"(id) ON DELETE CASCADE,
    gestion_materia_id BIGINT NOT NULL REFERENCES "GESTION_MATERIA"(id),
    promedio_materia NUMERIC(5,2) NOT NULL DEFAULT 0,
    estado VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    calculado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_resultado_materia UNIQUE (postulante_id, gestion_materia_id),
    CONSTRAINT chk_resultado_materia_promedio CHECK (promedio_materia BETWEEN 0 AND 100),
    CONSTRAINT chk_resultado_materia_estado CHECK (
        estado IN ('PENDIENTE', 'APROBADO', 'REPROBADO')
    )
);

CREATE TABLE "RESULTADO_ACADEMICO" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id),
    postulante_id BIGINT NOT NULL REFERENCES "POSTULANTE"(id) ON DELETE CASCADE,
    promedio_general NUMERIC(5,2) NOT NULL DEFAULT 0,
    estado VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    calculado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_resultado_academico_postulante UNIQUE (postulante_id),
    CONSTRAINT chk_resultado_academico_promedio CHECK (promedio_general BETWEEN 0 AND 100),
    CONSTRAINT chk_resultado_academico_estado CHECK (
        estado IN ('PENDIENTE', 'APROBADO', 'REPROBADO')
    )
);

-- ============================================================
-- 9. ADMISIÓN Y RESULTADOS FINALES
-- ============================================================

CREATE TABLE "RESULTADO_ADMISION" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    gestion_id BIGINT NOT NULL REFERENCES "GESTION"(id),
    postulante_id BIGINT NOT NULL REFERENCES "POSTULANTE"(id) ON DELETE CASCADE,
    estado VARCHAR(40) NOT NULL DEFAULT 'PENDIENTE',
    carrera_admitida_id BIGINT REFERENCES "CARRERA"(id),
    opcion_admision VARCHAR(20) NOT NULL DEFAULT 'NINGUNA',
    puntaje_admision NUMERIC(5,2),
    orden_merito INTEGER,
    publicado BOOLEAN NOT NULL DEFAULT FALSE,
    publicado_en TIMESTAMPTZ,
    observacion TEXT,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT uq_resultado_admision_postulante UNIQUE (postulante_id),
    CONSTRAINT chk_resultado_admision_estado CHECK (
        estado IN (
            'PENDIENTE',
            'ADMITIDO_PRIMERA_OPCION',
            'ADMITIDO_SEGUNDA_OPCION',
            'APROBADO_SIN_CUPO',
            'NO_ADMITIDO_REPROBACION',
            'NO_HABILITADO'
        )
    ),
    CONSTRAINT chk_resultado_admision_opcion CHECK (
        opcion_admision IN ('PRIMERA', 'SEGUNDA', 'NINGUNA')
    ),
    CONSTRAINT chk_resultado_admision_puntaje CHECK (
        puntaje_admision IS NULL OR puntaje_admision BETWEEN 0 AND 100
    ),
    CONSTRAINT chk_resultado_admision_carrera CHECK (
        (
            estado IN ('ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION')
            AND carrera_admitida_id IS NOT NULL
            AND opcion_admision IN ('PRIMERA', 'SEGUNDA')
        )
        OR
        (
            estado NOT IN ('ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION')
            AND opcion_admision = 'NINGUNA'
        )
    )
);

-- ============================================================
-- 10. CONSULTA POR VOZ Y BITÁCORA
-- ============================================================

CREATE TABLE "CONSULTA_VOZ" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    usuario_id BIGINT NOT NULL REFERENCES "USUARIO"(id),
    texto_reconocido TEXT NOT NULL,
    intencion VARCHAR(120),
    filtros JSONB,
    resultado_resumen TEXT,
    exitoso BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE "BITACORA" (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    usuario_id BIGINT REFERENCES "USUARIO"(id),
    accion VARCHAR(40) NOT NULL,
    tabla_afectada VARCHAR(120),
    registro_id BIGINT,
    modulo VARCHAR(120),
    descripcion TEXT,
    datos_antes JSONB,
    datos_despues JSONB,
    ip_origen VARCHAR(80),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CONSTRAINT chk_bitacora_accion CHECK (
        accion IN (
            'CREAR',
            'ACTUALIZAR',
            'ELIMINAR',
            'LOGIN',
            'LOGOUT',
            'BLOQUEAR_USUARIO',
            'VALIDAR_REQUISITO',
            'CONFIRMAR_PAGO',
            'CALCULAR',
            'PUBLICAR',
            'CONSULTAR'
        )
    )
);

-- ============================================================
-- 11. ÍNDICES
-- ============================================================

-- Personas, usuarios y roles
CREATE INDEX idx_persona_ci ON "PERSONA"(ci);
CREATE INDEX idx_persona_correo ON "PERSONA"(correo);
CREATE INDEX idx_usuario_persona ON "USUARIO"(persona_id);
CREATE INDEX idx_usuario_estado ON "USUARIO"(estado);
CREATE INDEX idx_usuario_rol_usuario ON "USUARIO_ROL"(usuario_id);
CREATE INDEX idx_usuario_rol_rol ON "USUARIO_ROL"(rol_id);

-- Configuración académica
CREATE INDEX idx_gestion_estado ON "GESTION"(estado);
CREATE INDEX idx_gestion_carrera_gestion ON "GESTION_CARRERA_CUPO"(gestion_id);
CREATE INDEX idx_gestion_carrera_carrera ON "GESTION_CARRERA_CUPO"(carrera_id);
CREATE INDEX idx_gestion_materia_gestion ON "GESTION_MATERIA"(gestion_id);
CREATE INDEX idx_gestion_materia_materia ON "GESTION_MATERIA"(materia_id);

-- Localidad
CREATE INDEX idx_ciudad_clasificacion ON "CIUDAD"(clasificacion_localidad_id);

-- Postulantes, requisitos y pagos
CREATE INDEX idx_postulante_gestion ON "POSTULANTE"(gestion_id);
CREATE INDEX idx_postulante_persona ON "POSTULANTE"(persona_id);
CREATE INDEX idx_postulante_ciudad ON "POSTULANTE"(ciudad_id);
CREATE INDEX idx_postulante_estado ON "POSTULANTE"(estado);
CREATE INDEX idx_postulante_carrera_primera ON "POSTULANTE"(carrera_primera_id);
CREATE INDEX idx_postulante_carrera_segunda ON "POSTULANTE"(carrera_segunda_id);

CREATE INDEX idx_requisito_gestion ON "REQUISITO"(gestion_id);
CREATE INDEX idx_postulante_requisito_postulante ON "POSTULANTE_REQUISITO"(postulante_id);
CREATE INDEX idx_postulante_requisito_requisito ON "POSTULANTE_REQUISITO"(requisito_id);
CREATE INDEX idx_postulante_requisito_estado ON "POSTULANTE_REQUISITO"(estado);

CREATE INDEX idx_pago_postulante ON "PAGO"(postulante_id);
CREATE INDEX idx_pago_estado ON "PAGO"(estado);
CREATE INDEX idx_pago_pasarela ON "PAGO"(pasarela_pago_id);

CREATE UNIQUE INDEX uq_pago_transaccion
ON "PAGO"(codigo_transaccion)
WHERE codigo_transaccion IS NOT NULL;

CREATE UNIQUE INDEX uq_pago_confirmado_postulante
ON "PAGO"(postulante_id)
WHERE estado = 'CONFIRMADO';

-- Docentes, autoridades, cargos y especialidades
CREATE INDEX idx_docente_persona ON "DOCENTE"(persona_id);
CREATE INDEX idx_docente_estado ON "DOCENTE"(estado);
CREATE INDEX idx_autoridad_persona ON "AUTORIDAD_ACADEMICA"(persona_id);
CREATE INDEX idx_especialidad_cargo_tipo ON "ESPECIALIDAD_CARGO"(tipo);
CREATE INDEX idx_docente_especialidad_docente ON "DOCENTE_ESPECIALIDAD"(docente_id);
CREATE INDEX idx_docente_especialidad_cargo ON "DOCENTE_ESPECIALIDAD"(especialidad_cargo_id);
CREATE INDEX idx_autoridad_cargo_autoridad ON "AUTORIDAD_CARGO"(autoridad_academica_id);
CREATE INDEX idx_autoridad_cargo_cargo ON "AUTORIDAD_CARGO"(especialidad_cargo_id);

CREATE INDEX idx_docente_gestion_docente ON "DOCENTE_GESTION"(docente_id);
CREATE INDEX idx_docente_gestion_gestion ON "DOCENTE_GESTION"(gestion_id);
CREATE INDEX idx_docente_gestion_estado ON "DOCENTE_GESTION"(estado_contratacion);

CREATE INDEX idx_docente_materia_docente ON "DOCENTE_MATERIA"(docente_id);
CREATE INDEX idx_docente_materia_materia ON "DOCENTE_MATERIA"(materia_id);

-- Aulas y horarios
CREATE INDEX idx_aula_estado ON "AULA"(estado);
CREATE INDEX idx_aula_piso ON "AULA"(piso);
CREATE INDEX idx_bloque_turno ON "BLOQUE_HORARIO"(turno_id);

-- Grupos y asignaciones
CREATE INDEX idx_grupo_gestion ON "GRUPO"(gestion_id);
CREATE INDEX idx_grupo_estado ON "GRUPO"(estado);
CREATE INDEX idx_grupo_materia_grupo ON "GRUPO_MATERIA"(grupo_id);
CREATE INDEX idx_grupo_materia_gestion_materia ON "GRUPO_MATERIA"(gestion_materia_id);
CREATE INDEX idx_grupo_postulante_grupo ON "GRUPO_POSTULANTE"(grupo_id);
CREATE INDEX idx_grupo_postulante_postulante ON "GRUPO_POSTULANTE"(postulante_id);

CREATE INDEX idx_asignacion_gestion ON "ASIGNACION_ACADEMICA"(gestion_id);
CREATE INDEX idx_asignacion_grupo_materia ON "ASIGNACION_ACADEMICA"(grupo_materia_id);
CREATE INDEX idx_asignacion_docente ON "ASIGNACION_ACADEMICA"(docente_gestion_id);
CREATE INDEX idx_asignacion_aula ON "ASIGNACION_ACADEMICA"(aula_id);
CREATE INDEX idx_asignacion_bloque ON "ASIGNACION_ACADEMICA"(bloque_horario_id);

CREATE UNIQUE INDEX uq_asignacion_aula_horario_activa
ON "ASIGNACION_ACADEMICA"(gestion_id, aula_id, dia_semana, bloque_horario_id)
WHERE estado = 'ACTIVO';

CREATE UNIQUE INDEX uq_asignacion_docente_horario_activa
ON "ASIGNACION_ACADEMICA"(gestion_id, docente_gestion_id, dia_semana, bloque_horario_id)
WHERE estado = 'ACTIVO';

CREATE UNIQUE INDEX uq_asignacion_grupo_materia_horario_activa
ON "ASIGNACION_ACADEMICA"(gestion_id, grupo_materia_id, dia_semana, bloque_horario_id)
WHERE estado = 'ACTIVO';

-- Evaluaciones y resultados
CREATE INDEX idx_evaluacion_config_gestion ON "EVALUACION_CONFIG"(gestion_id);
CREATE INDEX idx_evaluacion_config_gestion_materia ON "EVALUACION_CONFIG"(gestion_materia_id);

CREATE INDEX idx_calificacion_gestion ON "CALIFICACION"(gestion_id);
CREATE INDEX idx_calificacion_evaluacion ON "CALIFICACION"(evaluacion_config_id);
CREATE INDEX idx_calificacion_postulante ON "CALIFICACION"(postulante_id);

CREATE INDEX idx_resultado_materia_gestion ON "RESULTADO_MATERIA"(gestion_id);
CREATE INDEX idx_resultado_materia_postulante ON "RESULTADO_MATERIA"(postulante_id);
CREATE INDEX idx_resultado_materia_gestion_materia ON "RESULTADO_MATERIA"(gestion_materia_id);
CREATE INDEX idx_resultado_materia_estado ON "RESULTADO_MATERIA"(estado);

CREATE INDEX idx_resultado_academico_gestion ON "RESULTADO_ACADEMICO"(gestion_id);
CREATE INDEX idx_resultado_academico_postulante ON "RESULTADO_ACADEMICO"(postulante_id);
CREATE INDEX idx_resultado_academico_estado ON "RESULTADO_ACADEMICO"(estado);

CREATE INDEX idx_resultado_admision_gestion ON "RESULTADO_ADMISION"(gestion_id);
CREATE INDEX idx_resultado_admision_postulante ON "RESULTADO_ADMISION"(postulante_id);
CREATE INDEX idx_resultado_admision_estado ON "RESULTADO_ADMISION"(estado);
CREATE INDEX idx_resultado_admision_carrera ON "RESULTADO_ADMISION"(carrera_admitida_id);
CREATE INDEX idx_resultado_admision_publicado ON "RESULTADO_ADMISION"(publicado);

-- Voz y bitácora
CREATE INDEX idx_consulta_voz_usuario ON "CONSULTA_VOZ"(usuario_id);
CREATE INDEX idx_consulta_voz_fecha ON "CONSULTA_VOZ"(creado_en);

CREATE INDEX idx_bitacora_usuario ON "BITACORA"(usuario_id);
CREATE INDEX idx_bitacora_accion ON "BITACORA"(accion);
CREATE INDEX idx_bitacora_fecha ON "BITACORA"(creado_en);
CREATE INDEX idx_bitacora_tabla_registro ON "BITACORA"(tabla_afectada, registro_id);