<?php


// === Analysis-only stubs (NOT loaded in production) ===

// Your views return a form-like object with isFilled()
class PolyForm
{
    public function isFilled(): bool
    {
        return true;
    }
}

// Translation helper
function vars(string $key, ?string $predefined_lang = null): string
{
    return '';
}

// Redirect helper
function redirect(string $location): void {}

function addPaginationToTable(int $limit, string $query_data, string $url_lang, string $file_url, ?string $url_params = null, ?string $count_query = null) {}
function export_csv(string $filename, array $columns, $data, callable $mapper = null): void {}

/**
 * @return array{
 *   title?: string,
 *   lastname?: string,
 *   firstname?: string
 * }|null
 */
function get_tum_credentials(string $email): ?array {}

class MyMailer
{
    public static string $errorqueue = '';

    public function __construct(string $body, string $subject, string $to) {}

    public function sendMyMail(): bool
    {
        return true;
    }

    public static function simpleSendMail(string $body, string $subject, string $to): bool
    {
        return true;
    }
}