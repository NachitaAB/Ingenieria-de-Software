<?php
declare(strict_types=1);

function register_user(
    array $profile,
    string $password,
    string $confirmation,
    bool $acceptTerms,
    bool $acknowledgePrivacy,
    bool $acceptHealthProcessing,
    bool $consentResearch
): ?string {
    $error = validate_profile($profile);
    if ($error !== null) return $error;
    if (!$acceptTerms || !$acknowledgePrivacy || !$acceptHealthProcessing) {
        return 'Para crear la cuenta debes aceptar las condiciones, confirmar que leíste el aviso de privacidad y autorizar el tratamiento necesario para el análisis solicitado.';
    }
    // Bcrypt admite hasta 72 bytes. No truncar contraseñas silenciosamente.
    if (strlen($password) < 12 || strlen($password) > 72) return 'Usa una contraseña de entre 12 y 72 bytes (letras, números o símbolos).';
    if ($password !== $confirmation) return 'Las contraseñas no coinciden.';
    if (str_contains($password, "\0")) return 'La contraseña contiene un carácter no admitido.';
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $query = $pdo->prepare("INSERT INTO users (name, first_names, last_names, document_number, country, email, birth_date, phone_prefix, phone_number, password_hash, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'paciente')");
        $query->execute([
            $profile['first_names'] . ' ' . $profile['last_names'],
            $profile['first_names'], $profile['last_names'], $profile['document_number'],
            $profile['country'], $profile['email'], $profile['birth_date'],
            $profile['phone_prefix'], $profile['phone_number'], password_hash($password, PASSWORD_DEFAULT)
        ]);
        $userId = (int)$pdo->lastInsertId();
        $versions = require __DIR__ . '/legal/versions.php';
        $consentInsert = $pdo->prepare('INSERT INTO user_consents (user_id, purpose, decision, document_version) VALUES (?, ?, ?, ?)');
        $consentInsert->execute([$userId, 'terms', 'accepted', $versions['terms']]);
        $consentInsert->execute([$userId, 'privacy_notice', 'acknowledged', $versions['privacy_notice']]);
        $consentInsert->execute([$userId, 'health_image_analysis', 'accepted', $versions['health_image_analysis']]);
        $consentInsert->execute([$userId, 'ai_research', $consentResearch ? 'accepted' : 'declined', $versions['ai_research']]);
        audit($userId, 'registro');
        $pdo->commit();
        return null;
    } catch (PDOException $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error->getCode() === '23000') return 'No fue posible registrar esos datos. El documento o el correo podrían estar asociados a una cuenta existente.';
        throw $error;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function login_user(string $document, string $password): bool {
    $document = normalize_document($document);
    if (!valid_document($document)) return false;
    $pdo = db();
    $key = hash('sha256', 'document:' . $document);
    $pdo->prepare('INSERT IGNORE INTO login_attempts (attempt_key) VALUES (?)')->execute([$key]);
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT failures, locked_until, (locked_until > UTC_TIMESTAMP()) AS is_locked FROM login_attempts WHERE attempt_key = ? FOR UPDATE');
        $query->execute([$key]);
        $attempt = $query->fetch();
        if ((int)$attempt['is_locked'] === 1) { $pdo->commit(); return false; }
        $failures = $attempt['locked_until'] !== null ? 0 : (int)$attempt['failures'];
        $query = $pdo->prepare('SELECT id, password_hash FROM users WHERE document_number = ?');
        $query->execute([$document]);
        $account = $query->fetch();
        // También verificar un hash cuando el documento no existe.
        $hash = $account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = strlen($password) <= 72 && !str_contains($password, "\0") && password_verify($password, $hash);
        if (!$valid || !$account) {
            $failures++;
            $query = $pdo->prepare('UPDATE login_attempts SET failures = ?, locked_until = IF(? >= 5, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE), NULL) WHERE attempt_key = ?');
            $query->execute([$failures, $failures, $key]);
            audit($account ? (int)$account['id'] : null, 'acceso_fallido');
            $pdo->commit();
            return false;
        }
        $pdo->prepare('UPDATE login_attempts SET failures = 0, locked_until = NULL WHERE attempt_key = ?')->execute([$key]);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $account['id']]);
        }
        audit((int)$account['id'], 'inicio_sesion');
        $pdo->commit();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$account['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
