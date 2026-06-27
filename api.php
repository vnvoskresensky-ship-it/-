<?php
/**
 * АРХАНГЕЛ — PHP Backend API v5.0 (MySQL Edition)
 * Внутрироссийский стек: PHP + MySQL
 * Комиссия: 5%
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ============================================
// КОНФИГУРАЦИЯ MySQL — ЗАПОЛНИТЕ СВОИ ДАННЫЕ!
// ============================================
// Эти данные берутся из панели Majordomo (раздел "Базы данных MySQL")
define('DB_HOST', 'localhost');
define('DB_NAME', 'b244649_arhangel');
define('DB_USER', 'u244649_arhangel');
define('DB_PASS', '040877');

$ADMIN_USERS = [
    'admin@arkhangel.ru' => ['password' => 'admin2026', 'name' => 'Администратор', 'role' => 'superadmin'],
    'astra@kpresort-friend.ru' => ['password' => 'ArkhAngel2026!', 'name' => 'Владимир Воскресенский', 'role' => 'admin']
];

define('COMMISSION_RATE', 0.05);

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (PDOException $e) {
            jsonResponse(['success' => false, 'message' => 'Ошибка подключения к БД: ' . $e->getMessage()]);
        }
    }
    return $pdo;
}

function jsonResponse($data) {
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function generateId($prefix) {
    return $prefix . '-' . substr(time(), -6) . '-' . rand(100, 999);
}

function logAdminAction($adminEmail, $action, $details = '') {
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO admin_logs (date, admin_email, action, details, ip) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([date('d.m.Y H:i:s'), $adminEmail, $action, $details, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
}

function isAdmin($email, $password) {
    global $ADMIN_USERS;
    if (isset($ADMIN_USERS[$email]) && $ADMIN_USERS[$email]['password'] === $password) {
        return $ADMIN_USERS[$email];
    }
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND password = ? AND is_admin = 1');
    $stmt->execute([$email, $password]);
    $user = $stmt->fetch();
    return $user ? ['name' => $user['contact_name'], 'role' => $user['admin_role'] ?: 'admin'] : false;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'adminLogin':
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $admin = isAdmin($email, $password);
        if ($admin) {
            logAdminAction($email, 'LOGIN', 'Успешный вход в админ-панель');
            jsonResponse(['success' => true, 'name' => $admin['name'], 'role' => $admin['role'], 'email' => $email, 'token' => base64_encode($email . ':' . time())]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Неверный email или пароль']);
        }
        break;

    case 'checkAdmin':
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $admin = isAdmin($email, $password);
        jsonResponse(['success' => (bool)$admin, 'role' => $admin['role'] ?? '']);
        break;

    case 'getAllUsers':
        $db = getDB();
        $type = $_GET['type'] ?? '';
        $status = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        $sql = 'SELECT * FROM users WHERE 1=1';
        $params = [];
        if ($type) { $sql .= ' AND user_type = ?'; $params[] = $type; }
        if ($status) { $sql .= ' AND status = ?'; $params[] = $status; }
        if ($search) { $sql .= ' AND (company_name LIKE ? OR contact_name LIKE ? OR email LIKE ? OR inn LIKE ?)'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; }
        $sql .= ' ORDER BY id DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();
        foreach ($users as &$u) { unset($u['password']); }
        jsonResponse(['success' => true, 'users' => $users, 'count' => count($users)]);
        break;

    case 'getUserDetails':
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE user_id = ?');
        $stmt->execute([$_GET['userId']]);
        $user = $stmt->fetch();
        if ($user) { unset($user['password']); jsonResponse(['success' => true, 'user' => $user]); }
        else { jsonResponse(['error' => 'User not found']); }
        break;

    case 'updateUser':
        $db = getDB();
        $stmt = $db->prepare('UPDATE users SET user_type = ?, status = ?, company_name = ?, contact_name = ?, email = ?, phone = ?, inn = ?, ogrn = ?, kpp = ?, sro_number = ?, legal_address = ?, postal_address = ?, bank_name = ?, bank_account = ?, corr_account = ?, bik = ?, specializations = ?, okved = ?, director_name = ?, director_position = ?, profile_activity = ? WHERE user_id = ?');
        $stmt->execute([$input['user_type'], $input['status'], $input['company_name'], $input['contact_name'], $input['email'], $input['phone'], $input['inn'] ?? '', $input['ogrn'] ?? '', $input['kpp'] ?? '', $input['sro_number'] ?? '', $input['legal_address'] ?? '', $input['postal_address'] ?? '', $input['bank_name'] ?? '', $input['bank_account'] ?? '', $input['corr_account'] ?? '', $input['bik'] ?? '', $input['specializations'] ?? '', $input['okved'] ?? '', $input['director_name'] ?? '', $input['director_position'] ?? '', $input['profile_activity'] ?? '', $input['userId']]);
        logAdminAction($input['adminEmail'] ?? 'system', 'UPDATE_USER', 'User: ' . $input['userId']);
        jsonResponse(['success' => true, 'message' => 'Пользователь обновлен']);
        break;

    case 'updateUserStatus':
        $db = getDB();
        $stmt = $db->prepare('UPDATE users SET status = ? WHERE user_id = ?');
        $stmt->execute([$input['status'], $input['userId']]);
        logAdminAction($input['adminEmail'] ?? 'system', 'UPDATE_USER_STATUS', 'User: ' . $input['userId'] . ' -> ' . $input['status']);
        jsonResponse(['success' => true, 'message' => 'Статус обновлен']);
        break;

    case 'deleteUser':
        $db = getDB();
        $stmt = $db->prepare('DELETE FROM users WHERE user_id = ?');
        $stmt->execute([$input['userId']]);
        logAdminAction($input['adminEmail'] ?? 'system', 'DELETE_USER', 'User: ' . $input['userId']);
        jsonResponse(['success' => true, 'message' => 'Пользователь удален']);
        break;

    case 'importUsersFromCSV':
        $csvData = $input['csvData'] ?? '';
        $adminEmail = $input['adminEmail'] ?? 'system';
        if (empty($csvData)) { jsonResponse(['success' => false, 'message' => 'CSV данные пусты']); }
        $lines = explode("\n", $csvData);
        $headers = str_getcsv(array_shift($lines), ';');
        $imported = 0; $errors = []; $skipped = 0;
        $db = getDB();
        foreach ($lines as $lineNum => $line) {
            if (trim($line) === '') continue;
            $row = str_getcsv($line, ';');
            if (count($row) < 5) { $errors[] = 'Строка ' . ($lineNum + 2) . ': недостаточно данных'; continue; }
            $data = []; foreach ($headers as $i => $header) { $data[$header] = $row[$i] ?? ''; }
            if (empty($data['email']) || empty($data['password']) || empty($data['company_name'])) { $errors[] = 'Строка ' . ($lineNum + 2) . ': отсутствует email, пароль или название'; continue; }
            $check = $db->prepare('SELECT id FROM users WHERE email = ? OR inn = ?');
            $check->execute([$data['email'], $data['inn'] ?? '']);
            if ($check->fetch()) { $skipped++; continue; }
            $stmt = $db->prepare('INSERT INTO users (user_id, reg_date, user_type, company_name, contact_name, phone, email, inn, ogrn, kpp, legal_address, postal_address, bank_name, bank_account, corr_account, bik, sro_number, specializations, passport, registration_address, self_employed_confirmed, okved, profile_activity, director_name, director_position, document_basis, registration_date, okpo, okfs, status, password, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([generateId('USR'), date('d.m.Y H:i'), $data['user_type'] ?? 'Исполнитель', $data['company_name'], $data['contact_name'] ?? $data['company_name'], $data['phone'] ?? '', $data['email'], $data['inn'] ?? '', $data['ogrn'] ?? '', $data['kpp'] ?? '', $data['legal_address'] ?? '', $data['postal_address'] ?? '', $data['bank_name'] ?? '', $data['bank_account'] ?? '', $data['corr_account'] ?? '', $data['bik'] ?? '', $data['sro_number'] ?? '', $data['specializations'] ?? '', $data['passport'] ?? '', $data['registration_address'] ?? '', ($data['self_employed_confirmed'] ?? '') === 'да' ? 1 : 0, $data['okved'] ?? '', $data['profile_activity'] ?? '', $data['director_name'] ?? '', $data['director_position'] ?? '', $data['document_basis'] ?? '', $data['registration_date'] ?? '', $data['okpo'] ?? '', $data['okfs'] ?? '', $data['status'] ?? 'Активен', $data['password'], ($data['user_type'] ?? '') === 'Администратор' ? 1 : 0]);
            $imported++;
        }
        logAdminAction($adminEmail, 'IMPORT_CSV', "Импортировано: $imported, пропущено: $skipped, ошибок: " . count($errors));
        jsonResponse(['success' => true, 'imported' => $imported, 'skipped' => $skipped, 'errors' => $errors, 'message' => "Импорт завершен. Импортировано: $imported, пропущено: $skipped, ошибок: " . count($errors)]);
        break;

    case 'getAllOrders':
        $db = getDB();
        $status = $_GET['status'] ?? '';
        $sql = 'SELECT * FROM orders' . ($status ? ' WHERE status = ?' : '') . ' ORDER BY id DESC';
        $stmt = $db->prepare($sql);
        if ($status) $stmt->execute([$status]); else $stmt->execute();
        jsonResponse(['success' => true, 'orders' => $stmt->fetchAll(), 'count' => $stmt->rowCount()]);
        break;

    case 'updateOrderStatus':
        $db = getDB();
        $stmt = $db->prepare('UPDATE orders SET status = ?, executor_id = ? WHERE order_id = ?');
        $stmt->execute([$input['newStatus'], $input['executorId'] ?? '', $input['orderId']]);
        logAdminAction($input['adminEmail'] ?? 'system', 'UPDATE_ORDER', 'Order: ' . $input['orderId'] . ' -> ' . $input['newStatus']);
        jsonResponse(['success' => true, 'message' => 'Статус заказа обновлен']);
        break;

    case 'deleteOrder':
        $db = getDB();
        $stmt = $db->prepare('DELETE FROM orders WHERE order_id = ?');
        $stmt->execute([$input['orderId']]);
        logAdminAction($input['adminEmail'] ?? 'system', 'DELETE_ORDER', 'Order: ' . $input['orderId']);
        jsonResponse(['success' => true, 'message' => 'Заказ удален']);
        break;

    case 'getAllFinance':
        $db = getDB();
        $stmt = $db->query('SELECT * FROM finance ORDER BY id DESC');
        $records = $stmt->fetchAll();
        $totalIncome = 0; $totalExpense = 0; $totalCommission = 0;
        foreach ($records as $row) { if ($row['type'] === 'Приход') $totalIncome += $row['amount']; if ($row['type'] === 'Расход') $totalExpense += $row['amount']; $totalCommission += $row['commission']; }
        jsonResponse(['success' => true, 'records' => $records, 'summary' => ['totalIncome' => $totalIncome, 'totalExpense' => $totalExpense, 'totalCommission' => $totalCommission, 'balance' => $totalIncome - $totalExpense], 'count' => count($records)]);
        break;

    case 'getAllContracts':
        $db = getDB();
        $stmt = $db->query('SELECT * FROM contracts ORDER BY id DESC');
        jsonResponse(['success' => true, 'contracts' => $stmt->fetchAll(), 'count' => $stmt->rowCount()]);
        break;

    case 'getAdminDashboard':
        $db = getDB();
        $stats = [
            'totalUsers' => $db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'customers' => $db->query('SELECT COUNT(*) FROM users WHERE user_type = "Заказчик"')->fetchColumn(),
            'executors' => $db->query('SELECT COUNT(*) FROM users WHERE user_type = "Исполнитель"')->fetchColumn(),
            'selfEmployed' => $db->query('SELECT COUNT(*) FROM users WHERE user_type = "Самозанятый"')->fetchColumn(),
            'individuals' => $db->query('SELECT COUNT(*) FROM users WHERE user_type = "Физлицо"')->fetchColumn(),
            'ip' => $db->query('SELECT COUNT(*) FROM users WHERE user_type = "ИП"')->fetchColumn(),
            'totalOrders' => $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
            'openOrders' => $db->query('SELECT COUNT(*) FROM orders WHERE status = "Открыт"')->fetchColumn(),
            'inProgress' => $db->query('SELECT COUNT(*) FROM orders WHERE status = "В работе"')->fetchColumn(),
            'completedOrders' => $db->query('SELECT COUNT(*) FROM orders WHERE status = "Завершён"')->fetchColumn(),
            'totalContracts' => $db->query('SELECT COUNT(*) FROM contracts')->fetchColumn(),
            'activeContracts' => $db->query('SELECT COUNT(*) FROM contracts WHERE status = "Активен"')->fetchColumn(),
            'totalIncome' => $db->query('SELECT COALESCE(SUM(amount), 0) FROM finance WHERE type = "Приход"')->fetchColumn(),
            'totalCommission' => $db->query('SELECT COALESCE(SUM(commission), 0) FROM finance')->fetchColumn(),
            'pendingUsers' => $db->query('SELECT COUNT(*) FROM users WHERE status = "На проверке"')->fetchColumn()
        ];
        jsonResponse(['success' => true, 'stats' => $stats]);
        break;

    case 'getAdminLogs':
        $db = getDB();
        $limit = intval($_GET['limit'] ?? 100);
        $stmt = $db->prepare("SELECT * FROM admin_logs ORDER BY id DESC LIMIT $limit");
        $stmt->execute();
        jsonResponse(['success' => true, 'logs' => $stmt->fetchAll(), 'count' => $stmt->rowCount()]);
        break;

    case 'getSettings':
        $db = getDB();
        $stmt = $db->query('SELECT * FROM settings');
        $settings = [];
        while ($row = $stmt->fetch()) { $settings[$row['key']] = $row['value']; }
        jsonResponse(['success' => true, 'settings' => $settings]);
        break;

    case 'updateSetting':
        $db = getDB();
        $stmt = $db->prepare('INSERT INTO settings (key, value, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = ?, updated_at = ?');
        $stmt->execute([$input['key'], $input['value'], date('d.m.Y H:i'), $input['value'], date('d.m.Y H:i')]);
        logAdminAction($input['adminEmail'] ?? 'system', 'UPDATE_SETTING', $input['key'] . ' = ' . $input['value']);
        jsonResponse(['success' => true, 'message' => 'Настройка обновлена']);
        break;

    case 'registerUser':
        $db = getDB();
        $stmt = $db->prepare('INSERT INTO users (user_id, reg_date, user_type, company_name, contact_name, phone, email, inn, sro_number, specializations, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $userId = generateId('USR');
        $stmt->execute([$userId, date('d.m.Y H:i'), $input['userType'], $input['companyName'], $input['contactName'], $input['phone'], $input['email'], $input['inn'] ?? '', $input['sroNumber'] ?? '', $input['specializations'] ?? '', $input['password']]);
        jsonResponse(['success' => true, 'userId' => $userId, 'message' => 'Пользователь зарегистрирован']);
        break;

    case 'loginUser':
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND password = ?');
        $stmt->execute([$input['email'], $input['password']]);
        $user = $stmt->fetch();
        if ($user) {
            jsonResponse(['success' => true, 'userId' => $user['user_id'], 'userType' => $user['user_type'], 'companyName' => $user['company_name'], 'contactName' => $user['contact_name'], 'specializations' => $user['specializations'], 'rating' => $user['rating'], 'status' => $user['status']]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Неверный email или пароль']);
        }
        break;

    case 'getUser':
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE user_id = ?');
        $stmt->execute([$_GET['userId']]);
        $user = $stmt->fetch();
        if ($user) { unset($user['password']); jsonResponse(['success' => true, 'user' => $user]); }
        else { jsonResponse(['error' => 'User not found']); }
        break;

    case 'getUsers':
        $db = getDB();
        $type = $_GET['type'] ?? '';
        $sql = 'SELECT * FROM users' . ($type ? ' WHERE user_type = ?' : '') . ' ORDER BY id DESC';
        $stmt = $db->prepare($sql);
        if ($type) $stmt->execute([$type]); else $stmt->execute();
        $users = $stmt->fetchAll();
        foreach ($users as &$u) { unset($u['password']); }
        jsonResponse(['success' => true, 'users' => $users, 'count' => count($users)]);
        break;

    case 'createOrder':
        $db = getDB();
        $orderId = generateId('ЗАК');
        $stmt = $db->prepare('INSERT INTO orders (order_id, date, customer_id, title, object_type, rd_section, description, budget, deadline_days, region, drive_folder) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$orderId, date('d.m.Y H:i'), $input['customerId'], $input['title'], $input['objectType'], $input['rdSection'], $input['description'] ?? '', floatval($input['budget']), intval($input['deadlineDays']), $input['region'], $input['driveFolder'] ?? '']);
        jsonResponse(['success' => true, 'orderId' => $orderId, 'message' => 'Заказ создан']);
        break;

    case 'getOrders':
        $db = getDB();
        $conditions = []; $params = [];
        if (!empty($_GET['status'])) { $conditions[] = 'status = ?'; $params[] = $_GET['status']; }
        if (!empty($_GET['type'])) { $conditions[] = 'object_type = ?'; $params[] = $_GET['type']; }
        if (!empty($_GET['section'])) { $conditions[] = 'rd_section = ?'; $params[] = $_GET['section']; }
        $sql = 'SELECT * FROM orders' . (count($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '') . ' ORDER BY id DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['success' => true, 'orders' => $stmt->fetchAll(), 'count' => $stmt->rowCount()]);
        break;

    case 'getOrder':
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM orders WHERE order_id = ?');
        $stmt->execute([$_GET['orderId']]);
        $order = $stmt->fetch();
        if ($order) { jsonResponse(['success' => true, 'order' => $order]); }
        else { jsonResponse(['error' => 'Order not found']); }
        break;

    case 'addFinanceRecord':
        $db = getDB();
        $amount = floatval($input['amount']);
        $commission = round($amount * COMMISSION_RATE, 2);
        $netAmount = $amount - $commission;
        $recordId = generateId('ФИН');
        $stmt = $db->prepare('INSERT INTO finance (record_id, date, type, order_id, user_id, amount, commission, net_amount, purpose, method, document, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$recordId, date('d.m.Y H:i'), $input['type'], $input['orderId'] ?? '', $input['userId'] ?? '', $amount, $commission, $netAmount, $input['purpose'] ?? '', $input['method'] ?? 'Банковский перевод', $input['document'] ?? '', $input['status'] ?? 'Выполнено']);
        jsonResponse(['success' => true, 'recordId' => $recordId, 'amount' => $amount, 'commission' => $commission, 'netAmount' => $netAmount, 'message' => 'Финансовая операция записана']);
        break;

    case 'getFinanceReport':
        $db = getDB();
        $dateFrom = $_GET['dateFrom'] ?? ''; $dateTo = $_GET['dateTo'] ?? '';
        $sql = 'SELECT * FROM finance WHERE 1=1'; $params = [];
        if ($dateFrom) { $sql .= ' AND date >= ?'; $params[] = $dateFrom; }
        if ($dateTo) { $sql .= ' AND date <= ?'; $params[] = $dateTo; }
        $sql .= ' ORDER BY id DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $records = []; $totalIncome = 0; $totalExpense = 0; $totalCommission = 0;
        while ($row = $stmt->fetch()) { $records[] = $row; if ($row['type'] === 'Приход') $totalIncome += $row['amount']; if ($row['type'] === 'Расход') $totalExpense += $row['amount']; $totalCommission += $row['commission']; }
        jsonResponse(['success' => true, 'records' => $records, 'summary' => ['totalIncome' => $totalIncome, 'totalExpense' => $totalExpense, 'totalCommission' => $totalCommission, 'balance' => $totalIncome - $totalExpense], 'count' => count($records)]);
        break;

    case 'createResponse':
        $db = getDB();
        $responseId = generateId('ОТК');
        $stmt = $db->prepare('INSERT INTO responses (response_id, date, order_id, executor_id, price, deadline, comment, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$responseId, date('d.m.Y H:i'), $input['orderId'], $input['executorId'], floatval($input['price']), intval($input['deadline']), $input['comment'] ?? '', 'Новый']);
        jsonResponse(['success' => true, 'responseId' => $responseId]);
        break;

    case 'acceptResponse':
        $db = getDB();
        $stmt = $db->prepare('UPDATE responses SET status = "Одобрен" WHERE response_id = ?');
        $stmt->execute([$input['responseId']]);
        $stmt2 = $db->prepare('SELECT * FROM responses WHERE response_id = ?');
        $stmt2->execute([$input['responseId']]);
        $resp = $stmt2->fetch();
        if ($resp) {
            $stmt3 = $db->prepare('UPDATE orders SET status = "В работе", executor_id = ? WHERE order_id = ?');
            $stmt3->execute([$resp['executor_id'], $resp['order_id']]);
        }
        jsonResponse(['success' => true, 'message' => 'Исполнитель назначен']);
        break;

    case 'getStats':
        $db = getDB();
        $usersCount = $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $customersCount = $db->query('SELECT COUNT(*) FROM users WHERE user_type = "Заказчик"')->fetchColumn();
        $executorsCount = $db->query('SELECT COUNT(*) FROM users WHERE user_type = "Исполнитель"')->fetchColumn();
        $ordersCount = $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $openOrders = $db->query('SELECT COUNT(*) FROM orders WHERE status = "Открыт"')->fetchColumn();
        $inProgress = $db->query('SELECT COUNT(*) FROM orders WHERE status = "В работе"')->fetchColumn();
        $completed = $db->query('SELECT COUNT(*) FROM orders WHERE status = "Завершён"')->fetchColumn();
        $totalCommission = $db->query('SELECT COALESCE(SUM(commission), 0) FROM finance')->fetchColumn();
        jsonResponse(['success' => true, 'stats' => ['totalUsers' => (int)$usersCount, 'customers' => (int)$customersCount, 'executors' => (int)$executorsCount, 'totalOrders' => (int)$ordersCount, 'openOrders' => (int)$openOrders, 'inProgress' => (int)$inProgress, 'completed' => (int)$completed, 'totalCommission' => (float)$totalCommission, 'commissionRate' => '5%']]);
        break;

    case 'saveContract':
        $db = getDB();
        $stmt = $db->prepare('INSERT INTO contracts (contract_id, order_id, customer_id, executor_id, contract_data, status, created_at, signed_customer_at, signed_executor_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), contract_data = VALUES(contract_data), signed_customer_at = VALUES(signed_customer_at), signed_executor_at = VALUES(signed_executor_at)');
        $stmt->execute([$input['contractId'], $input['orderId'], $input['customerId'] ?? '', $input['executorId'] ?? '', json_encode($input['contractData'] ?? $input), $input['status'] ?? 'Черновик', date('d.m.Y H:i'), $input['signedCustomerAt'] ?? '', $input['signedExecutorAt'] ?? '']);
        jsonResponse(['success' => true, 'message' => 'Договор сохранен']);
        break;

    case 'getContract':
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM contracts WHERE contract_id = ? OR order_id = ?');
        $stmt->execute([$_GET['contractId'] ?? '', $_GET['orderId'] ?? '']);
        $contract = $stmt->fetch();
        if ($contract) { jsonResponse(['success' => true, 'contract' => $contract]); }
        else { jsonResponse(['error' => 'Contract not found']); }
        break;

    case 'getContracts':
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM contracts WHERE customer_id = ? OR executor_id = ? ORDER BY id DESC');
        $stmt->execute([$_GET['userId'] ?? '', $_GET['userId'] ?? '']);
        jsonResponse(['success' => true, 'contracts' => $stmt->fetchAll(), 'count' => $stmt->rowCount()]);
        break;

    case 'signContract':
        $db = getDB();
        $party = $input['party'];
        $field = $party === 'customer' ? 'signed_customer_at' : 'signed_executor_at';
        $stmt = $db->prepare("UPDATE contracts SET $field = ?, status = ? WHERE contract_id = ?");
        $stmt->execute([date('d.m.Y H:i'), $input['status'], $input['contractId']]);
        jsonResponse(['success' => true, 'message' => 'Подпись сохранена']);
        break;

    default:
        jsonResponse(['error' => 'Unknown action: ' . $action]);
}
