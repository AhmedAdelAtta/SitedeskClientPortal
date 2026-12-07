<?php

namespace app\commands;

use Yii;
use app\models\Department;
use app\models\Employee;
use app\models\User;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

class SeedController extends Controller
{
    public function actionTeam()
    {
        $existingUser = User::findOne([
            'username' => 'adam.morgan',
        ]);

        $password = getenv('SITEDESK_ADMIN_PASSWORD');

        if ($existingUser === null) {
            if (
                $password === false ||
                strlen($password) < 12 ||
                strlen($password) > 72
            ) {
                $this->stderr(
                    "Set SITEDESK_ADMIN_PASSWORD " .
                        "to a password of 12-72 bytes.\n",
                    Console::FG_RED
                );

                return ExitCode::UNSPECIFIED_ERROR;
            }
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $departments = [
                'Management' =>
                'Agency leadership and strategic direction',

                'Client Services' =>
                'Client relationships and account management',

                'Development' =>
                'Website and application engineering',

                'Design' =>
                'User experience and visual design',
            ];

            $departmentIds = [];

            foreach ($departments as $name => $description) {

                $department = Department::findOne([
                    'name' => $name,
                ]);

                if ($department === null) {
                    $department = new Department();

                    $department->name = $name;

                    $department->description = $description;

                    if (!$department->save()) {
                        throw new \RuntimeException(
                            json_encode($department->errors)
                        );
                    }
                }

                $departmentIds[$name] = $department->id;
            }

            $employees = [
                [
                    'first_name' => 'Adam',
                    'last_name' => 'Morgan',
                    'email' => 'adam.morgan@northline.example',
                    'position' => 'Technical Director',
                    'department' => 'Management',
                    'hire_date' => '2022-01-10',
                ],
                [
                    'first_name' => 'Sarah',
                    'last_name' => 'Mitchell',
                    'email' => 'sarah.mitchell@northline.example',
                    'position' => 'Senior Account Manager',
                    'department' => 'Client Services',
                    'hire_date' => '2022-06-01',
                ],
                [
                    'first_name' => 'Omar',
                    'last_name' => 'Khaled',
                    'email' => 'omar.khaled@northline.example',
                    'position' => 'Backend Engineer',
                    'department' => 'Development',
                    'hire_date' => '2023-02-12',
                ],
                [
                    'first_name' => 'Daniel',
                    'last_name' => 'Foster',
                    'email' => 'daniel.foster@northline.example',
                    'position' => 'Frontend Engineer',
                    'department' => 'Development',
                    'hire_date' => '2023-09-04',
                ],
                [
                    'first_name' => 'Maya',
                    'last_name' => 'Hassan',
                    'email' => 'maya.hassan@northline.example',
                    'position' => 'Full-Stack Engineer',
                    'department' => 'Development',
                    'hire_date' => '2024-03-17',
                ],
                [
                    'first_name' => 'Lina',
                    'last_name' => 'Nasser',
                    'email' => 'lina.nasser@northline.example',
                    'position' => 'UI/UX Designer',
                    'department' => 'Design',
                    'hire_date' => '2024-08-11',
                ],
            ];

            foreach ($employees as $data) {

                $employee = Employee::findOne([
                    'email' => $data['email'],
                ]);

                if ($employee !== null) {
                    continue;
                }

                $employee = new Employee();

                $employee->department_id =
                    $departmentIds[$data['department']];

                $employee->first_name = $data['first_name'];

                $employee->last_name = $data['last_name'];

                $employee->email = $data['email'];

                $employee->position = $data['position'];

                $employee->hire_date = $data['hire_date'];

                if (!$employee->save()) {
                    throw new \RuntimeException(
                        json_encode($employee->errors)
                    );
                }
            }

            if ($existingUser === null) {

                $adam = Employee::findOne([
                    'email' => 'adam.morgan@northline.example',
                ]);

                $user = new User();

                $user->employee_id = $adam->id;

                $user->username = 'adam.morgan';

                $user->email = $adam->email;

                $user->status = User::STATUS_ACTIVE;

                $user->setPassword($password);

                $user->generateAuthKey();

                if (!$user->save()) {
                    throw new \RuntimeException(
                        json_encode($user->errors)
                    );
                }
            }

            $transaction->commit();

            $this->stdout(
                "Agency team seeded successfully.\n",
                Console::FG_GREEN
            );

            $this->stdout(
                "Departments: " .
                    Department::find()->count() . "\n"
            );

            $this->stdout(
                "Employees: " .
                    Employee::find()->count() . "\n"
            );

            $this->stdout(
                "Users: " .
                    User::find()->count() . "\n"
            );

            $this->stdout(
                "Login username: adam.morgan\n"
            );

            return ExitCode::OK;
        } catch (\Throwable $exception) {

            $transaction->rollBack();

            $this->stderr(
                $exception->getMessage() . "\n",
                Console::FG_RED
            );

            return ExitCode::UNSPECIFIED_ERROR;
        }
    }
}
