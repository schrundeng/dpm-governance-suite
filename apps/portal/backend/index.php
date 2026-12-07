<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config.php';

// Helper: send JSON responses
function sendJson($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Helper: format database timestamp to ISO 8601 UTC with microseconds and timezone
function formatIsoTimestamp($dbTimestamp) {
    $dt = new DateTime($dbTimestamp, new DateTimeZone('Asia/Jakarta'));
    return $dt->format('Y-m-d\TH:i:s.uP');
}

// Helper: generate UUID v4
function generateUuid() {
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

// CORS Headers Injection
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
$allowedOrigins = explode(',', CORS_ORIGINS);
$corsOrigin = '*';
if (CORS_ORIGINS === '*') {
    $corsOrigin = '*';
} elseif (in_array($origin, $allowedOrigins)) {
    $corsOrigin = $origin;
}

header("Access-Control-Allow-Origin: $corsOrigin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Parse request path
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$parsedUrl = parse_url($requestUri);
$path = rtrim($parsedUrl['path'], '/');
if (empty($path)) {
    $path = '/';
}

// API Routes
if (strpos($path, '/api') === 0) {
    if ($path === '/api') {
        sendJson(["message" => "DPM UB 2026 — Parlemen Pilar Karsa API"]);
    }

    // POST /api/status
    if ($path === '/api/status' && $requestMethod === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['client_name'])) {
            sendJson(["detail" => "Missing field: client_name"], 422);
        }

        $id = generateUuid();
        $clientName = trim($data['client_name']);
        $timestamp = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s.u');

        $stmt = $pdo->prepare("INSERT INTO status_checks (id, client_name, timestamp) VALUES (?, ?, ?)");
        $stmt->execute([$id, $clientName, $timestamp]);

        sendJson([
            "id" => $id,
            "client_name" => $clientName,
            "timestamp" => formatIsoTimestamp($timestamp)
        ]);
    }

    // GET /api/status
    if ($path === '/api/status' && $requestMethod === 'GET') {
        $stmt = $pdo->query("SELECT * FROM status_checks ORDER BY timestamp DESC LIMIT 100");
        $rows = $stmt->fetchAll();
        
        $results = [];
        foreach ($rows as $row) {
            $results[] = [
                "id" => $row['id'],
                "client_name" => $row['client_name'],
                "timestamp" => formatIsoTimestamp($row['timestamp'])
            ];
        }
        sendJson($results);
    }

    // POST /api/aspirasi
    if ($path === '/api/aspirasi' && $requestMethod === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            sendJson(["detail" => "Invalid JSON body"], 422);
        }

        $requiredFields = ['nama', 'nim', 'fakultas', 'kategori', 'judul', 'isi'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                sendJson(["detail" => "Missing field: $field"], 422);
            }
        }

        $nama = trim($data['nama'] ?? '');
        $nim = trim($data['nim'] ?? '');
        $fakultas = trim($data['fakultas'] ?? '');
        $kategori = trim($data['kategori'] ?? '');
        $judul = trim($data['judul'] ?? '');
        $isi = trim($data['isi'] ?? '');

        if (strlen($nama) < 2 || strlen($nama) > 120) {
            sendJson(["detail" => "nama must be between 2 and 120 characters"], 422);
        }
        if (strlen($nim) < 3 || strlen($nim) > 30) {
            sendJson(["detail" => "nim must be between 3 and 30 characters"], 422);
        }
        if (strlen($fakultas) < 2 || strlen($fakultas) > 120) {
            sendJson(["detail" => "fakultas must be between 2 and 120 characters"], 422);
        }
        $allowedKategori = ["Akademik", "Fasilitas", "Kebijakan", "Kesejahteraan", "Lainnya"];
        if (!in_array($kategori, $allowedKategori)) {
            sendJson(["detail" => "kategori must be one of: " . implode(', ', $allowedKategori)], 422);
        }
        if (strlen($judul) < 3 || strlen($judul) > 160) {
            sendJson(["detail" => "judul must be between 3 and 160 characters"], 422);
        }
        if (strlen($isi) < 10 || strlen($isi) > 4000) {
            sendJson(["detail" => "isi must be between 10 and 4000 characters"], 422);
        }

        $id = generateUuid();
        $status = "pending";
        $createdAt = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s.u');

        $stmt = $pdo->prepare("INSERT INTO aspirasi (id, nama, nim, fakultas, kategori, judul, isi, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $nama, $nim, $fakultas, $kategori, $judul, $isi, $status, $createdAt]);

        sendJson([
            "id" => $id,
            "nama" => $nama,
            "nim" => $nim,
            "fakultas" => $fakultas,
            "kategori" => $kategori,
            "judul" => $judul,
            "isi" => $isi,
            "status" => $status,
            "created_at" => formatIsoTimestamp($createdAt)
        ], 201);
    }

    // GET /api/aspirasi
    if ($path === '/api/aspirasi' && $requestMethod === 'GET') {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

        if ($limit < 1 || $limit > 500) {
            sendJson(["detail" => "limit must be between 1 and 500"], 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM aspirasi ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $results = [];
        foreach ($rows as $row) {
            $results[] = [
                "id" => $row['id'],
                "nama" => $row['nama'],
                "nim" => $row['nim'],
                "fakultas" => $row['fakultas'],
                "kategori" => $row['kategori'],
                "judul" => $row['judul'],
                "isi" => $row['isi'],
                "status" => $row['status'],
                "created_at" => formatIsoTimestamp($row['created_at'])
            ];
        }
        sendJson($results);
    }

    // GET /api/aspirasi/stats
    if ($path === '/api/aspirasi/stats' && $requestMethod === 'GET') {
        $stmtTotal = $pdo->query("SELECT COUNT(*) FROM aspirasi");
        $total = (int)$stmtTotal->fetchColumn();

        $stmtPending = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'pending'");
        $pending = (int)$stmtPending->fetchColumn();

        $stmtDiproses = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'diproses'");
        $diproses = (int)$stmtDiproses->fetchColumn();

        $stmtSelesai = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'selesai'");
        $selesai = (int)$stmtSelesai->fetchColumn();

        sendJson([
            "total" => $total,
            "pending" => $pending,
            "diproses" => $diproses,
            "selesai" => $selesai
        ]);
    }

    // Helper: enforce admin session for /api/admin/* endpoints
    $requireAdminApiAuth = function () {
        if (!isset($_SESSION['admin_user'])) {
            sendJson(["detail" => "Authentication required"], 401);
        }
    };

    // Helper: build shared WHERE clause & bindings for admin aspirasi queries
    $buildAspirasiFilter = function () {
        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $kategori = trim($_GET['kategori'] ?? '');
        $fakultas = trim($_GET['fakultas'] ?? '');

        $where = "WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $where .= " AND (nama LIKE ? OR nim LIKE ? OR judul LIKE ? OR isi LIKE ? OR fakultas LIKE ?)";
            $like = "%$search%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($status !== '') {
            $where .= " AND status = ?";
            $params[] = $status;
        }
        if ($kategori !== '') {
            $where .= " AND kategori = ?";
            $params[] = $kategori;
        }
        if ($fakultas !== '') {
            $where .= " AND fakultas = ?";
            $params[] = $fakultas;
        }

        return [$where, $params];
    };

    // GET /api/auth/me
    if ($path === '/api/auth/me' && $requestMethod === 'GET') {
        if (!isset($_SESSION['admin_user'])) {
            sendJson(["authenticated" => false], 401);
        }
        sendJson([
            "authenticated" => true,
            "username" => $_SESSION['admin_user']
        ]);
    }

    // POST /api/auth/login
    if ($path === '/api/auth/login' && $requestMethod === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');

        if ($username === '' || $password === '') {
            sendJson(["detail" => "Username dan password wajib diisi."], 422);
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin_user'] = $user['username'];
            sendJson([
                "authenticated" => true,
                "username" => $user['username']
            ]);
        }

        sendJson(["detail" => "Username atau password salah."], 401);
    }

    // POST /api/auth/logout
    if ($path === '/api/auth/logout' && $requestMethod === 'POST') {
        unset($_SESSION['admin_user']);
        session_destroy();
        sendJson(["ok" => true]);
    }

    // GET /api/admin/aspirasi/analytics
    if ($path === '/api/admin/aspirasi/analytics' && $requestMethod === 'GET') {
        $requireAdminApiAuth();

        $summaryRow = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
            FROM aspirasi
        ")->fetch();

        $kategoriRows = $pdo->query("
            SELECT
                kategori,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
            FROM aspirasi
            GROUP BY kategori
            ORDER BY total DESC
        ")->fetchAll();

        $fakultasRows = $pdo->query("
            SELECT
                fakultas,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
            FROM aspirasi
            GROUP BY fakultas
            ORDER BY total DESC, fakultas ASC
        ")->fetchAll();

        $trendRows = $pdo->query("
            SELECT DATE(created_at) AS tanggal, COUNT(*) AS total
            FROM aspirasi
            GROUP BY DATE(created_at)
            ORDER BY tanggal DESC
            LIMIT 14
        ")->fetchAll();

        sendJson([
            "summary" => [
                "total" => (int)($summaryRow['total'] ?? 0),
                "pending" => (int)($summaryRow['pending'] ?? 0),
                "diproses" => (int)($summaryRow['diproses'] ?? 0),
                "selesai" => (int)($summaryRow['selesai'] ?? 0)
            ],
            "by_kategori" => array_map(function ($row) {
                return [
                    "kategori" => $row['kategori'],
                    "total" => (int)$row['total'],
                    "pending" => (int)$row['pending'],
                    "diproses" => (int)$row['diproses'],
                    "selesai" => (int)$row['selesai']
                ];
            }, $kategoriRows),
            "by_fakultas" => array_map(function ($row) {
                return [
                    "fakultas" => $row['fakultas'],
                    "total" => (int)$row['total'],
                    "pending" => (int)$row['pending'],
                    "diproses" => (int)$row['diproses'],
                    "selesai" => (int)$row['selesai']
                ];
            }, $fakultasRows),
            "recent_trend" => array_reverse(array_map(function ($row) {
                return [
                    "tanggal" => $row['tanggal'],
                    "total" => (int)$row['total']
                ];
            }, $trendRows))
        ]);
    }

    // GET /api/admin/aspirasi/export
    if ($path === '/api/admin/aspirasi/export' && $requestMethod === 'GET') {
        $requireAdminApiAuth();
        [$where, $params] = $buildAspirasiFilter();

        $stmt = $pdo->prepare("SELECT id, nama, nim, fakultas, kategori, judul, isi, status, created_at FROM aspirasi $where ORDER BY created_at DESC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="aspirasi-tickets-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
        fputcsv($out, ['ID', 'Nama', 'NIM', 'Fakultas', 'Kategori', 'Judul', 'Isi', 'Status', 'Waktu Dikirim']);
        foreach ($rows as $row) {
            fputcsv($out, [
                $row['id'],
                $row['nama'],
                $row['nim'],
                $row['fakultas'],
                $row['kategori'],
                $row['judul'],
                $row['isi'],
                $row['status'],
                $row['created_at']
            ]);
        }
        fclose($out);
        exit;
    }

    // GET /api/admin/aspirasi
    if ($path === '/api/admin/aspirasi' && $requestMethod === 'GET') {
        $requireAdminApiAuth();
        [$where, $params] = $buildAspirasiFilter();

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $sortMap = [
            'terbaru' => 'created_at DESC',
            'terlama' => 'created_at ASC',
            'nama_asc' => 'nama ASC',
            'nama_desc' => 'nama DESC',
            'kategori' => 'kategori ASC, created_at DESC'
        ];
        $sortKey = $_GET['sort'] ?? 'terbaru';
        $orderBy = $sortMap[$sortKey] ?? $sortMap['terbaru'];

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM aspirasi $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT * FROM aspirasi $where ORDER BY $orderBy LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $items = array_map(function ($row) {
            return [
                "id" => $row['id'],
                "nama" => $row['nama'],
                "nim" => $row['nim'],
                "fakultas" => $row['fakultas'],
                "kategori" => $row['kategori'],
                "judul" => $row['judul'],
                "isi" => $row['isi'],
                "status" => $row['status'],
                "created_at" => formatIsoTimestamp($row['created_at'])
            ];
        }, $rows);

        sendJson([
            "items" => $items,
            "total" => $total,
            "page" => $page,
            "limit" => $limit,
            "total_pages" => max(1, (int)ceil($total / $limit))
        ]);
    }

    // PUT/POST /api/admin/aspirasi/status
    if ($path === '/api/admin/aspirasi/status' && ($requestMethod === 'PUT' || $requestMethod === 'POST')) {
        $requireAdminApiAuth();
        $data = json_decode(file_get_contents('php://input'), true);
        $id = trim($data['id'] ?? '');
        $status = trim($data['status'] ?? '');
        $allowedStatus = ['pending', 'diproses', 'selesai'];

        if ($id === '' || !in_array($status, $allowedStatus)) {
            sendJson(["detail" => "Invalid id or status"], 422);
        }

        $stmt = $pdo->prepare("UPDATE aspirasi SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare("SELECT id FROM aspirasi WHERE id = ?");
            $check->execute([$id]);
            if (!$check->fetch()) {
                sendJson(["detail" => "Ticket not found"], 404);
            }
        }

        sendJson(["ok" => true, "id" => $id, "status" => $status]);
    }

    // DELETE /api/admin/aspirasi
    if ($path === '/api/admin/aspirasi' && $requestMethod === 'DELETE') {
        $requireAdminApiAuth();
        $data = json_decode(file_get_contents('php://input'), true);
        $id = trim($data['id'] ?? ($_GET['id'] ?? ''));

        if ($id === '') {
            sendJson(["detail" => "Missing ticket id"], 422);
        }

        $stmt = $pdo->prepare("DELETE FROM aspirasi WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            sendJson(["detail" => "Ticket not found"], 404);
        }

        sendJson(["ok" => true, "id" => $id]);
    }

    // If no API endpoint matched
    sendJson(["detail" => "Endpoint not found"], 404);
}

// Web routes (Admin portal)
if ($path === '/admin/login') {
    if (isset($_SESSION['admin_user'])) {
        header('Location: /admin/dashboard');
        exit;
    }

    if ($requestMethod === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin_user'] = $user['username'];
            header('Location: /admin/dashboard');
            exit;
        } else {
            $_SESSION['login_error'] = "Username atau password salah.";
            header('Location: /admin/login');
            exit;
        }
    }

    require_once __DIR__ . '/views/login.php';
    exit;
}

if ($path === '/admin/dashboard') {
    if (!isset($_SESSION['admin_user'])) {
        header('Location: /admin/login');
        exit;
    }

    // Load statistics for dashboard view
    $stmtTotal = $pdo->query("SELECT COUNT(*) FROM aspirasi");
    $totalCount = (int)$stmtTotal->fetchColumn();

    $stmtPending = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'pending'");
    $pendingCount = (int)$stmtPending->fetchColumn();

    $stmtDiproses = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'diproses'");
    $diprosesCount = (int)$stmtDiproses->fetchColumn();

    $stmtSelesai = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'selesai'");
    $selesaiCount = (int)$stmtSelesai->fetchColumn();

    // Filters and Search
    $search = trim($_GET['search'] ?? '');
    $statusFilter = trim($_GET['status'] ?? '');
    $kategoriFilter = trim($_GET['kategori'] ?? '');

    $query = "SELECT * FROM aspirasi WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $query .= " AND (nama LIKE ? OR nim LIKE ? OR judul LIKE ? OR isi LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if ($statusFilter !== '') {
        $query .= " AND status = ?";
        $params[] = $statusFilter;
    }

    if ($kategoriFilter !== '') {
        $query .= " AND kategori = ?";
        $params[] = $kategoriFilter;
    }

    $query .= " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $aspirasiList = $stmt->fetchAll();

    require_once __DIR__ . '/views/dashboard.php';
    exit;
}

if ($path === '/admin/aspirasi/update-status' && $requestMethod === 'POST') {
    if (!isset($_SESSION['admin_user'])) {
        http_response_code(403);
        echo "Access denied";
        exit;
    }

    $id = $_POST['id'] ?? '';
    $status = $_POST['status'] ?? '';
    $allowedStatus = ['pending', 'diproses', 'selesai'];

    if (!empty($id) && in_array($status, $allowedStatus)) {
        $stmt = $pdo->prepare("UPDATE aspirasi SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }

    header('Location: /admin/dashboard');
    exit;
}

if ($path === '/admin/logout') {
    unset($_SESSION['admin_user']);
    session_destroy();
    header('Location: /admin/login');
    exit;
}

// Fallback to 404
http_response_code(404);
echo "Page not found";
exit;
