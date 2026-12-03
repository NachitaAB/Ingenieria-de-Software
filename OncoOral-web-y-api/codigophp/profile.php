<?php
declare(strict_types=1);

function normalize_document(string $document): string {
    return strtoupper(str_replace(['.', '-', ' ', "\t", "\r", "\n"], '', trim($document)));
}

function valid_document(string $document): bool {
    return (bool)preg_match('/\A[A-Z0-9]{4,30}\z/', $document);
}

function validate_profile(array $profile): ?string {
    if (!valid_document($profile['document_number'])) return 'Ingresa un documento de 4 a 30 letras o números. Puedes usar puntos, espacios o guion.';
    foreach (['first_names' => 'nombres', 'last_names' => 'apellidos', 'country' => 'país'] as $key => $label) {
        if (!preg_match('/\A[^\p{C}]{2,100}\z/u', $profile[$key])) return 'Ingresa ' . $label . ' válidos, entre 2 y 100 caracteres.';
    }
    if (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL) || strlen($profile['email']) > 190) return 'Ingresa un correo electrónico válido.';
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $profile['birth_date'])) return 'Ingresa una fecha de nacimiento válida.';
    $timezone = new DateTimeZone('America/Santiago');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $profile['birth_date'], $timezone);
    $today = new DateTimeImmutable('today', $timezone);
    if (!$date || $date->format('Y-m-d') !== $profile['birth_date'] || $date > $today || $date < $today->modify('-120 years')) return 'Ingresa una fecha de nacimiento válida, no futura y de hasta 120 años atrás.';
    // La edad mínima también se valida en servidor: el atributo max del formulario
    // es solo una ayuda visual y se puede omitir desde el navegador.
    $latestBirthDateForAdult = $today->modify('-18 years')->format('Y-m-d');
    if ($profile['birth_date'] > $latestBirthDateForAdult) return 'Onco-Oral es un prototipo exclusivo para personas mayores de 18 años.';
    if (!preg_match('/\A\+[1-9][0-9]{0,2}\z/', $profile['phone_prefix'])) return 'Ingresa el prefijo internacional con +, por ejemplo +56.';
    if (!preg_match('/\A[0-9]{4,14}\z/', $profile['phone_number']) || strlen(substr($profile['phone_prefix'], 1) . $profile['phone_number']) > 15) return 'Ingresa tu teléfono sin el prefijo, usando solo números (máximo 15 dígitos incluyendo el prefijo).';
    return null;
}
