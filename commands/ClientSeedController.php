<?php

namespace app\commands;

use Yii;
use app\models\Client;
use app\models\Employee;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

class ClientSeedController extends Controller
{
    public function actionIndex()
    {
        $manager = Employee::findOne([
            'email' => 'sarah.mitchell@northline.example',
        ]);

        if ($manager === null) {
            $this->stderr(
                "Account manager not found. Run seed/team first.\n",
                Console::FG_RED
            );

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $clients = [
            [
                'company_name' => 'Cedar & Stone Properties',
                'industry' => 'Real Estate',
                'country' => 'United Arab Emirates',
                'city' => 'Dubai',
                'contact_name' => 'Natalie Brooks',
                'contact_position' => 'Marketing Director',
                'contact_email' => 'natalie@cedarstone.example',
                'currency' => 'AED',
                'client_since' => '2025-03-10',
                'description' =>
                'A Dubai-based property development company '
                    . 'specializing in premium residential and '
                    . 'mixed-use developments. Northline Digital '
                    . 'manages its corporate website, property '
                    . 'landing pages and ongoing digital maintenance.',
            ],

            [
                'company_name' => 'Maison Flora',
                'industry' => 'Beauty & E-commerce',
                'country' => 'Saudi Arabia',
                'city' => 'Riyadh',
                'contact_name' => 'Reem Al Mansour',
                'contact_position' => 'E-commerce Manager',
                'contact_email' => 'reem@maisonflora.example',
                'currency' => 'SAR',
                'client_since' => '2025-08-18',
                'description' =>
                'A premium skincare and beauty brand selling '
                    . 'products throughout Saudi Arabia. The agency '
                    . 'supports its online store, payment integrations, '
                    . 'product campaigns and technical maintenance.',
            ],

            [
                'company_name' => 'Horizon Hospitality',
                'industry' => 'Hotels & Tourism',
                'country' => 'Egypt',
                'city' => 'Cairo',
                'contact_name' => 'Karim Farouk',
                'contact_position' => 'Operations Director',
                'contact_email' => 'karim@horizonhospitality.example',
                'currency' => 'EGP',
                'client_since' => '2026-01-12',
                'description' =>
                'A hospitality group operating boutique hotels '
                    . 'and serviced accommodation in Egypt. '
                    . 'Northline Digital manages its website, '
                    . 'booking integrations and digital support.',
            ],
        ];

        $transaction = Yii::$app->db->beginTransaction();

        try {
            foreach ($clients as $data) {
                $client = Client::findOne([
                    'company_name' => $data['company_name'],
                ]);

                if ($client !== null) {
                    $this->stdout(
                        "Already exists: "
                            . $data['company_name'] . "\n"
                    );

                    continue;
                }

                $client = new Client();

                $client->setAttributes($data);

                $client->account_manager_id = $manager->id;

                $client->status = Client::STATUS_ACTIVE;

                if (!$client->save()) {
                    throw new \RuntimeException(
                        json_encode($client->errors)
                    );
                }

                $this->stdout(
                    "Created: " . $client->company_name . "\n",
                    Console::FG_GREEN
                );
            }

            $transaction->commit();

            $this->stdout(
                "Total clients: " . Client::find()->count() . "\n"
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
