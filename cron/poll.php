<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/bootstrap.php';
$lock=fopen(sys_get_temp_dir().'/bale-poll-'.hash('sha256',$config['api']['token']).'.lock','c'); if(!$lock || !flock($lock,LOCK_EX|LOCK_NB)) exit(0);
try {
    if ($config['polling']['enabled']) {
        $batch=$bot->call('getUpdates',['offset'=>$updates->nextOffset(),'limit'=>$config['polling']['limit'],'timeout'=>0]);
        foreach(is_array($batch)?$batch:[] as $item) $updates->enqueue($item,'polling');
    }
    foreach($updates->pending($config['queue']['batch_size']) as $row) {
        $id=(int)$row['update_id']; if(!$updates->claim($id)) continue;
        try { $handler->handle(App\Bot\Update::fromArray(json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR))); $updates->complete($id); }
        catch(Throwable $e) { $updates->fail($id,get_class($e),$config['queue']['max_attempts']); $logger->error('Polling update failed',['update_id'=>$id,'exception'=>get_class($e)]); }
    }
} finally { flock($lock,LOCK_UN); fclose($lock); }
