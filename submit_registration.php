<!-- more php and db prc than form lol -->
<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Submit the registration form.');
}

function postValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

$name = postValue('name');
$email = postValue('email');
$dob = postValue('dob');
$gender = postValue('gender');
$course = postValue('course');

if ($name === '' || $email === '' || $dob === '' || $gender === '' || $course === '') {
    http_response_code(400);
    exit('Please complete all fields.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit('Please enter a valid email address.');
}

$date = DateTimeImmutable::createFromFormat('!Y-m-d', $dob);
if (!$date || $date->format('Y-m-d') !== $dob) {
    http_response_code(400);
    exit('Please enter a valid date of birth.');
}

if (!in_array($gender, ['male', 'female', 'other'], true)) {
    http_response_code(400);
    exit('Please select a valid gender.');
}

$dbUser = getenv('DB_USER');
$dbPassword = getenv('DB_PASSWORD');

if ($dbUser === false || $dbPassword === false) {
    error_log('Database configuration is missing DB_USER or DB_PASSWORD.');
    http_response_code(500);
    exit('Database configuration is missing. Set DB_USER and DB_PASSWORD in the PHP environment.');
}

try {
    $pdo = new PDO(
        'pgsql:host=127.0.0.1;port=5433;dbname=student_registration',
        $dbUser,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $statement = $pdo->prepare(
        'INSERT INTO students (name, email, dob, gender, course)
         VALUES (:name, :email, :dob, :gender, :course)'
    );

    $statement->execute([
        'name' => $name,
        'email' => $email,
        'dob' => $dob,
        'gender' => $gender,
        'course' => $course,
    ]);

    echo 'Registration successful!';
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Could not save the registration. Check the database connection and PHP error log.');
}