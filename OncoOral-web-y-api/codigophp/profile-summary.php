<?php
// Solo se incluye desde el panel autenticado.
if (!isset($account) || !is_array($account)) { http_response_code(403); exit; }
$profileFields = [
    'Número de documento' => $account['document_number'],
    'País del documento' => $account['country'],
    'Nombres' => $account['first_names'],
    'Apellidos' => $account['last_names'],
    'Fecha de nacimiento' => $account['birth_date'] ? implode('-', array_reverse(explode('-', $account['birth_date']))) : null,
    'Teléfono' => $account['phone_number'] ? $account['phone_prefix'] . ' ' . $account['phone_number'] : null,
];
?>
<section class="detail-card profile-details" aria-label="Datos personales"><h3>Datos personales</h3><dl>
<?php foreach ($profileFields as $label => $value): ?><div><dt><?= e($label) ?></dt><dd><?= e($value ?? 'Pendiente de completar') ?></dd></div><?php endforeach ?>
</dl></section>
