<?php

namespace app\commands;

use Yii;
use app\models\Client;
use app\models\Website;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

class WebsiteSeedController extends Controller
{
    public function actionIndex()
    {
        $websites = [
            [
                'client' => 'Cedar & Stone Properties',
                'name' => 'Cedar & Stone Corporate',
                'production_url' => 'https://cedarstone.example',
                'staging_url' => 'https://staging.cedarstone.example',
                'technology' => 'WordPress',
                'hosting_provider' => 'AWS',
                'domain_registrar' => 'Namecheap',
                'domain_expiry' => '2027-03-10',
                'launch_date' => '2025-05-19',
                'description' =>
                'Corporate website showcasing the company portfolio, '
                    . 'residential developments and property enquiries.',
            ],

            [
                'client' => 'Cedar & Stone Properties',
                'name' => 'The Residences',
                'production_url' => 'https://residences.cedarstone.example',
                'staging_url' => 'https://residences-staging.cedarstone.example',
                'technology' => 'React',
                'hosting_provider' => 'AWS',
                'domain_registrar' => 'Namecheap',
                'domain_expiry' => null,
                'launch_date' => '2026-02-16',
                'description' =>
                'Dedicated property development landing page '
                    . 'featuring floor plans, galleries and lead generation.',
            ],

            [
                'client' => 'Maison Flora',
                'name' => 'Maison Flora Online Store',
                'production_url' => 'https://maisonflora.example',
                'staging_url' => 'https://staging.maisonflora.example',
                'technology' => 'WooCommerce',
                'hosting_provider' => 'Cloudways',
                'domain_registrar' => 'GoDaddy',
                'domain_expiry' => '2027-08-18',
                'launch_date' => '2025-11-03',
                'description' =>
                'E-commerce platform for skincare and beauty products, '
                    . 'including online payments, promotions and order management.',
            ],

            [
                'client' => 'Maison Flora',
                'name' => 'Maison Flora Journal',
                'production_url' => 'https://journal.maisonflora.example',
                'staging_url' => 'https://journal-staging.maisonflora.example',
                'technology' => 'WordPress',
                'hosting_provider' => 'Cloudways',
                'domain_registrar' => 'GoDaddy',
                'domain_expiry' => null,
                'launch_date' => '2026-01-26',
                'description' =>
                'Editorial website featuring skincare guides, '
                    . 'product education and brand stories.',
            ],

            [
                'client' => 'Horizon Hospitality',
                'name' => 'Horizon Hospitality',
                'production_url' => 'https://horizonhospitality.example',
                'staging_url' => 'https://staging.horizonhospitality.example',
                'technology' => 'Laravel',
                'hosting_provider' => 'Google Cloud',
                'domain_registrar' => 'Namecheap',
                'domain_expiry' => '2027-01-12',
                'launch_date' => '2026-04-06',
                'description' =>
                'Hospitality website with accommodation listings, '
                    . 'availability enquiries and booking integrations.',
            ],
        ];

        $transaction = Yii::$app->db->beginTransaction();

        try {
            foreach ($websites as $data) {

                $existing = Website::findOne([
                    'production_url' => $data['production_url'],
                ]);

                if ($existing !== null) {
                    $this->stdout(
                        "Already exists: " . $data['name'] . "\n"
                    );

                    continue;
                }

                $client = Client::findOne([
                    'company_name' => $data['client'],
                ]);

                if ($client === null) {
                    throw new \RuntimeException(
                        'Client not found: ' . $data['client']
                    );
                }

                unset($data['client']);

                $website = new Website();

                $website->setAttributes($data);

                $website->client_id = $client->id;

                $website->status = Website::STATUS_ACTIVE;

                if (!$website->save()) {
                    throw new \RuntimeException(
                        json_encode($website->errors)
                    );
                }

                $this->stdout(
                    "Created: " . $website->name . "\n",
                    Console::FG_GREEN
                );
            }

            $transaction->commit();

            $this->stdout(
                "Total websites: "
                    . Website::find()->count()
                    . "\n"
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
