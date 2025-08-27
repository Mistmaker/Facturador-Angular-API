-- DROP DATABASE IF EXISTS db_erp;
-- CREATE DATABASE db_erp;

CREATE SCHEMA IF NOT EXISTS admin AUTHORIZATION postgres;
CREATE SCHEMA IF NOT EXISTS inventarios AUTHORIZATION postgres;
CREATE SCHEMA IF NOT EXISTS ventas AUTHORIZATION postgres;

-- Tabla: conf_impuesto_iva
DROP TABLE IF EXISTS admin.conf_impuesto_iva CASCADE;
CREATE TABLE admin.conf_impuesto_iva (
   impuesto_id SERIAL NOT NULL PRIMARY KEY,
   impuesto_descripcion TEXT NOT NULL,
   impuesto_codigosri TEXT NOT NULL,
   impuesto_tarifa DECIMAL(13,6) NOT NULL,
   impuesto_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO'::text
);

DROP TABLE IF EXISTS admin.tb_perfiles CASCADE;
CREATE TABLE IF NOT EXISTS admin.tb_perfiles (
    perfil_id SERIAL NOT NULL PRIMARY KEY,
    perfil_nombre text COLLATE pg_catalog."default" NOT NULL,
    perfil_descripcion text COLLATE pg_catalog."default",
    perfil_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO' :: text
) WITH (OIDS = FALSE) TABLESPACE pg_default;

DROP TABLE IF EXISTS admin.tb_usuarios CASCADE;
CREATE TABLE IF NOT EXISTS admin.tb_usuarios (
    usuario_id SERIAL NOT NULL PRIMARY KEY,
    fk_persona_id integer NOT NULL,
    fk_perfil_id integer NOT NULL REFERENCES admin.tb_perfiles(perfil_id),
    usuario_login text COLLATE pg_catalog."default" NOT NULL,
    usuario_pass text COLLATE pg_catalog."default" NOT NULL,
    usuario_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO' :: text,
    usuario_acceso_correcto boolean DEFAULT false,
    usuario_acceso_fallido boolean DEFAULT false,
    fk_usuario_id integer,
    usuario_cambiar_pass boolean DEFAULT true,
    usuario_webmail_user text COLLATE pg_catalog."default",
    usuario_webmail_pass text COLLATE pg_catalog."default",
    usuario_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
    usuario_fingreso timestamp without time zone DEFAULT CURRENT_TIMESTAMP(0)
) WITH (OIDS = FALSE) TABLESPACE pg_default;

-- Tabla: inv_bodegas
DROP TABLE IF EXISTS inventarios.inv_bodegas CASCADE;
CREATE TABLE inventarios.inv_bodegas (
   bodega_id SERIAL NOT NULL PRIMARY KEY,
   bodega_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
   bodega_nombre TEXT NOT NULL,
   bodega_observacion TEXT,
   bodega_direccion TEXT,
   bodega_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO'::text
);

-- Tabla: inventarios.inv_categorias
DROP TABLE IF EXISTS inventarios.inv_categorias CASCADE;
CREATE TABLE inventarios.inv_categorias (
   categoria_id SERIAL NOT NULL PRIMARY KEY,
   categoria_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
   categoria_nombre TEXT NOT NULL,
   categoria_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO'::text
);

-- Tabla: inventarios.inv_marcas
DROP TABLE IF EXISTS inventarios.inv_marcas CASCADE;
CREATE TABLE inventarios.inv_marcas (
   marca_id SERIAL NOT NULL PRIMARY KEY,
   marca_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
   marca_nombre TEXT NOT NULL,
   marca_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO'::text
);

-- Tabla: inventarios.inv_productos
DROP TABLE IF EXISTS inventarios.inv_productos CASCADE;
CREATE TABLE inventarios.inv_productos (
   producto_id SERIAL NOT NULL PRIMARY KEY,
   producto_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
   fk_usuario_id INT NOT NULL REFERENCES admin.tb_usuarios(usuario_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_marca_id INT NOT NULL REFERENCES inventarios.inv_marcas(marca_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_impuesto_id INT NOT NULL REFERENCES admin.conf_impuesto_iva(impuesto_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_categoria_id INT NOT NULL REFERENCES inventarios.inv_categorias(categoria_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   producto_codigo TEXT NOT NULL,
   producto_nombre TEXT NOT NULL,
   producto_modelo TEXT NOT NULL,
   producto_descripcion TEXT,
   producto_ultimocosto DECIMAL(13,6) NOT NULL,
   producto_costopromedio DECIMAL(13,6) DEFAULT 0,
   producto_precioventa DECIMAL(13,6) NOT NULL,
   producto_fechacreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
   producto_observacion CHAR(250),
   producto_imagen TEXT,
   producto_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO'::text
);

-- Tabla: inventarios.inv_egreso
DROP TABLE IF EXISTS inventarios.inv_egreso CASCADE;
CREATE TABLE inventarios.inv_egreso (
   egreso_id SERIAL NOT NULL PRIMARY KEY,
   egreso_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
   fk_usuario_id INT NOT NULL REFERENCES admin.tb_usuarios(usuario_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_bodega_id INT NOT NULL REFERENCES inventarios.inv_bodegas(bodega_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   egreso_fecha DATE NOT NULL,
   egreso_numero INT NOT NULL,
   egreso_total DECIMAL(13,6) NOT NULL,
   egreso_observacion TEXT,
   egreso_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO'::text
);

-- Tabla: inventarios.inv_egreso_detalle
DROP TABLE IF EXISTS inventarios.inv_egreso_detalle CASCADE;
CREATE TABLE inventarios.inv_egreso_detalle (
   detalle_id SERIAL NOT NULL PRIMARY KEY,
   fk_egreso_id INT NOT NULL REFERENCES inventarios.inv_egreso(egreso_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_producto_id INT NOT NULL REFERENCES inventarios.inv_productos(producto_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   detalle_cantidad DECIMAL(13,6) NOT NULL,
   detalle_costounitario DECIMAL(13,6) NOT NULL
);

-- Tabla: inventarios.inv_ingreso
DROP TABLE IF EXISTS inventarios.inv_ingreso CASCADE;
CREATE TABLE inventarios.inv_ingreso (
   ingreso_id SERIAL NOT NULL PRIMARY KEY,
   ingreso_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
   fk_usuario_id INT NOT NULL REFERENCES admin.tb_usuarios(usuario_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_bodega_id INT NOT NULL REFERENCES inventarios.inv_bodegas(bodega_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   ingreso_fecha DATE NOT NULL,
   ingreso_numero INT NOT NULL,
   ingreso_total DECIMAL(13,6) NOT NULL,
   ingreso_observacion TEXT,
   ingreso_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO'::text
);

-- Tabla: inventarios.inv_ingreso_detalle
DROP TABLE IF EXISTS inventarios.inv_ingreso_detalle CASCADE;
CREATE TABLE inventarios.inv_ingreso_detalle (
   detalle_id SERIAL NOT NULL PRIMARY KEY,
   fk_ingreso_id INT NOT NULL REFERENCES inventarios.inv_ingreso(ingreso_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_producto_id INT NOT NULL REFERENCES inventarios.inv_productos(producto_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   detalle_cantidad DECIMAL(13,6) NOT NULL,
   detalle_costounitario DECIMAL(13,6) NOT NULL
);

-- Tabla: inventarios.inv_stock
DROP TABLE IF EXISTS inventarios.inv_stock CASCADE;
CREATE TABLE inventarios.inv_stock (
   stock_id SERIAL NOT NULL PRIMARY KEY,
   fk_bodega_id INT NOT NULL REFERENCES inventarios.inv_bodegas(bodega_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_producto_id INT NOT NULL REFERENCES inventarios.inv_productos(producto_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   stock_cantidad DECIMAL(13,6) NOT NULL DEFAULT 0
);

-- Tabla: ven_cliente
DROP TABLE IF EXISTS ventas.ven_cliente CASCADE;
CREATE TABLE ventas.ven_cliente (
   cliente_id SERIAL NOT NULL PRIMARY KEY,
   cliente_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
   cliente_tipo_identificacion TEXT NOT NULL,
   cliente_identificacion TEXT NOT NULL,
   cliente_apellidos TEXT NOT NULL,
   cliente_nombres TEXT NOT NULL,
   cliente_nombrecomercial TEXT,
   cliente_direccion TEXT,
   cliente_telefonofijo TEXT,
   cliente_telefonocelular TEXT,
   cliente_correo TEXT,
   cliente_estado text COLLATE pg_catalog."default" DEFAULT 'ACTIVO'::text
);

-- Tabla: ven_orden_entrega
DROP TABLE IF EXISTS ventas.ven_orden_entrega CASCADE;
CREATE TABLE ventas.ven_orden_entrega (
   orden_id SERIAL NOT NULL PRIMARY KEY,
   orden_registro timestamp without time zone DEFAULT ('now' :: text) :: timestamp(0) with time zone,
   fk_usuario_id INT NOT NULL REFERENCES admin.tb_usuarios(usuario_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_cliente_id INT NOT NULL REFERENCES ventas.ven_cliente(cliente_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_bodega_id INT NOT NULL REFERENCES inventarios.inv_bodegas(bodega_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   orden_fecha DATE NOT NULL,
   orden_subtotal DECIMAL(13,6) NOT NULL,
   orden_valordescuento DECIMAL(13,6) NOT NULL,
   orden_iva DECIMAL(13,6) NOT NULL,
   orden_total DECIMAL(13,6) NOT NULL,
   orden_observacion TEXT,
   orden_estado text COLLATE pg_catalog."default" DEFAULT 'EMITIDA'::text
);

-- Tabla: ventas.ven_orden_entrega_detalle
DROP TABLE IF EXISTS ventas.ven_orden_entrega_detalle CASCADE;
CREATE TABLE ventas.ven_orden_entrega_detalle (
   detalle_id SERIAL NOT NULL PRIMARY KEY,
   fk_bodega_id INT NOT NULL REFERENCES inventarios.inv_bodegas(bodega_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   fk_producto_id INT NOT NULL REFERENCES inventarios.inv_productos(producto_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   detalle_cantidad DECIMAL(13,6) NOT NULL,
   detalle_preciounitario DECIMAL(13,6) NOT NULL,
   detalle_descuento DECIMAL(13,6) NOT NULL,
   detalle_valoriva DECIMAL(13,6) NOT NULL,
   detalle_valorice DECIMAL(13,6) DEFAULT 0
);


-- REGISTROS INICIALES
INSERT INTO admin.tb_perfiles (perfil_nombre,perfil_descripcion) VALUES ('administrador','administrador');
INSERT INTO admin.tb_usuarios (fk_persona_id,fk_perfil_id,usuario_login,usuario_pass) VALUES (1,1,'admin','abc12345');
INSERT INTO admin.conf_impuesto_iva (impuesto_descripcion,impuesto_codigosri,impuesto_tarifa) VALUES ('IVA 15%','10',0.15);
INSERT INTO admin.conf_impuesto_iva (impuesto_descripcion,impuesto_codigosri,impuesto_tarifa) VALUES ('IVA 0%','0',0);
INSERT INTO inventarios.inv_categorias (categoria_nombre) VALUES ('SIN CATEGORIA');
INSERT INTO inventarios.inv_marcas (marca_nombre) VALUES ('SIN MARCA');