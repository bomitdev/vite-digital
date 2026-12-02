<?php
// backend/git_sync.php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/auth_utils.php'; // Ensure user is authenticated, though maybe optional for local use.
session_start();
@set_time_limit(300);

// Optionally protect this endpoint to authenticated users only:
// if (!isset($_SESSION['user_id'])) {
//     http_response_code(401);
//     echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
//     exit;
// }

// Receive JSON payload
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if (!isset($input['action'])) {
    echo json_encode(['status' => 'error', 'message' => 'No action specified.']);
    exit;
}

$action = $input['action'];
$projectRoot = realpath(__DIR__ . '/..'); // Go up one level to the git root

// Define Git executable path (for Windows XAMPP environments where git is not in PATH)
// Use forward slashes for PHP path resolution compatibility on Windows
$gitPath = '"C:/Program Files/Git/cmd/git.exe"';
// If using Linux/Mac, you can change this back to 'git' or '/usr/bin/git'

// Helper function to execute command and return output + exit code
function runGitCommand(string $command, string $cwd, ?int &$exitCode = null) {
    global $gitPath;
    // Replace the default "git " with our resolved path
    $command = preg_replace('/^git /', $gitPath . ' ', $command);
    
    // 2>&1 redirects stderr to stdout so we can capture error messages
    $fullCommand = "cd /d " . escapeshellarg($cwd) . " && " . $command . " 2>&1";
    $lines = [];
    $code = 0;
    exec($fullCommand, $lines, $code);
    $exitCode = $code;
    return implode("\n", $lines);
}

function resolveNpmCommand(): string {
    $candidates = [
        'C:/Program Files/nodejs/npm.cmd',
        'C:/Program Files (x86)/nodejs/npm.cmd',
    ];
    foreach ($candidates as $path) {
        if (file_exists($path)) {
            return '"' . $path . '"';
        }
    }
    return 'npm';
}

$response = [
    'status' => 'success',
    'action' => $action,
    'logs' => ''
];

// Fix for "dubious ownership" error when running as NT AUTHORITY/SYSTEM
// Replace backslashes with forward slashes for Git config
$safePath = str_replace('\\', '/', $projectRoot);
runGitCommand("git config --global --add safe.directory " . escapeshellarg($safePath), $projectRoot);

// Set Git identity for the SYSTEM user so commits don't fail
runGitCommand("git config user.name \"System Web UI\"", $projectRoot);
runGitCommand("git config user.email \"system@vite-digital.local\"", $projectRoot);

if ($action === 'push') {
    $folders = isset($input['folders']) && is_array($input['folders']) ? $input['folders'] : [];
    
    if (empty($folders)) {
        echo json_encode(['status' => 'error', 'message' => 'No folders selected for push.']);
        exit;
    }

    $logOutput = "--- Starting Git Push ---\n";
    
    // 1. Add specific folders
    $addCommand = "git add";
    foreach ($folders as $folder) {
        // Simple security check to prevent command injection
        if (preg_match('/^[a-zA-Z0-9_\-\.\/]+$/', $folder)) {
            $addCommand .= " " . escapeshellarg($folder);
        }
    }
    
    $logOutput .= "> " . $addCommand . "\n";
    $logOutput .= runGitCommand($addCommand, $projectRoot) . "\n";
    
    // 2. Commit
    $commitMsg = "Update from Web UI: " . implode(", ", $folders) . " at " . date('Y-m-d H:i:s');
    $commitCommand = "git commit -m " . escapeshellarg($commitMsg);
    
    $logOutput .= "> " . $commitCommand . "\n";
    $logOutput .= runGitCommand($commitCommand, $projectRoot) . "\n";
    
    // 3. Push
    $pushCommand = "git push origin main"; // Assuming branch is main
    $logOutput .= "> " . $pushCommand . "\n";
    $pushCode = 0;
    $pushResult = runGitCommand($pushCommand, $projectRoot, $pushCode);
    $logOutput .= $pushResult . "\n";
    
    $response['logs'] = $logOutput;
    if ($pushCode !== 0) {
        $response['status'] = 'error';
        $response['message'] = 'Git push failed. Check logs for details.';
    }

} else if ($action === 'pull') {
    $folders = isset($input['folders']) && is_array($input['folders']) ? $input['folders'] : [];
    
    if (empty($folders)) {
        echo json_encode(['status' => 'error', 'message' => 'No folders selected for pull.']);
        exit;
    }

    $logOutput = "--- Starting Git Pull (Restore) ---\n";
    $pkgHashBefore = file_exists($projectRoot . '/package.json') ? md5_file($projectRoot . '/package.json') : '';
    $lockHashBefore = file_exists($projectRoot . '/package-lock.json') ? md5_file($projectRoot . '/package-lock.json') : '';
    
    // 1. Fetch latest from origin
    $fetchCommand = "git fetch origin";
    $logOutput .= "> " . $fetchCommand . "\n";
    $fetchCode = 0;
    $logOutput .= runGitCommand($fetchCommand, $projectRoot, $fetchCode) . "\n";

    if ($fetchCode !== 0) {
        $response['status'] = 'error';
        $response['message'] = 'Git fetch failed. Check network or remote repository.';
        $response['logs'] = $logOutput;
        echo json_encode($response);
        exit;
    }

    // Filter to paths that actually exist on origin/main so one missing path never aborts checkout
    $treeOutput = runGitCommand("git ls-tree --name-only origin/main", $projectRoot);
    $remoteEntries = array_flip(array_filter(array_map('trim', explode("\n", $treeOutput))));
    $validFolders = [];
    foreach ($folders as $folder) {
        if (preg_match('/^[a-zA-Z0-9_\-\.\/]+$/', $folder)) {
            $topLevel = explode('/', $folder)[0];
            if (isset($remoteEntries[$topLevel])) {
                $validFolders[] = $folder;
            }
        }
    }

    if (empty($validFolders)) {
        $response['status'] = 'error';
        $response['message'] = 'No matching paths found on origin/main.';
        $response['logs'] = $logOutput;
        echo json_encode($response);
        exit;
    }
    
    // 2. Checkout specific folders to match origin/main (Overwrite local)
    $checkoutCommand = "git checkout origin/main --";
    foreach ($validFolders as $folder) {
        $checkoutCommand .= " " . escapeshellarg($folder);
    }
    
    $logOutput .= "> " . $checkoutCommand . "\n";
    $checkoutCode = 0;
    $logOutput .= runGitCommand($checkoutCommand, $projectRoot, $checkoutCode) . "\n";

    if ($checkoutCode !== 0) {
        $response['status'] = 'error';
        $response['message'] = 'Git checkout failed. Check logs for details.';
        $response['logs'] = $logOutput;
        echo json_encode($response);
        exit;
    }

    // 3. Auto-install npm dependencies if package.json / package-lock.json changed or node_modules is missing
    $pkgHashAfter = file_exists($projectRoot . '/package.json') ? md5_file($projectRoot . '/package.json') : '';
    $lockHashAfter = file_exists($projectRoot . '/package-lock.json') ? md5_file($projectRoot . '/package-lock.json') : '';
    $pkgChanged = ($pkgHashBefore !== $pkgHashAfter) || ($lockHashBefore !== $lockHashAfter) || !is_dir($projectRoot . '/node_modules');

    $npmCmd = resolveNpmCommand();
    if ($pkgChanged) {
        $npmInstallCmd = $npmCmd . " install --no-audit --no-fund";
        $logOutput .= "\n--- Detected package changes: running npm install ---\n> " . $npmInstallCmd . "\n";
        $npmCode = 0;
        $logOutput .= runGitCommand($npmInstallCmd, $projectRoot, $npmCode) . "\n";
        if ($npmCode !== 0) {
            $response['status'] = 'error';
            $response['message'] = 'Pull succeeded, but npm install failed.';
        }
    }

    // 4. Rebuild dist/ automatically if dist/ already exists on this machine and frontend files were pulled
    $frontendTouched = count(array_intersect($validFolders, ['src', 'index.html', 'package.json', 'package-lock.json', 'vite.config.js', 'public'])) > 0;
    if ($response['status'] === 'success' && is_dir($projectRoot . '/dist') && $frontendTouched) {
        $buildCmd = $npmCmd . " run build";
        $logOutput .= "\n--- Detected dist/ folder: rebuilding frontend ---\n> " . $buildCmd . "\n";
        $buildCode = 0;
        $logOutput .= runGitCommand($buildCmd, $projectRoot, $buildCode) . "\n";
        if ($buildCode !== 0) {
            $response['status'] = 'error';
            $response['message'] = 'Pull succeeded, but npm run build failed.';
        }
    }
    
    $response['logs'] = $logOutput;

} else if ($action === 'status') {
    $logOutput = "--- Starting Git Status ---\n";
    
    $statusCommand = "git status";
    $logOutput .= "> " . $statusCommand . "\n";
    
    $statusResult = runGitCommand($statusCommand, $projectRoot);
    $logOutput .= $statusResult . "\n";
    
    $response['logs'] = $logOutput;

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
    exit;
}

echo json_encode($response);
