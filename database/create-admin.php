
<?php

// ==========================================
// FCNFLS - CREATE FIRST ADMINISTRATOR
// CLI ONLY
// ==========================================

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../config/database.php';

// ==========================================
// ADMINISTRATOR INFORMATION
// ==========================================

$fullname = 'AHMAD NABIL WAFIQ BIN AHMAD ZAKI';
$username = 'admin';
$email = 'b032510053@gmail.com';

echo PHP_EOL;
echo "==========================================" . PHP_EOL;
echo " FTMK Wayfinder - ADMINISTRATOR ACCOUNT SETUP" . PHP_EOL;
echo "==========================================" . PHP_EOL;
echo PHP_EOL;

echo "Full Name : {$fullname}" . PHP_EOL;
echo "Username  : {$username}" . PHP_EOL;
echo "Email     : {$email}" . PHP_EOL;
echo "Role      : Administrator" . PHP_EOL;
echo PHP_EOL;

// ==========================================
// CHECK DATABASE CONNECTION
// ==========================================

if (!isset($pdo) || !($pdo instanceof PDO)) {
    exit("Database connection unavailable." . PHP_EOL);
}

$pdo->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);

try {

    // ======================================
    // CHECK EXISTING ADMINISTRATOR
    // ======================================

    $statement = $pdo->prepare(
        'SELECT user_id
         FROM users
         WHERE username = :username
         LIMIT 1'
    );

    $statement->execute([
        'username' => $username
    ]);

    if ($statement->fetchColumn() !== false) {

        exit(
            "ERROR: Username already exists."
            . PHP_EOL
        );

    }

    $statement = $pdo->prepare(
        'SELECT admin_id
         FROM admin_profiles
         WHERE email = :email
         LIMIT 1'
    );

    $statement->execute([
        'email' => $email
    ]);

    if ($statement->fetchColumn() !== false) {

        exit(
            "ERROR: Administrator email already exists."
            . PHP_EOL
        );

    }

    // ======================================
    // PASSWORD INPUT
    // ======================================

    echo "Password requirements:" . PHP_EOL;
    echo "- Minimum 12 characters" . PHP_EOL;
    echo "- Maximum 72 bytes" . PHP_EOL;
    echo PHP_EOL;

    echo "Enter password (visible in terminal): ";

    $passwordInput = fgets(STDIN);

    if ($passwordInput === false) {
        exit("Password input cancelled." . PHP_EOL);
    }

    $password = rtrim($passwordInput, "\r\n");

    echo "Confirm password: ";

    $confirmInput = fgets(STDIN);

    if ($confirmInput === false) {
        exit("Password input cancelled." . PHP_EOL);
    }

    $confirmPassword = rtrim(
        $confirmInput,
        "\r\n"
    );

    if (
        strlen($password) < 12
        || strlen($password) > 72
        || str_contains($password, "\0")
    ) {

        exit(
            "ERROR: Invalid password length or content."
            . PHP_EOL
        );

    }

    if ($password !== $confirmPassword) {

        exit(
            "ERROR: Passwords do not match."
            . PHP_EOL
        );

    }

    // ======================================
    // HASH PASSWORD
    // ======================================

    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    unset(
        $password,
        $confirmPassword,
        $passwordInput,
        $confirmInput
    );

    // ======================================
    // DATABASE TRANSACTION
    // ======================================

    $pdo->beginTransaction();

    // ======================================
    // CREATE USER ACCOUNT
    // ======================================

    $statement = $pdo->prepare(
        'INSERT INTO users (
            username,
            password_hash,
            role,
            is_active,
            status
        ) VALUES (
            :username,
            :password_hash,
            :role,
            :is_active,
            :status
        )'
    );

    $statement->execute([
        'username' => $username,
        'password_hash' => $passwordHash,
        'role' => 'admin',
        'is_active' => 1,
        'status' => 'active'
    ]);

    $userId = (int) $pdo->lastInsertId();

    // ======================================
    // CREATE ADMINISTRATOR PROFILE
    // ======================================

    $statement = $pdo->prepare(
        'INSERT INTO admin_profiles (
            user_id,
            fullname,
            email,
            profile_image
        ) VALUES (
            :user_id,
            :fullname,
            :email,
            NULL
        )'
    );

    $statement->execute([
        'user_id' => $userId,
        'fullname' => $fullname,
        'email' => $email
    ]);

    $adminId = (int) $pdo->lastInsertId();

    // ======================================
    // ACTIVITY LOG
    // ======================================

    $statement = $pdo->prepare(
        'INSERT INTO admin_activity_logs (
            user_id,
            action,
            module,
            description
        ) VALUES (
            :user_id,
            :action,
            :module,
            :description
        )'
    );

    $statement->execute([
        'user_id' => $userId,
        'action' => 'CREATE',
        'module' => 'users',
        'description' =>
            'Administrator account provisioned using CLI setup.'
    ]);

    $pdo->commit();

    // ======================================
    // SUCCESS MESSAGE
    // ======================================

    echo PHP_EOL;
    echo "==========================================" . PHP_EOL;
    echo " ADMINISTRATOR CREATED SUCCESSFULLY" . PHP_EOL;
    echo "==========================================" . PHP_EOL;
    echo PHP_EOL;

    echo "User ID  : {$userId}" . PHP_EOL;
    echo "Admin ID : {$adminId}" . PHP_EOL;
    echo "Username : {$username}" . PHP_EOL;
    echo "Email    : {$email}" . PHP_EOL;
    echo "Role     : Administrator" . PHP_EOL;
    echo "Status   : Active" . PHP_EOL;

    echo PHP_EOL;
    echo "Password securely hashed." . PHP_EOL;
    echo "Account setup completed." . PHP_EOL;

} catch (Throwable $exception) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo PHP_EOL;
    echo "ERROR: Administrator creation failed." . PHP_EOL;
    echo $exception->getMessage() . PHP_EOL;

    exit(1);

}
