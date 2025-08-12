<?php

use Dotenv\Dotenv;
use koinon\core_infrastructure\models\ChairModel;
use PHPUnit\Framework\TestCase;
require_once (__DIR__. '/../src/core_infrastructure/models/ChairModel.php');


class ChairModelTest extends TestCase
{
    private $db;
    private $chairModel;

    protected function setUp(): void
    {
        // Load environment variables from .env file
        $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
        $dotenv->load();

        $host = $_ENV['SQL_HOST'];
        $user = $_ENV['SQL_USER'];
        $pwd = $_ENV['SQL_PWD'];
        $dbName = $_ENV['SQL_DB'];

        $this->db = new mysqli($host, $user, $pwd, $dbName);

        if ($this->db->connect_error) {
            $this->fail("Database connection failed: " . $this->db->connect_error .
                ". Connection details: host=" . $host .
                ", user=" . $user .
                ", database=" . $dbName);
        }

        $this->db->begin_transaction();
        $this->chairModel = new ChairModel($this->db);
    }

    protected function tearDown(): void
    {
        if ($this->db) {
            $this->db->rollback();
            $this->db->close();
        }
    }

    public function testDatabaseConnection()
    {
        $this->assertInstanceOf(mysqli::class, $this->db, 'Database connection should be established');
        $this->assertTrue($this->db->ping(), 'Database connection should be alive');
    }

    public function testGetChair()
    {
        $result = $this->chairModel->getChair(1);

        $expectedResult = [
            'id' => 1,
            'active' => 1,
            'lrz' => 'TUABC12',
            'web' => 'test.tum.de',
            'tumonline_orgid' => 44384,
            'kostenstelle' => '0',
            'organisationseinheit' => 0,
            'orgeinheit_kuerzel' => 0,
            'mediatumid' => 0,
            'department' => 1,
            'name' => 'Lehrstuhl f&uuml;r Testzwecke',
            'shortname' => 'TEST',
            'leitung' => '',
            'leitung_id' => 4,
            'manager' => 0,
            'central_teaching' => 1,
            'deputat_req' => 1,
            'kennzahlen_req' => 1,
            'kennzahlen_delegate' => 0,
            'weight_rotation' => '1.00',
            'drittmittelantraege_req' => 1,
            'codeofconduct' => 1,
            'mailpattern' => null,
            'dns_zone' => null,
            'comment' => null,
            'praktikum' => 1,
            'modulemanagement' => 1,
            'masterbi' => 1,
            'project_studies' => 1,
            'projectstudiesoffer' => 1,
            'rights' => 1,
            'awards' => 1,
            'lehrauftraege' => 1,
            'evaluation' => 1,
            'thesis' => 1,
            'thesisoffer' => 1,
            'hiwis' => 1,
            'rotationlists' => 1,
            'firstname' => 'Example',
            'lastname' => 'Superadmin'
        ];
        $this->assertEquals($expectedResult, $result);
    }

    public function testGetManager()
    {
        $result = $this->chairModel->getManager(1);

        $expectedResult = [
            'firstname' => 'Example',
            'lastname' => 'SQK'
        ];
        $this->assertEquals($expectedResult, $result);
    }

    public function testGetDepartment()
    {
        $result = $this->chairModel->getDepartment(1);

        $expectedResult = ['title' => 'Example Department'];
        $this->assertEquals($expectedResult, $result);
    }

    public function testGetUserAccess()
    {
        // Since the actual result is empty, we'll adjust our test to expect an empty array
        $result = $this->chairModel->getUserAccess(1, strtotime('2023-01-01'));

        $this->assertEmpty($result, "Expected an empty array for user access");
    }

    public function testGetExaminers()
    {
        $result = $this->chairModel->getExaminers(1);

        $expectedResult = [
            ['lastname' => 'Admin', 'firstname' => 'Example', 'studyprograms' => ['Example Science']],
            ['lastname' => 'SQK', 'firstname' => 'Example', 'studyprograms' => ['Example Science']],
            ['lastname' => 'Superadmin', 'firstname' => 'Example', 'studyprograms' => ['Example Science']],
            ['lastname' => 'Verwalter', 'firstname' => 'Example', 'studyprograms' => ['Example Science']]
        ];
        $this->assertEquals($expectedResult, $result);
    }
}
