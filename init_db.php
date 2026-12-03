<?php
declare(strict_types=1);
require_once __DIR__ . '/conexion.php';
function inicializarBD(PDO $pdo): void {
$tables=[
"CREATE TABLE IF NOT EXISTS equipos (id_equipo INTEGER PRIMARY KEY, grupo VARCHAR(10) NOT NULL, nombre_equipo VARCHAR(100) NOT NULL, contrasena_hash TEXT NOT NULL, activo BOOLEAN NOT NULL DEFAULT TRUE)",
"CREATE TABLE IF NOT EXISTS especies (id_especie SERIAL PRIMARY KEY, nombre VARCHAR(80) NOT NULL UNIQUE, dias_cosecha_aprox INTEGER, notas_cuidado TEXT)",
"CREATE TABLE IF NOT EXISTS cultivos (id_cultivo SERIAL PRIMARY KEY, id_equipo INTEGER NOT NULL REFERENCES equipos(id_equipo), id_especie INTEGER NOT NULL REFERENCES especies(id_especie), nombre_maceta VARCHAR(80) NOT NULL, nombre_planta VARCHAR(80), fecha_siembra DATE, estado_actual VARCHAR(40) NOT NULL DEFAULT 'Pendiente', fecha_cosecha DATE, UNIQUE(id_equipo,nombre_maceta))",
"CREATE TABLE IF NOT EXISTS bitacora_crecimiento (id_bitacora SERIAL PRIMARY KEY, id_cultivo INTEGER NOT NULL REFERENCES cultivos(id_cultivo) ON DELETE CASCADE, fecha_registro DATE NOT NULL, altura_cm NUMERIC(6,2) NOT NULL CHECK(altura_cm>=0), numero_hojas INTEGER NOT NULL CHECK(numero_hojas>=0), observaciones TEXT)",
"CREATE TABLE IF NOT EXISTS cuidados_agricolas (id_cuidado SERIAL PRIMARY KEY, id_cultivo INTEGER NOT NULL REFERENCES cultivos(id_cultivo) ON DELETE CASCADE, fecha_cuidado DATE NOT NULL, tipo_cuidado VARCHAR(30) NOT NULL CHECK(tipo_cuidado IN ('Riego','Polinización','Abono','Cosecha')), descripcion TEXT)",
"CREATE TABLE IF NOT EXISTS docentes (id_docente SERIAL PRIMARY KEY, nombre VARCHAR(120) NOT NULL, correo VARCHAR(160))"];
foreach($tables as $sql)$pdo->exec($sql);
$especies=[['Maíz',100,'Sol directo; riego constante sin encharcar.'],['Frijol',90,'Riego moderado y soporte si la variedad trepa.'],['Rábano',35,'Mantener suelo húmedo y suelto.'],['Lechuga',60,'Preferir clima fresco y humedad regular.'],['Tomate',100,'Sol directo, tutor y riego uniforme.']];$s=$pdo->prepare('INSERT INTO especies(nombre,dias_cosecha_aprox,notas_cuidado) VALUES(?,?,?) ON CONFLICT(nombre) DO NOTHING');foreach($especies as $e)$s->execute($e);
$equipos=[];for($i=1;$i<=5;$i++){$equipos[]=[30300+$i,'303',"Equipo 303-{$i}",password_hash('Huerto303!',PASSWORD_DEFAULT)];$equipos[]=[50300+$i,'503',"Equipo 503-{$i}",password_hash('Huerto503!',PASSWORD_DEFAULT)];}$s=$pdo->prepare('INSERT INTO equipos(id_equipo,grupo,nombre_equipo,contrasena_hash) VALUES(?,?,?,?) ON CONFLICT(id_equipo) DO NOTHING');foreach($equipos as $e)$s->execute($e);
$map=[];foreach($pdo->query('SELECT id_especie,nombre FROM especies')->fetchAll() as $e)$map[$e['nombre']]=(int)$e['id_especie'];$s=$pdo->prepare("INSERT INTO cultivos(id_equipo,id_especie,nombre_maceta,nombre_planta,estado_actual) VALUES(?,?,?,NULL,'Pendiente') ON CONFLICT(id_equipo,nombre_maceta) DO NOTHING");foreach($equipos as $i=>$e){$s->execute([$e[0],$map['Maíz'],'Maceta 1']);$s->execute([$e[0],$map[['Frijol','Rábano','Lechuga','Tomate','Maíz'][$i%5]],'Maceta 2']);}
}
