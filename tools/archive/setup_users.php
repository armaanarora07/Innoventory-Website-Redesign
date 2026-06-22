<?php
require_once __DIR__ . '/../config/database.php';

try {
    $hash = password_hash('password123', PASSWORD_BCRYPT);
    $sql = "UPDATE users SET password_hash = :hash WHERE email = 'admin@innoventory.com'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':hash' => $hash]);
    echo "Password hash updated correctly.\n";

    // Verify
    $stmt = $pdo->query("SELECT * FROM users WHERE email = 'admin@innoventory.com'");
    $user = $stmt->fetch();
    if ($user) {
        if (password_verify('password123', $user['password_hash'])) {
            echo "Verification: password_verify() works correctly!\n";
        } else {
            echo "Verification Error: password_verify() failed!\n";
        }
    }
} catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}
