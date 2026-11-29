<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use App\Bot\Update;
if(($_SERVER['REQUEST_METHOD']??'')!=='POST') { http_response_code(405); header('Allow: POST'); exit; }
if(strtolower(trim(explode(';',(string)($_SERVER['CONTENT_TYPE']??''))[0]))!=='application/json') { http_response_code(415); exit; }
$secret=(string)($_GET['secret']??'');
if($config['webhook']['secret'] === '' || !hash_equals($config['webhook']['secret'],$secret)) { http_response_code(403); exit; }
$max=$config['webhook']['max_body_bytes']; if((int)($_SERVER['CONTENT_LENGTH']??0)>$max) { http_response_code(413); exit; }
$raw=file_get_contents('php://input',false,null,0,$max+1);
if(!is_string($raw) || strlen($raw)>$max) { http_response_code(413); exit; }
try { $payload=json_decode($raw,true,512,JSON_THROW_ON_ERROR); $update=Update::fromArray(is_array($payload)?$payload:[]); } catch(Throwable $e) { $logger->warning('Rejected malformed webhook payload',['exception'=>get_class($e)]); http_response_code(400); exit; }
try {
    $updates->enqueue($update->payload);
    if($config['webhook']['dispatch_inline'] && $updates->claim($update->id)) {
        try { $handler->handle($update); $updates->complete($update->id); }
        catch(Throwable $e) { $updates->fail($update->id,get_class($e),$config['queue']['max_attempts']); $logger->error('Webhook update processing failed',['update_id'=>$update->id,'exception'=>get_class($e)]); http_response_code(503); exit; }
    }
    http_response_code(200); header('Content-Type: application/json; charset=utf-8'); echo '{"ok":true}';
} catch(Throwable $e) { $logger->error('Webhook ingestion failed',['exception'=>get_class($e)]); http_response_code(503); }
