<?php
header('Content-Type: application/json; charset=utf-8');
// Intentar capturar directivas relevantes
$data = [
  'auto_prepend_file' => ini_get('auto_prepend_file'),
  'auto_append_file' => ini_get('auto_append_file'),
  'display_errors' => ini_get('display_errors'),
  'sapi' => php_sapi_name(),
  'cwd' => getcwd(),
  'included_files_sample' => array_slice(get_included_files(), 0, 12),
];
// Si hay salida previa (por auto_prepend), intentar detectarla buscando '<!DOCTYPE' en output buffer
$ob = @ob_get_contents();
if ($ob !== false && strlen($ob) > 0) {
  $data['pre_output_snippet'] = substr($ob, 0, 1000);
}
echo json_encode($data, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
exit;
