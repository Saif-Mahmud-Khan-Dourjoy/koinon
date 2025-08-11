<?php


if (!defined('koinon_cms')) {
    die("no access");
}

$db = new mysqli_ext();
$db->set_charset("utf8mb4");
global $db;

class mysqli_ext extends mysqli
{
    public $sql_queries;
    /* connect and set utf8 as default charset */
    public function __construct()
    {
        parent::__construct(SQL_HOST, SQL_USER, SQL_PWD, SQL_DB);
        if ($this->connect_error) {
            trigger_error("db-connect-error");
        }
    }

    private function traceDbOperation($query, $callback)
    {
        if (class_exists('SentryPerformance')) {
            return SentryPerformance::traceQuery($query, $callback);
        } else {
            return $callback();
        }
    }
    /* exit on error for common queries */
    #[\Override]
    public function query($query, $result_mode = MYSQLI_STORE_RESULT): mysqli_result|bool
    {
        $this->sql_queries .= $query.'<br />';

        return $this->traceDbOperation($query, function () use ($query, $result_mode) {
            if (!($result = parent::query($query, $result_mode))) {
                trigger_error($this->error);
            }
            return $result;
        });
    }
    /* exit if preparation of statement fails */
    #[\Override]
    public function prepare($query): false|mysqli_stmt
    {
        $this->sql_queries .= $query.'<br />';

        return $this->traceDbOperation($query, function () use ($query) {
            if (!($stmt = parent::prepare($query))) {
                trigger_error($this->error);
            }
            return $stmt;
        });
    }
}
