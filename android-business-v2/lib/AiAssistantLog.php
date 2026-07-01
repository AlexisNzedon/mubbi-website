<?php

/**
 * Daily log file for android-business-v2 AI assistant (Mubbi-Web/logs/ai_assistant_YYYY-MM-DD.log).
 */
class AiAssistantLog
{
    /** @var string|null */
    private static $logFile;

    public static function init(): void
    {
        $logsDir = dirname(__DIR__, 2) . '/logs';
        if (!is_dir($logsDir)) {
            @mkdir($logsDir, 0755, true);
        }
        self::$logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
        error_reporting(E_ALL);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        ini_set('error_log', self::$logFile);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function write(string $level, string $message, array $context = []): void
    {
        if (self::$logFile === null) {
            self::init();
        }
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = $context !== [] ? ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        $line = "[{$timestamp}] [{$level}] {$message}{$contextStr}" . PHP_EOL;
        @file_put_contents(self::$logFile, $line, FILE_APPEND | LOCK_EX);
    }

    public static function registerHandlers(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            $type = 'WARNING';
            if ($severity === E_ERROR || $severity === E_USER_ERROR) {
                $type = 'ERROR';
            }
            self::write($type, "PHP: {$message}", ['file' => $file, 'line' => $line]);
            return true;
        });

        set_exception_handler(static function (Throwable $e): void {
            self::write('EXCEPTION', $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'action' => $_POST['action'] ?? $_POST['type'] ?? '',
                'user_id' => $_POST['user_id'] ?? '',
            ]);
            if (!headers_sent()) {
                http_response_code(200);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'error' => true,
                'message' => 'AI assistant error. Please try again.',
                'code' => 'SERVER_ERROR',
            ]);
        });

        register_shutdown_function(static function (): void {
            $err = error_get_last();
            if ($err === null || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                return;
            }
            self::write('FATAL', $err['message'], ['file' => $err['file'], 'line' => $err['line']]);
            if (headers_sent()) {
                return;
            }
            http_response_code(200);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => true,
                'message' => 'AI assistant failed to start. Check logs/ai_assistant_' . date('Y-m-d') . '.log',
                'code' => 'INTERNAL',
            ]);
        });
    }
}
