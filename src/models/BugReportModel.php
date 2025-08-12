<?php

class BugReportModel
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function getSupportEmail(): ?array
    {
        $support_email_req = getSchoolContactEmail('Support');
        return $support_email_req;
    }

    public function getNumTodayBugReport($date_today): ?int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM bugreport_logs WHERE date = ?");
        $stmt->bind_param("s", $date_today);
        $stmt->execute();

        return $stmt->get_result()->fetch_column();
    }

    public function addBugReport($err_text, $username, $date_today): void
    {
        $stmt = $this->db->prepare('INSERT INTO bugreport_logs(message, username, date) VALUES(?,?,?)');
        $stmt->bind_param('sss', $err_text, $username, $date_today);
        $stmt->execute();
        $stmt->close();
    }

}
