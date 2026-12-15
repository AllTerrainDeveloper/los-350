<?php
if (PHP_SAPI !== 'cli') exit;
umask(0077);
chdir(dirname(__DIR__));
$dir='storage/app/private/seguridad';
if(!is_dir($dir) && !mkdir($dir,0700,true)) throw new RuntimeException('Directorio privado no disponible');
$manifest="$dir/integridad.json";
$files=['artisan','bootstrap/app.php','bootstrap/providers.php','composer.lock'];
foreach(['app','bin','config','resources','routes','../public_html'] as $root){
    $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
    foreach($iterator as $file){
        if($file->isLink()) throw new RuntimeException('Enlace inesperado');
        if(str_starts_with($file->getPathname(),'../public_html/.well-known/'))continue;
        if($file->isFile())$files[]=$file->getPathname();
    }
}
sort($files);
$hashes=[];
foreach($files as $file)$hashes[$file]=hash_file('sha256',$file);
if(($argv[1]??null)==='--registrar'){
    $json=json_encode($hashes,JSON_THROW_ON_ERROR);
    if(file_put_contents("$manifest.tmp",$json)!==strlen($json)||!rename("$manifest.tmp",$manifest))
        throw new RuntimeException('Error al registrar la integridad');
    exit;
}
$reference=json_decode(file_get_contents($manifest),true,512,JSON_THROW_ON_ERROR);
if($reference!==$hashes){
    $changes=array_keys(array_diff_assoc($reference,$hashes)+array_diff_assoc($hashes,$reference));
    $msg='ALERTA Los 350 - cambios en archivos: '.json_encode($changes);
    file_put_contents("$dir/alertas.log",date('c').' '.$msg.PHP_EOL,FILE_APPEND|LOCK_EX);
    throw new RuntimeException($msg);
}
if(($argv[1]??null)==='--copiar'){
    foreach(['estadisticas','prensa'] as $name){
        if(!is_file("datos/$name.sqlite"))continue;
        $backup="$dir/$name-".gmdate('Y-m-d').'.sqlite';
        if(is_file($backup))continue;
        $tmp=tempnam($dir,'copia');
        try {
            $db=new PDO("sqlite:datos/$name.sqlite");
            $db->exec('VACUUM INTO '.$db->quote($tmp));
            if((new PDO("sqlite:$tmp"))->query('PRAGMA quick_check')->fetchColumn()!=='ok'||!rename($tmp,$backup))
                throw new RuntimeException('Copia no válida');
        } finally {
            if(is_file($tmp))unlink($tmp);
        }
        foreach(glob("$dir/$name-????-??-??.sqlite") as $old)
            if(filemtime($old)<time()-7*86400)unlink($old);
    }
}
echo "Integridad correcta\n";
