<?php
/**
 * Easy Quizzy Installation Script
 * Run this file to test your setup and install the application
 */

// Prevent direct access after installation
if (file_exists('includes/config.php') && !isset($_GET['force'])) {
    die('Easy Quizzy is already installed. If you need to reinstall, add ?force=1 to the URL.');
}

$errors = [];
$success = [];
$step = $_GET['step'] ?? 1;

// Test database connection
function testDatabase($host, $username, $password, $database) {
    try {
        $dsn = "mysql:host=$host;charset=utf8mb4";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        // Test if database exists, create if not
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        // Test connection to specific database
        $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        return ['success' => true, 'pdo' => $pdo];
    } catch (PDOException $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Install database schema
function installDatabase($pdo, $sqlFile) {
    try {
        $sql = file_get_contents($sqlFile);
        $pdo->exec($sql);
        return ['success' => true];
    } catch (PDOException $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Create config file
function createConfig($host, $username, $password, $database, $appUrl) {
    $configContent = "<?php
// Database configuration for Easy Quizzy
define('DB_HOST', '$host');
define('DB_NAME', '$database');
define('DB_USER', '$username');
define('DB_PASS', '$password');
define('DB_CHARSET', 'utf8mb4');

// Application configuration
define('APP_NAME', 'Easy Quizzy');
define('APP_URL', '$appUrl');
define('QUIZ_CODE_LENGTH', 8);

// Database connection class
class Database {
    private \$connection;
    private static \$instance = null;
    
    private function __construct() {
        try {
            \$dsn = \"mysql:host=\" . DB_HOST . \";dbname=\" . DB_NAME . \";charset=\" . DB_CHARSET;
            \$this->connection = new PDO(\$dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException \$e) {
            die(\"Connection failed: \" . \$e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::\$instance === null) {
            self::\$instance = new self();
        }
        return self::\$instance;
    }
    
    public function getConnection() {
        return \$this->connection;
    }
    
    public function query(\$sql, \$params = []) {
        try {
            \$stmt = \$this->connection->prepare(\$sql);
            \$stmt->execute(\$params);
            return \$stmt;
        } catch (PDOException \$e) {
            die(\"Query failed: \" . \$e->getMessage());
        }
    }
    
    public function fetchAll(\$sql, \$params = []) {
        return \$this->query(\$sql, \$params)->fetchAll();
    }
    
    public function fetch(\$sql, \$params = []) {
        return \$this->query(\$sql, \$params)->fetch();
    }
    
    public function lastInsertId() {
        return \$this->connection->lastInsertId();
    }
}

// Helper functions
function generateQuizCode(\$length = QUIZ_CODE_LENGTH) {
    \$characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    \$code = '';
    for (\$i = 0; \$i < \$length; \$i++) {
        \$code .= \$characters[rand(0, strlen(\$characters) - 1)];
    }
    return \$code;
}

function sanitizeInput(\$input) {
    return htmlspecialchars(trim(\$input), ENT_QUOTES, 'UTF-8');
}

function redirect(\$url) {
    header(\"Location: \$url\");
    exit();
}

function isLoggedIn() {
    return isset(\$_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireCreator() {
    requireLogin();
    if (\$_SESSION['user_role'] !== 'creator') {
        redirect('dashboard.php');
    }
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>";

    $configDir = 'includes';
    if (!is_dir($configDir)) {
        mkdir($configDir, 0755, true);
    }
    
    return file_put_contents($configDir . '/config.php', $configContent);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['db_host'] ?? 'localhost';
    $username = $_POST['db_username'] ?? '';
    $password = $_POST['db_password'] ?? '';
    $database = $_POST['db_name'] ?? 'easy_quizzy';
    $appUrl = $_POST['app_url'] ?? '';
    
    if (empty($username) || empty($database)) {
        $errors[] = 'Database username and database name are required.';
    } else {
        // Test database connection
        $dbTest = testDatabase($host, $username, $password, $database);
        
        if ($dbTest['success']) {
            // Install database schema
            $installResult = installDatabase($dbTest['pdo'], 'database.sql');
            
            if ($installResult['success']) {
                // Create config file
                if (createConfig($host, $username, $password, $database, $appUrl)) {
                    $success[] = 'Configuration file created successfully.';
                    $step = 3; // Move to success step
                } else {
                    $errors[] = 'Failed to create configuration file.';
                }
            } else {
                $errors[] = 'Failed to install database schema: ' . $installResult['error'];
            }
        } else {
            $errors[] = 'Database connection failed: ' . $dbTest['error'];
        }
    }
}

// Auto-detect app URL
if (empty($appUrl)) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['REQUEST_URI']);
    $appUrl = $protocol . '://' . $host . $path;
    $appUrl = rtrim($appUrl, '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Easy Quizzy Installation</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 2.5rem;
        }
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        .content {
            padding: 40px;
        }
        .step {
            display: none;
        }
        .step.active {
            display: block;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 6px;
            font-size: 16px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #4f46e5;
        }
        .btn {
            background: #4f46e5;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #3730a3;
        }
        .btn-secondary {
            background: #6b7280;
        }
        .btn-secondary:hover {
            background: #4b5563;
        }
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
        }
        .alert-success {
            background: #d1fae5;
            border: 1px solid #10b981;
            color: #065f46;
        }
        .requirements {
            background: #f3f4f6;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        .requirement i {
            margin-right: 10px;
            width: 20px;
        }
        .requirement.met {
            color: #10b981;
        }
        .requirement.not-met {
            color: #ef4444;
        }
        .progress-bar {
            background: #e5e7eb;
            border-radius: 10px;
            height: 10px;
            margin: 20px 0;
            overflow: hidden;
        }
        .progress-fill {
            background: #4f46e5;
            height: 100%;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 Easy Quizzy Installation</h1>
            <p>Let's get your quiz platform up and running!</p>
        </div>
        
        <div class="content">
            <!-- Progress Bar -->
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo ($step / 3) * 100; ?>%"></div>
            </div>
            
            <!-- Step 1: Requirements Check -->
            <div class="step <?php echo $step == 1 ? 'active' : ''; ?>">
                <h2>Step 1: System Requirements</h2>
                
                <div class="requirements">
                    <?php
                    $requirements = [
                        'PHP Version (>= 7.4)' => version_compare(PHP_VERSION, '7.4.0', '>='),
                        'PDO MySQL Extension' => extension_loaded('pdo_mysql'),
                        'Session Support' => function_exists('session_start'),
                        'File Write Permissions' => is_writable('.') || is_writable('includes'),
                        'Database SQL File' => file_exists('database.sql'),
                    ];
                    
                    $metRequirements = 0;
                    foreach ($requirements as $requirement => $met) {
                        if ($met) $metRequirements++;
                        ?>
                        <div class="requirement <?php echo $met ? 'met' : 'not-met'; ?>">
                            <i><?php echo $met ? '✅' : '❌'; ?></i>
                            <?php echo $requirement; ?>
                        </div>
                        <?php
                    }
                    ?>
                </div>
                
                <p><strong><?php echo $metRequirements; ?> of <?php echo count($requirements); ?> requirements met.</strong></p>
                
                <?php if ($metRequirements == count($requirements)): ?>
                    <a href="?step=2" class="btn">Continue to Database Setup</a>
                <?php else: ?>
                    <div class="alert alert-error">
                        Please fix the unmet requirements before continuing with the installation.
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Step 2: Database Configuration -->
            <div class="step <?php echo $step == 2 ? 'active' : ''; ?>">
                <h2>Step 2: Database Configuration</h2>
                
                <?php if (!empty($errors)): ?>
                    <?php foreach ($errors as $error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="db_host">Database Host</label>
                        <input type="text" id="db_host" name="db_host" value="localhost" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_username">Database Username</label>
                        <input type="text" id="db_username" name="db_username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_password">Database Password</label>
                        <input type="password" id="db_password" name="db_password">
                    </div>
                    
                    <div class="form-group">
                        <label for="db_name">Database Name</label>
                        <input type="text" id="db_name" name="db_name" value="easy_quizzy" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="app_url">Application URL</label>
                        <input type="url" id="app_url" name="app_url" value="<?php echo htmlspecialchars($appUrl); ?>" required>
                        <small>This should be the full URL where Easy Quizzy will be accessible.</small>
                    </div>
                    
                    <button type="submit" class="btn">Install Easy Quizzy</button>
                    <a href="?step=1" class="btn btn-secondary">Back</a>
                </form>
            </div>
            
            <!-- Step 3: Installation Complete -->
            <div class="step <?php echo $step == 3 ? 'active' : ''; ?>">
                <h2>🎉 Installation Complete!</h2>
                
                <?php if (!empty($success)): ?>
                    <?php foreach ($success as $message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="alert alert-success">
                    <strong>Congratulations!</strong> Easy Quizzy has been successfully installed on your system.
                </div>
                
                <h3>Next Steps:</h3>
                <ol>
                    <li><strong>Delete this file:</strong> Remove <code>install.php</code> for security</li>
                    <li><strong>Visit your site:</strong> Go to <a href="<?php echo htmlspecialchars($appUrl); ?>"><?php echo htmlspecialchars($appUrl); ?></a></li>
                    <li><strong>Create your first account:</strong> Register as a Creator to start making quizzes</li>
                    <li><strong>Create a quiz:</strong> Build your first quiz and share the code with students</li>
                </ol>
                
                <h3>Default Test Accounts:</h3>
                <p>The installation created some test accounts you can use:</p>
                <ul>
                    <li><strong>Teacher:</strong> teacher1@example.com / password: password</li>
                    <li><strong>Student:</strong> student1@example.com / password: password</li>
                </ul>
                
                <div style="text-align: center; margin-top: 30px;">
                    <a href="<?php echo htmlspecialchars($appUrl); ?>" class="btn">Go to Easy Quizzy</a>
                </div>
                
                <div style="margin-top: 30px; padding: 20px; background: #f3f4f6; border-radius: 6px;">
                    <h4>📚 Need Help?</h4>
                    <p>Check out the <a href="README.md">README.md</a> file for detailed documentation and troubleshooting tips.</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-advance to next step if requirements are met
        <?php if ($step == 1 && $metRequirements == count($requirements)): ?>
        setTimeout(() => {
            window.location.href = '?step=2';
        }, 2000);
        <?php endif; ?>
    </script>
</body>
</html>
