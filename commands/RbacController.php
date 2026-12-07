<?php

namespace app\commands;

use Yii;
use app\models\Client;
use app\models\ClientUser;
use app\models\Employee;
use app\models\User;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

class RbacController extends Controller
{
    /**
     * Creates SiteDesk roles and permissions.
     */
    public function actionInit()
    {
        $auth = Yii::$app->authManager;


        $permissions = [
            'accessAgency' =>
            'Access the internal agency workspace',

            'manageTeam' =>
            'Manage employees and departments',

            'manageClients' =>
            'Manage client companies',

            'manageWebsites' =>
            'Manage client websites',

            'accessPortal' =>
            'Access the external client portal',

            'manageTickets' =>
            'Manage and assign support tickets',

            'workTickets' =>
            'Work on assigned support tickets',

            'portalTickets' =>
            'Submit and access own client tickets',
        ];

        $roles = [
            'administrator' => [
                'accessAgency',
                'manageTeam',
                'manageClients',
                'manageWebsites',
                'manageTickets',
            ],

            'accountManager' => [
                'accessAgency',
                'manageClients',
                'manageWebsites',
                'manageTickets',
            ],

            'developer' => [
                'accessAgency',
                'workTickets',
            ],

            'clientRepresentative' => [
                'accessPortal',
                'portalTickets',
            ],
        ];


        $transaction = Yii::$app->db->beginTransaction();

        try {
            foreach ($permissions as $name => $description) {

                if ($auth->getPermission($name) === null) {
                    $permission = $auth->createPermission($name);

                    $permission->description = $description;

                    $auth->add($permission);
                }
            }

            foreach ($roles as $roleName => $rolePermissions) {

                $role = $auth->getRole($roleName);

                if ($role === null) {
                    $role = $auth->createRole($roleName);

                    $auth->add($role);
                }

                foreach ($rolePermissions as $permissionName) {

                    $permission = $auth->getPermission(
                        $permissionName
                    );

                    if (!$auth->hasChild($role, $permission)) {
                        $auth->addChild($role, $permission);
                    }
                }
            }

            $admin = User::findOne([
                'username' => 'adam.morgan',
                'email' => 'adam.morgan@northline.example',
                'status' => User::STATUS_ACTIVE,
            ]);

            if ($admin === null || $admin->employee_id === null) {
                throw new \RuntimeException(
                    'Administrator account not found. Run seed/team.'
                );
            }

            if (
                $auth->getAssignment(
                    'administrator',
                    $admin->id
                ) === null
            ) {
                $auth->assign(
                    $auth->getRole('administrator'),
                    $admin->id
                );
            }

            $transaction->commit();

            $this->stdout(
                "RBAC initialized successfully.\n",
                Console::FG_GREEN
            );

            $this->stdout(
                "Administrator assigned: adam.morgan\n"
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

    /**
     * Creates a fictional SiteDesk user account.
     */
    public function actionSeedAccount($username)
    {
        $accounts = [
            'sarah.mitchell' => [
                'email' => 'sarah.mitchell@northline.example',
                'role' => 'accountManager',
                'client' => null,
            ],

            'omar.khaled' => [
                'email' => 'omar.khaled@northline.example',
                'role' => 'developer',
                'client' => null,
            ],

            'reem.almansour' => [
                'email' => 'reem@maisonflora.example',
                'role' => 'clientRepresentative',
                'client' => 'Maison Flora',
            ],
        ];

        if (!isset($accounts[$username])) {
            $this->stderr(
                "Unknown demo account.\n",
                Console::FG_RED
            );

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $data = $accounts[$username];

        $auth = Yii::$app->authManager;

        $role = $auth->getRole($data['role']);

        if ($role === null) {
            $this->stderr(
                "Run rbac/init first.\n",
                Console::FG_RED
            );

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $employee = null;
            $client = null;

            if ($data['client'] === null) {

                $employee = Employee::findOne([
                    'email' => $data['email'],
                ]);

                if ($employee === null) {
                    throw new \RuntimeException(
                        'Employee record not found.'
                    );
                }
            } else {

                $client = Client::findOne([
                    'company_name' => $data['client'],
                    'status' => Client::STATUS_ACTIVE,
                ]);

                if ($client === null) {
                    throw new \RuntimeException(
                        'Active client record not found.'
                    );
                }
            }

            $user = User::findOne([
                'username' => $username,
            ]);

            $employeeId = $employee
                ? $employee->id
                : null;

            if ($user === null) {

                $password = getenv('SITEDESK_DEMO_PASSWORD');

                if (
                    $password === false
                    || strlen($password) < 12
                    || strlen($password) > 72
                ) {
                    throw new \RuntimeException(
                        'Set a password of 12-72 bytes.'
                    );
                }

                $user = new User();

                $user->username = $username;

                $user->email = $data['email'];

                $user->employee_id = $employeeId;

                $user->status = User::STATUS_ACTIVE;

                $user->setPassword($password);

                $user->generateAuthKey();

                if (!$user->save()) {
                    throw new \RuntimeException(
                        json_encode($user->errors)
                    );
                }
            } else {

                if (
                    $user->email !== $data['email']
                    || (string) $user->employee_id
                    !== (string) $employeeId
                    || (int) $user->status
                    !== User::STATUS_ACTIVE
                ) {
                    throw new \RuntimeException(
                        'Existing account does not match demo identity.'
                    );
                }
            }

            $existingRoles = $auth->getRolesByUser(
                $user->id
            );

            foreach ($existingRoles as $existingRole) {

                if ($existingRole->name !== $role->name) {
                    throw new \RuntimeException(
                        'Account has an unexpected existing role.'
                    );
                }
            }

            if ($client !== null) {

                $membership = ClientUser::findOne([
                    'user_id' => $user->id,
                ]);

                if ($membership === null) {

                    $membership = new ClientUser();

                    $membership->user_id = $user->id;

                    $membership->client_id = $client->id;

                    $membership->job_title =
                        'E-commerce Manager';

                    $membership->can_approve = true;

                    if (!$membership->save()) {
                        throw new \RuntimeException(
                            json_encode($membership->errors)
                        );
                    }
                } elseif (
                    (int) $membership->client_id
                    !== (int) $client->id
                ) {
                    throw new \RuntimeException(
                        'Existing client membership does not match.'
                    );
                }
            }

            if (
                $auth->getAssignment(
                    $role->name,
                    $user->id
                ) === null
            ) {
                $auth->assign($role, $user->id);
            }

            $transaction->commit();

            $this->stdout(
                "Account ready: " . $username . "\n",
                Console::FG_GREEN
            );

            $this->stdout(
                "Role: " . $role->name . "\n"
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
