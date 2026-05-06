<?php
// ============================================================
//  DATABASE CONFIGURATION - MySQL (XAMPP)
//  AUTO CREATES database + tables if they don't exist
// ============================================================
define('DB_HOST',     'localhost');
define('DB_NAME',     'bloodbank_db');
define('DB_USER',     'root');
define('DB_PASSWORD', '');   // XAMPP default = no password

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdoInit = new PDO(
                "mysql:host=" . DB_HOST . ";charset=utf8mb4",
                DB_USER,
                DB_PASSWORD,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $pdoInit->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASSWORD,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            createTables($pdo);

        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

function createTables(PDO $pdo): void {

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS blood_groups (
            blood_group_id INT AUTO_INCREMENT PRIMARY KEY,
            blood_type     VARCHAR(5) NOT NULL UNIQUE,
            description    VARCHAR(100)
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS hospitals (
            hospital_id   INT AUTO_INCREMENT PRIMARY KEY,
            hospital_name VARCHAR(120) NOT NULL,
            location      VARCHAR(200),
            contact       VARCHAR(20),
            email         VARCHAR(100),
            created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS donors (
            donor_id       INT AUTO_INCREMENT PRIMARY KEY,
            donor_name     VARCHAR(100) NOT NULL,
            blood_group_id INT NOT NULL,
            age            INT,
            gender         ENUM('Male','Female','Other'),
            phone          VARCHAR(20),
            email          VARCHAR(100) UNIQUE,
            address        VARCHAR(255),
            last_donation  DATE,
            created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (blood_group_id) REFERENCES blood_groups(blood_group_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS recipients (
            recipient_id   INT AUTO_INCREMENT PRIMARY KEY,
            recipient_name VARCHAR(100) NOT NULL,
            blood_group_id INT NOT NULL,
            age            INT,
            gender         ENUM('Male','Female','Other'),
            phone          VARCHAR(20),
            email          VARCHAR(100),
            hospital_id    INT,
            created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (blood_group_id) REFERENCES blood_groups(blood_group_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            FOREIGN KEY (hospital_id) REFERENCES hospitals(hospital_id)
                ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS donations (
            donation_id    INT AUTO_INCREMENT PRIMARY KEY,
            donor_id       INT NOT NULL,
            blood_group_id INT NOT NULL,
            units          INT NOT NULL DEFAULT 1,
            donation_date  DATE NOT NULL,
            hospital_id    INT,
            status         ENUM('Collected','Tested','Available','Used','Expired') NOT NULL DEFAULT 'Collected',
            created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (donor_id)       REFERENCES donors(donor_id)             ON DELETE RESTRICT ON UPDATE CASCADE,
            FOREIGN KEY (blood_group_id) REFERENCES blood_groups(blood_group_id) ON DELETE RESTRICT ON UPDATE CASCADE,
            FOREIGN KEY (hospital_id)    REFERENCES hospitals(hospital_id)        ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS inventory (
            inventory_id    INT AUTO_INCREMENT PRIMARY KEY,
            blood_group_id  INT NOT NULL UNIQUE,
            units_available INT NOT NULL DEFAULT 0,
            units_reserved  INT NOT NULL DEFAULT 0,
            updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (blood_group_id) REFERENCES blood_groups(blood_group_id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS blood_requests (
            request_id      INT AUTO_INCREMENT PRIMARY KEY,
            recipient_id    INT NOT NULL,
            blood_group_id  INT NOT NULL,
            units_requested INT NOT NULL DEFAULT 1,
            hospital_id     INT,
            request_date    DATE NOT NULL,
            urgency         ENUM('Normal','Urgent','Critical') NOT NULL DEFAULT 'Normal',
            status          ENUM('Pending','Approved','Fulfilled','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
            notes           VARCHAR(255),
            created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (recipient_id)   REFERENCES recipients(recipient_id)     ON DELETE RESTRICT ON UPDATE CASCADE,
            FOREIGN KEY (blood_group_id) REFERENCES blood_groups(blood_group_id) ON DELETE RESTRICT ON UPDATE CASCADE,
            FOREIGN KEY (hospital_id)    REFERENCES hospitals(hospital_id)        ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB;
    ");

    $count = $pdo->query("SELECT COUNT(*) FROM blood_groups")->fetchColumn();
    if ($count == 0) {
        insertSampleData($pdo);
    }
}

function insertSampleData(PDO $pdo): void {
    $pdo->exec("
        INSERT INTO blood_groups (blood_type, description) VALUES
        ('A+',  'A Positive'),
        ('A-',  'A Negative'),
        ('B+',  'B Positive'),
        ('B-',  'B Negative'),
        ('AB+', 'AB Positive (Universal Recipient)'),
        ('AB-', 'AB Negative'),
        ('O+',  'O Positive (Most Common)'),
        ('O-',  'O Negative (Universal Donor)');
    ");
    $pdo->exec("
        INSERT INTO hospitals (hospital_name, location, contact, email) VALUES
        ('Apollo Hospitals',  'Greams Road, Chennai',        '044-28293333', 'info@apollochennai.com'),
        ('AIIMS Delhi',       'Ansari Nagar, New Delhi',     '011-26588500', 'aiims@delhi.gov.in'),
        ('Fortis Healthcare', 'Bannerghatta Road, Bengaluru','080-66214444', 'info@fortis.in'),
        ('Manipal Hospital',  'Old Airport Road, Bengaluru', '080-25024444', 'contact@manipal.in');
    ");
    $pdo->exec("
        INSERT INTO donors (donor_name, blood_group_id, age, gender, phone, email, address, last_donation) VALUES
        ('Arjun Sharma',    1, 28, 'Male',   '9988776655', 'arjun.s@gmail.com',   'T. Nagar, Chennai',        '2025-01-10'),
        ('Priya Nair',      3, 24, 'Female', '9876501234', 'priya.n@gmail.com',   'Anna Nagar, Chennai',      '2024-11-15'),
        ('Ravi Kumar',      7, 35, 'Male',   '9001122334', 'ravi.k@yahoo.com',    'Adyar, Chennai',           '2025-02-01'),
        ('Sneha Reddy',     5, 30, 'Female', '9112233445', 'sneha.r@gmail.com',   'Koramangala, Bengaluru',   '2025-01-20'),
        ('Mohammed Farhan', 8, 26, 'Male',   '9223344556', 'farhan.m@gmail.com',  'Banjara Hills, Hyderabad', '2024-12-10'),
        ('Kavitha Rao',     2, 32, 'Female', '9334455667', 'kavitha.r@gmail.com', 'Mylapore, Chennai',        '2025-03-01');
    ");
    $pdo->exec("
        INSERT INTO recipients (recipient_name, blood_group_id, age, gender, phone, email, hospital_id) VALUES
        ('Deepak Menon',  1, 45, 'Male',   '9445566778', 'deepak.m@gmail.com', 1),
        ('Latha Suresh',  3, 60, 'Female', '9556677889', 'latha.s@gmail.com',  2),
        ('Kiran Patel',   7, 38, 'Male',   '9667788990', 'kiran.p@gmail.com',  3),
        ('Ananya Singh',  5, 29, 'Female', '9778899001', 'ananya.s@gmail.com', 1);
    ");
    $pdo->exec("
        INSERT INTO donations (donor_id, blood_group_id, units, donation_date, hospital_id, status) VALUES
        (1, 1, 2, '2025-01-10', 1, 'Available'),
        (2, 3, 1, '2024-11-15', 1, 'Used'),
        (3, 7, 2, '2025-02-01', 2, 'Available'),
        (4, 5, 1, '2025-01-20', 3, 'Available'),
        (5, 8, 3, '2024-12-10', 4, 'Available'),
        (6, 2, 1, '2025-03-01', 1, 'Collected');
    ");
    $pdo->exec("
        INSERT INTO inventory (blood_group_id, units_available, units_reserved) VALUES
        (1,15,2),(2,8,1),(3,20,3),(4,5,0),(5,12,2),(6,3,0),(7,25,5),(8,10,1);
    ");
    $pdo->exec("
        INSERT INTO blood_requests (recipient_id, blood_group_id, units_requested, hospital_id, request_date, urgency, status, notes) VALUES
        (1, 1, 2, 1, '2025-03-10', 'Urgent',   'Approved',  'Pre-surgery requirement'),
        (2, 3, 1, 2, '2025-03-11', 'Normal',   'Fulfilled', 'Routine transfusion'),
        (3, 7, 3, 3, '2025-03-12', 'Critical', 'Pending',   'Accident emergency'),
        (4, 5, 1, 1, '2025-03-13', 'Normal',   'Pending',   'Scheduled procedure');
    ");
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)));
}
