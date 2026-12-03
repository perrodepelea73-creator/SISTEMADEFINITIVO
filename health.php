<?php
require_once __DIR__.'/conexion.php';
require_once __DIR__.'/init_db.php';
header('Content-Type: application/json; charset=UTF-8');
try { $pdo=db(); inicializarBD($pdo); echo json_encode(['ok'=>true,'database'=>'connected','server'=>'GreenTrack API','postgresql'=>$pdo->query('SELECT version()')->fetchColumn()]); }
catch(Throwable $e) { http_response_code(500); error_log($e->getMessage()); echo json_encode(['ok'=>false,'database'=>'disconnected','message'=>'Revisa las variables de Render y los logs']); }
