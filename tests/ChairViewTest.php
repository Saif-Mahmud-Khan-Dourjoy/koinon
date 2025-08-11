<?php



use koinon\core_infrastructure\views\ChairView;
use PHPUnit\Framework\TestCase;
require_once (__DIR__. '/../src/core_infrastructure/views/ChairView.php');


// Mock functions
if (!function_exists('vars')) {
    function vars($key)
    {
        $translations = [
            'data' => 'Data',
            'leitung' => 'Head',
            'department' => 'Department',
            'kostenstelle' => 'Cost Center',
            'org_unit' => 'Organizational Unit',
            'deputized' => 'Deputized',
            'yes' => 'Yes',
            'no' => 'No',
            'prüfberechtigte' => 'Authorized Examiners',
            'lastname' => 'Last Name',
            'firstname' => 'First Name',
            'studiengang' => 'Study Program',
            'no_entries' => 'No Entries',
            'last_access' => 'Last Access'
        ];
        return $translations[$key] ?? $key;
    }
}

if (!function_exists('content')) {
    function content($id)
    {
        return "Content for ID $id";
    }
}

class ChairViewTest extends TestCase
{
    private $chairView;

    protected function setUp(): void
    {
        $this->chairView = new ChairView();

        // Mock global variable
        global $url_ftp;
        $url_ftp = '/path/to/templates/';

    }

    public function testRender()
    {
        $chair = [
            'name' => 'Test Chair',
            'lastname' => 'Doe',
            'firstname' => 'John',
            'web' => 'www.testchair.com',
            'lrz' => 'TUMX123',
            'tumonline_orgid' => '12345',
            'kostenstelle' => 'KS123',
            'organisationseinheit' => 'OE123',
            'deputat_req' => true
        ];

        $manager = [
            'lastname' => 'Smith',
            'firstname' => 'Jane'
        ];

        $department = [
            'title' => 'Test Department'
        ];

        $userAccess = [
            [
                'lastname' => 'User1',
                'firstname' => 'Test1',
                'last_active' => strtotime('2023-07-19')
            ],
            [
                'lastname' => 'User2',
                'firstname' => 'Test2',
                'last_active' => strtotime('2023-07-18')
            ]
        ];

        $examiners = [
            [
                'lastname' => 'Examiner1',
                'firstname' => 'Test1',
                'studyprograms' => ['Program A', 'Program B']
            ],
            [
                'lastname' => 'Examiner2',
                'firstname' => 'Test2',
                'studyprograms' => ['Program C']
            ]
        ];

        ob_start();
        $this->chairView->render($chair, $manager, $department, $userAccess, $examiners);
        $output = ob_get_clean();

        $this->assertStringContainsString('<h1>Test Chair</h1>', $output);
        $this->assertStringContainsString('<h2>Data</h2>', $output);
        $this->assertStringContainsString('<td>Head</td><td>Doe, John</td>', $output);
        $this->assertStringContainsString('<td>Manager</td><td>Smith, Jane</td>', $output);
        $this->assertStringContainsString('<td>Department</td><td>Test Department</td>', $output);
        $this->assertStringContainsString('<td>Homepage</td><td>www.testchair.com</td>', $output);
        $this->assertStringContainsString('<td>org_id</td><td>TUMX123</td>', $output);
        $this->assertStringContainsString('<td>org_num</td><td>12345</td>', $output);
        $this->assertStringContainsString('<td>Cost Center</td><td>KS123</td>', $output);
        $this->assertStringContainsString('<td>Organizational Unit</td><td>OE123</td>', $output);
        $this->assertStringContainsString('<td>Deputized</td><td>Yes</td>', $output);

        $this->assertStringContainsString('<h2>Authorized Examiners</h2>', $output);
        $this->assertStringContainsString('<th>Last Name</th><th>First Name</th><th>Study Program</th>', $output);
        $this->assertStringContainsString('<td>Examiner1</td><td>Test1</td><td><ul><li>Program A</li><li>Program B</li></ul></td>', $output);
        $this->assertStringContainsString('<td>Examiner2</td><td>Test2</td><td><ul><li>Program C</li></ul></td>', $output);

        $this->assertStringContainsString('Content for ID 16', $output);

        $this->assertStringContainsString('<th>Last Name</th><th>First Name</th><th>Last Access</th>', $output);
        $this->assertStringContainsString('<td>User1</td><td>Test1</td><td>19.07.2023</td>', $output);
        $this->assertStringContainsString('<td>User2</td><td>Test2</td><td>18.07.2023</td>', $output);
    }

    public function testRenderWithoutManager()
    {
        $chair = [
            'name' => 'Test Chair',
            'lastname' => 'Doe',
            'firstname' => 'John',
            'web' => 'www.testchair.com',
            'lrz' => 'TUMX123',
            'tumonline_orgid' => '12345',
            'kostenstelle' => 'KS123',
            'organisationseinheit' => 'OE123',
            'deputat_req' => false
        ];

        $manager = null;

        $department = [
            'title' => 'Test Department'
        ];

        $userAccess = [
            [
                'lastname' => 'User1',
                'firstname' => 'Test1',
                'last_active' => strtotime('2023-07-19')
            ]
        ];

        $examiners = [
            [
                'lastname' => 'Examiner1',
                'firstname' => 'Test1',
                'studyprograms' => ['Program A']
            ]
        ];

        ob_start();
        $this->chairView->render($chair, $manager, $department, $userAccess, $examiners);
        $output = ob_get_clean();

        $this->assertStringNotContainsString('<td>Manager</td>', $output);
        $this->assertStringContainsString('<td>Deputized</td><td>No</td>', $output);
    }

    public function testRenderWithoutExaminers()
    {
        $chair = [
            'name' => 'Test Chair',
            'lastname' => 'Doe',
            'firstname' => 'John',
            'web' => 'www.testchair.com',
            'lrz' => 'TUMX123',
            'tumonline_orgid' => '12345',
            'kostenstelle' => 'KS123',
            'organisationseinheit' => 'OE123',
            'deputat_req' => true
        ];

        $manager = [
            'lastname' => 'Smith',
            'firstname' => 'Jane'
        ];

        $department = [
            'title' => 'Test Department'
        ];

        $userAccess = [
            [
                'lastname' => 'User1',
                'firstname' => 'Test1',
                'last_active' => strtotime('2023-07-19')
            ]
        ];

        $examiners = [];

        ob_start();
        $this->chairView->render($chair, $manager, $department, $userAccess, $examiners);
        $output = ob_get_clean();

        $this->assertStringContainsString('<td colspan="3">No Entries</td>', $output);
    }
}
