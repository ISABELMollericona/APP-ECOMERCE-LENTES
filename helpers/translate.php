<?php
function translate_estado($code){
    if (!$code) return '-';
    $c = strtolower(trim($code));
    switch($c){
        case 'paid':
        case 'pagado':
            return 'Pagado';
        case 'pendiente':
        case 'pending':
            return 'Pendiente';
        case 'enviado':
            return 'Enviado';
        case 'entregado':
            return 'Entregado';
        case 'cancelado':
            return 'Cancelado';
        default:
            return ucfirst($c);
    }
}
