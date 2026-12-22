<?php
if (PHP_SAPI !== 'cli') {http_response_code(403); exit;}
require __DIR__.'/pme_qa_db.php';
try {
 $raw=file_get_contents(__DIR__.'/pme_demo4.json');
 $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if (!isset($data['departments'],$data['config'],$data['indicators'])) throw new RuntimeException('Formato invalido');
 $db=pmeDb();
 $q=$db->prepare('INSERT INTO pme_configuracion (clave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE clave=clave');
 $q->execute(['qa4_demo_snapshot',$raw]);
 echo "Datos de demostracion disponibles en MySQL. No se modificaron los POA institucionales.\n";
} catch(Throwable $e){fwrite(STDERR,"No se pudo cargar la demostracion.\n");exit(1);}
