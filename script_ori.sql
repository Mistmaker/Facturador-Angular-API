DROP DATABASE IF EXISTS db_erp;

CREATE DATABASE db_erp;
USE db_erp;

CREATE SCHEMA IF NOT EXISTS admin AUTHORIZATION postgres;
CREATE SCHEMA IF NOT EXISTS inventarios AUTHORIZATION postgres;
CREATE SCHEMA IF NOT EXISTS ventas AUTHORIZATION postgres;

-- Tabla: conf_impuesto_iva
CREATE TABLE admin.conf_impuesto_iva (
   impuesto_id SERIAL PRIMARY KEY,
   impuesto_descripcion TEXT NOT NULL,
   impuesto_codigosri TEXT NOT NULL,
   impuesto_tarifa DECIMAL(13,6) NOT NULL,
   impuesto_activo BOOLEAN NOT NULL DEFAULT TRUE
);

-- Tabla: inv_bodegas
CREATE TABLE inventarios.inv_bodegas (
   bodega_id SERIAL PRIMARY KEY,
   bodega_nombre TEXT NOT NULL,
   bodega_observacion TEXT,
   bodega_direccion TEXT,
   bodega_activo BOOLEAN NOT NULL DEFAULT TRUE
);

-- Tabla: inventarios.inv_categorias
CREATE TABLE inventarios.inv_categorias (
   categoria_id SERIAL PRIMARY KEY,
   categoria_nombre TEXT NOT NULL,
   categoria_activo BOOLEAN
);

-- Tabla: inventarios.inv_egreso
CREATE TABLE inventarios.inv_egreso (
   egreso_id SERIAL PRIMARY KEY,
   egreso_fecha DATE NOT NULL,
   egreso_numero INT NOT NULL,
   egreso_total DECIMAL(13,6) NOT NULL,
   egreso_observacion DECIMAL(13,6),
   egreso_activo BOOLEAN DEFAULT TRUE
);

-- Tabla: inventarios.inv_egreso_detalle
CREATE TABLE inventarios.inv_egreso_detalle (
   detalle_id SERIAL PRIMARY KEY,
   egreso_id INT NOT NULL REFERENCES inventarios.inv_egreso(egreso_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
   producto_id INT NOT NULL,
   detalle_cantidad DECIMAL(13,6) NOT NULL,
   detalle_costounitario DECIMAL(13,6) NOT NULL
);

-- Tabla: inventarios.inv_ingreso
CREATE TABLE inventarios.inv_ingreso (
   ingreso_id SERIAL PRIMARY KEY,
   ingreso_fecha DATE NOT NULL,
   ingreso_numero INT NOT NULL,
   ingreso_total DECIMAL(13,6) NOT NULL,
   ingreso_observacion TEXT,
   ingreso_activo BOOLEAN DEFAULT TRUE
);

-- Tabla: inventarios.inv_ingreso_detalle
CREATE TABLE inventarios.inv_ingreso_detalle (
   detalle_id SERIAL PRIMARY KEY,
   ingreso_id INT NOT NULL,
   producto_id INT NOT NULL,
   detalle_cantidad DECIMAL(13,6) NOT NULL,
   detalle_costounitario DECIMAL(13,6) NOT NULL
);

-- Tabla: inventarios.inv_marcas
CREATE TABLE inventarios.inv_marcas (
   marca_id SERIAL PRIMARY KEY,
   marca_nombre TEXT NOT NULL,
   marca_activo BOOLEAN DEFAULT TRUE
);

-- Tabla: inventarios.inv_productos
CREATE TABLE inventarios.inv_productos (
   producto_id SERIAL PRIMARY KEY,
   marca_id INT NOT NULL,
   impuesto_id INT NOT NULL,
   categoria_id INT,
   producto_nombre TEXT NOT NULL,
   producto_modelo TEXT NOT NULL,
   producto_descripcion TEXT,
   producto_ultimocosto DECIMAL(13,6) NOT NULL,
   producto_costopromedio DECIMAL(13,6) DEFAULT 0,
   producto_precioventa DECIMAL(13,6) NOT NULL,
   producto_fechacreacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
   producto_observacion CHAR(250),
   producto_imagen TEXT,
   producto_activo BOOLEAN DEFAULT TRUE
);

-- Tabla: inventarios.inv_stock
CREATE TABLE inventarios.inv_stock (
   stock_id SERIAL PRIMARY KEY,
   bodega_id INT NOT NULL,
   producto_id INT NOT NULL,
   stock_cantidad DECIMAL(13,6) NOT NULL DEFAULT 0
);

-- Tabla: ven_cliente
CREATE TABLE ven_cliente (
   cliente_id SERIAL PRIMARY KEY,
   cliente_identificacion TEXT NOT NULL,
   cliente_apellidos TEXT NOT NULL,
   cliente_nombres TEXT NOT NULL,
   cliente_nombrecomercial TEXT,
   cliente_direccion TEXT,
   cliente_telefonofijo TEXT,
   cliente_telefonocelular TEXT,
   cliente_correo TEXT,
   cliente_activo BOOLEAN DEFAULT TRUE
);

-- Tabla: ven_orden_entrega
CREATE TABLE ventas.ven_orden_entrega (
   orden_id SERIAL PRIMARY KEY,
   cliente_id INT NOT NULL,
   orden_fecha DATE NOT NULL,
   bodega_id INT NOT NULL,
   orden_subtotal DECIMAL(13,6) NOT NULL,
   orden_valordescuento DECIMAL(13,6) NOT NULL,
   orden_iva DECIMAL(13,6) NOT NULL,
   orden_total DECIMAL(13,6) NOT NULL,
   orden_observacion TEXT,
   orden_estado TEXT NOT NULL DEFAULT 'EMITIDA',
   orden_activo BOOLEAN DEFAULT TRUE
);

-- Tabla: ventas.ven_orden_entrega_detalle
CREATE TABLE ventas.ven_orden_entrega_detalle (
   detalle_id SERIAL PRIMARY KEY,
   orden_id INT NOT NULL,
   producto_id INT NOT NULL,
   detalle_cantidad DECIMAL(13,6) NOT NULL,
   detalle_preciounitario DECIMAL(13,6) NOT NULL,
   detalle_descuento DECIMAL(13,6) NOT NULL,
   detalle_valoriva DECIMAL(13,6) NOT NULL,
   detalle_valorice DECIMAL(13,6) DEFAULT 0
);

-- Claves foráneas
ALTER TABLE inventarios.inv_egreso_detalle ADD CONSTRAINT fk_egreso_producto FOREIGN KEY (producto_id) REFERENCES inventarios.inv_productos(producto_id) ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE inventarios.inv_ingreso_detalle ADD CONSTRAINT fk_ingreso FOREIGN KEY (ingreso_id) REFERENCES inventarios.inv_ingreso(ingreso_id) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE inventarios.inv_ingreso_detalle ADD CONSTRAINT fk_ingreso_producto FOREIGN KEY (producto_id) REFERENCES inventarios.inv_productos(producto_id) ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE inventarios.inv_productos ADD CONSTRAINT fk_producto_marca FOREIGN KEY (marca_id) REFERENCES inventarios.inv_marcas(marca_id) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE inventarios.inv_productos ADD CONSTRAINT fk_producto_categoria FOREIGN KEY (categoria_id) REFERENCES inventarios.inv_categorias(categoria_id) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE inventarios.inv_productos ADD CONSTRAINT fk_producto_impuesto FOREIGN KEY (impuesto_id) REFERENCES conf_impuesto_iva(impuesto_id) ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE inventarios.inv_stock ADD CONSTRAINT fk_stock_bodega FOREIGN KEY (bodega_id) REFERENCES inventarios.inv_bodegas(bodega_id) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE inventarios.inv_stock ADD CONSTRAINT fk_stock_producto FOREIGN KEY (producto_id) REFERENCES inventarios.inv_productos(producto_id) ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE ventas.ven_orden_entrega ADD CONSTRAINT fk_orden_cliente FOREIGN KEY (cliente_id) REFERENCES ventas.ven_cliente(cliente_id) ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE ventas.ven_orden_entrega_detalle ADD CONSTRAINT fk_orden_detalle_producto FOREIGN KEY (producto_id) REFERENCES inventarios.inv_productos(producto_id) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE ventas.ven_orden_entrega_detalle ADD CONSTRAINT fk_orden_detalle_orden FOREIGN KEY (orden_id) REFERENCES ventas.ven_orden_entrega(orden_id) ON DELETE RESTRICT ON UPDATE RESTRICT;
