<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Database\DatabaseConnection;
use App\Infrastructure\MailerService;

$logDir = __DIR__ . '/../var/log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}
$logFile = $logDir . '/cron.log';

$pdo = DatabaseConnection::getConnection();
$mailer = new MailerService();

$pdo->beginTransaction();

try {
    $stmt = $pdo->query(
        'SELECT c.id, c.name, c.budget, COALESCE(SUM(p.salary), 0) AS total_salaries
         FROM clubs c
         LEFT JOIN players p ON p.club_id = c.id
         GROUP BY c.id, c.name, c.budget'
    );
    $clubs = $stmt->fetchAll();

    $update = $pdo->prepare('UPDATE clubs SET budget = budget - :salaries WHERE id = :id');
    $lines = [];

    foreach ($clubs as $club) {
        $salaries = (int) $club['total_salaries'];
        if ($salaries > 0) {
            $update->execute([
                'salaries' => $salaries,
                'id' => (int) $club['id'],
            ]);
            $lines[] = sprintf(
                '- %s: pobrano %d PLN (pozostało %d PLN)',
                $club['name'],
                $salaries,
                (int) $club['budget'] - $salaries
            );
        }
    }

    $pdo->commit();

    $report = "Raport CRON (rozliczenie pensji) - " . date('Y-m-d H:i:s') . "\n" . implode("\n", $lines) . "\n";
    file_put_contents($logFile, $report . "\n", FILE_APPEND);

    $mailer->send('admin@volleyball.pl', 'VolleyManager: Raport CRON (pensje)', $report);

    echo $report;
} catch (Throwable $e) {
    $pdo->rollBack();
    $errorMsg = '[' . date('Y-m-d H:i:s') . '] ERROR: ' . $e->getMessage() . "\n";
    file_put_contents($logFile, $errorMsg, FILE_APPEND);
    fwrite(STDERR, $errorMsg);
    exit(1);
}
