<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/init_db.php';

function responder(string $status, string $mensaje, array $extra=[]): never {
    echo json_encode(array_merge(['status'=>$status,'mensaje'=>$mensaje],$extra), JSON_UNESCAPED_UNICODE);
    exit;
}
function verificarCultivo(PDO $pdo, int $id): void {
    if (!isset($_SESSION['id_equipo'])) responder('error','Debes iniciar sesión');
    $s=$pdo->prepare('SELECT 1 FROM cultivos WHERE id_cultivo=? AND id_equipo=?');
    $s->execute([$id,$_SESSION['id_equipo']]);
    if (!$s->fetch()) responder('error','Esta maceta no pertenece a tu equipo');
}
try {
    $pdo=db(); inicializarBD($pdo);
    $datos=json_decode(file_get_contents('php://input'),true) ?? [];
    $accion=$datos['accion'] ?? '';

    if ($accion==='health') {
        responder('ok','API conectada',['database'=>'connected','postgresql'=>$pdo->query('SELECT version()')->fetchColumn()]);
    } elseif ($accion==='login') {
        $id=(int)($datos['id_equipo'] ?? 0); $clave=(string)($datos['clave'] ?? '');
        $s=$pdo->prepare('SELECT id_equipo,grupo,nombre_equipo,contrasena_hash FROM equipos WHERE id_equipo=? AND activo=TRUE');
        $s->execute([$id]); $e=$s->fetch();
        if (!$e || !password_verify($clave,$e['contrasena_hash'])) responder('error','ID o contraseña incorrectos');
        session_regenerate_id(true); $_SESSION['id_equipo']=(int)$e['id_equipo'];
        unset($e['contrasena_hash']); responder('ok','Bienvenido al huerto',['equipo'=>$e]);
    } elseif ($accion==='logout') {
        $_SESSION=[]; session_destroy(); responder('ok','Sesión cerrada');
    } elseif ($accion==='obtener_cultivos') {
        if (!empty($datos['id_equipo'])) {
            if (!isset($_SESSION['id_equipo']) || (int)$datos['id_equipo']!==$_SESSION['id_equipo']) responder('error','Acceso no autorizado');
            $s=$pdo->prepare('SELECT c.*,s.nombre AS especie FROM cultivos c JOIN especies s USING(id_especie) WHERE c.id_equipo=? ORDER BY c.id_cultivo');
            $s->execute([$_SESSION['id_equipo']]);
        } else {
            $s=$pdo->query('SELECT c.*,e.grupo,e.nombre_equipo,s.nombre AS especie FROM cultivos c JOIN equipos e USING(id_equipo) JOIN especies s USING(id_especie) ORDER BY e.grupo,e.id_equipo,c.id_cultivo');
        }
        echo json_encode($s->fetchAll(),JSON_UNESCAPED_UNICODE); exit;
    } elseif ($accion==='bautizar') {
        $id=(int)($datos['id_cultivo']??0); $nombre=trim((string)($datos['nombre_planta']??'')); $fecha=$datos['fecha_siembra']??'';
        verificarCultivo($pdo,$id);
        if ($nombre==='' || !preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$fecha)) responder('error','Completa correctamente el nombre y la fecha');
        $s=$pdo->prepare("UPDATE cultivos SET nombre_planta=?,fecha_siembra=?,estado_actual='En crecimiento' WHERE id_cultivo=?");
        $s->execute([$nombre,$fecha,$id]); responder('ok','¡Planta bautizada correctamente!');
    } elseif ($accion==='guardar_bitacora') {
        $id=(int)($datos['id_cultivo']??0); verificarCultivo($pdo,$id);
        $altura=(float)($datos['altura']??0); $hojas=(int)($datos['hojas']??0);
        if ($altura<0 || $hojas<0) responder('error','La altura y las hojas no pueden ser negativas');
        $s=$pdo->prepare('INSERT INTO bitacora_crecimiento(id_cultivo,fecha_registro,altura_cm,numero_hojas,observaciones) VALUES(?,?,?,?,?)');
        $s->execute([$id,$datos['fecha']??date('Y-m-d'),$altura,$hojas,trim((string)($datos['cambios']??''))]);
        responder('ok','Medición guardada correctamente');
    } elseif ($accion==='guardar_cuidado') {
        $id=(int)($datos['id_cultivo']??0); verificarCultivo($pdo,$id);
        $tipo=(string)($datos['tipo']??''); $fecha=(string)($datos['fecha']??date('Y-m-d'));
        if (!in_array($tipo,['Riego','Polinización','Abono','Cosecha'],true)) responder('error','Tipo de cuidado no válido');
        $s=$pdo->prepare('INSERT INTO cuidados_agricolas(id_cultivo,fecha_cuidado,tipo_cuidado,descripcion) VALUES(?,?,?,?)');
        $s->execute([$id,$fecha,$tipo,trim((string)($datos['detalles']??''))]);
        if ($tipo==='Cosecha') { $u=$pdo->prepare("UPDATE cultivos SET estado_actual='Cosechado',fecha_cosecha=? WHERE id_cultivo=?"); $u->execute([$fecha,$id]); }
        responder('ok','Evento de '.$tipo.' registrado correctamente');
    } else responder('error','Acción no reconocida');
} catch (Throwable $e) {
    http_response_code(500);
    error_log('GreenTrack API: '.$e->getMessage());
    responder('error','Error interno o de conexión. Revisa las variables de Render y los logs.');
}
