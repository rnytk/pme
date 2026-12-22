<?php
// CLI only. Generate a dedicated test credential locally; never overwrite.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$dir = __DIR__;
$config = null;
foreach (['/etc/ssl/openssl.cnf', '/opt/homebrew/etc/openssl@3/openssl.cnf', '/usr/local/etc/openssl@3/openssl.cnf', 'C:/laragon/bin/php/php-8.4.27/extras/ssl/openssl.cnf'] as $candidate) {
    if (is_readable($candidate)) { $config = $candidate; break; }
}
if (getenv('PME_CERT_TEST') === '1' && PHP_OS_FAMILY !== 'Windows') { $dir = sys_get_temp_dir().'/pme-cert-test'; }
$keyPath = $dir.'/pme-entra-key.pem';
$certPath = $dir.'/pme-entra-public.cer';
function fail(string $msg): never { fwrite(STDERR, $msg.PHP_EOL); exit(1); }
if (!is_dir($dir)) fail('ERROR: revisar directorio privado.');
if (file_exists($keyPath) || file_exists($certPath)) fail('ERROR: ya existen archivos. No se sobrescribieron.');
$options=['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>3072,'digest_alg'=>'sha256'];
if ($config !== null) { $options['config'] = $config; }
$key=openssl_pkey_new($options);
if ($key===false) fail('ERROR: no se pudo generar la clave.');
$csr=openssl_csr_new(['commonName'=>'PME Kato-Ki Entra QA69'], $key, $options);
if ($csr===false) fail('ERROR: no se pudo generar CSR.');
$cert=openssl_csr_sign($csr,null,$key,365,$options,random_int(1,PHP_INT_MAX));
if ($cert===false || !openssl_x509_check_private_key($cert,$key)) fail('ERROR: certificado invalido.');
if (!openssl_pkey_export($key,$keyPem,null,$options) || !openssl_x509_export($cert,$certPem)) fail('ERROR: exportacion fallida.');
$der=base64_decode(preg_replace('/-----[^-]+-----|\s+/', '', $certPem),true);
if ($der===false || $der==='') fail('ERROR: conversion DER fallida.');
function writeNew(string $path,string $data): bool { $f=@fopen($path,'xb'); if (!$f) return false; $n=fwrite($f,$data); fclose($f); if ($n!==strlen($data)) { @unlink($path); return false; } return true; }
if (!writeNew($keyPath,$keyPem)) fail('ERROR: no se pudo guardar la clave.');
if (!writeNew($certPath,$der)) { @unlink($keyPath); fail('ERROR: no se pudo guardar el certificado.'); }
$info=openssl_x509_parse($cert);
echo "OK: certificado de prueba generado.\nPublico: $certPath\nPrivado: $keyPath\nVence UTC: ",gmdate('Y-m-d H:i:s',$info['validTo_time_t']),"\nHuella SHA256: ",openssl_x509_fingerprint($cert,'sha256'),"\nNo compartir la clave privada.\n";
