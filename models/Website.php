<?php

/**
 * @property Website[] $websites
 */

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $client_id
 * @property string $name
 * @property string $production_url
 * @property string|null $staging_url
 * @property string $technology
 * @property string $hosting_provider
 * @property string|null $domain_registrar
 * @property string|null $domain_expiry
 * @property string|null $launch_date
 * @property string|null $description
 * @property string $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Client $client
 * @property string $domain
 * @property string $initials
 */

class Website extends ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    public static function tableName()
    {
        return 'website';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules()
    {
        return [
            [
                [
                    'name',
                    'production_url',
                    'staging_url',
                    'hosting_provider',
                    'domain_registrar'
                ],
                'trim'
            ],

            [
                [
                    'client_id',
                    'name',
                    'production_url',
                    'technology',
                    'hosting_provider'
                ],
                'required'
            ],

            [['client_id'], 'integer'],

            [['name'], 'string', 'max' => 150],

            [
                ['production_url', 'staging_url'],
                'string',
                'max' => 255
            ],

            [
                ['production_url', 'staging_url'],
                'url',
                'validSchemes' => ['http', 'https']
            ],

            [['production_url'], 'unique'],

            [
                ['staging_url', 'domain_expiry', 'launch_date'],
                'default',
                'value' => null
            ],

            [
                ['hosting_provider', 'domain_registrar'],
                'string',
                'max' => 100
            ],

            [
                ['technology'],
                'in',
                'range' => array_keys(self::technologyOptions())
            ],

            [
                ['domain_expiry', 'launch_date'],
                'date',
                'format' => 'php:Y-m-d'
            ],

            [['description'], 'string'],

            [
                ['status'],
                'default',
                'value' => self::STATUS_ACTIVE
            ],

            [
                ['status'],
                'in',
                'range' => array_keys(self::statusOptions())
            ],

            [
                ['client_id'],
                'exist',
                'skipOnError' => true,
                'targetClass' => Client::class,
                'targetAttribute' => ['client_id' => 'id']
            ],

            [['client_id'], 'validateClient'],
        ];
    }

    public function validateClient($attribute)
    {
        $client = Client::findOne($this->client_id);

        if ($client === null) {
            return;
        }

        $isNewAssignment = $this->isNewRecord
            || $this->isAttributeChanged('client_id', false);

        $isReactivation = !$this->isNewRecord
            && $this->status === self::STATUS_ACTIVE
            && $this->getOldAttribute('status')
            !== self::STATUS_ACTIVE;

        if (
            $client->status !== Client::STATUS_ACTIVE
            && ($isNewAssignment || $isReactivation)
        ) {
            $this->addError(
                $attribute,
                'An archived client cannot receive new or reactivated websites.'
            );
        }
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'client_id' => 'Client',
            'name' => 'Website Name',
            'production_url' => 'Production URL',
            'staging_url' => 'Staging URL',
            'technology' => 'Technology',
            'hosting_provider' => 'Hosting Provider',
            'domain_registrar' => 'Domain Registrar',
            'domain_expiry' => 'Domain Expiration Date',
            'launch_date' => 'Launch Date',
            'description' => 'Website Overview',
            'status' => 'Website Status',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    public function getClient()
    {
        return $this->hasOne(
            Client::class,
            ['id' => 'client_id']
        );
    }

    public static function technologyOptions()
    {
        return [
            'WordPress' => 'WordPress',
            'WooCommerce' => 'WooCommerce',
            'React' => 'React',
            'Vue.js' => 'Vue.js',
            'Laravel' => 'Laravel',
            'Yii2' => 'Yii2',
            'Concrete CMS' => 'Concrete CMS',
            'Shopify' => 'Shopify',
            'Custom PHP' => 'Custom PHP',
            'Other' => 'Other',
        ];
    }

    public static function statusOptions()
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_ARCHIVED => 'Archived',
        ];
    }

    public function getDomain()
    {
        return parse_url(
            $this->production_url,
            PHP_URL_HOST
        ) ?: $this->production_url;
    }

    public function getInitials()
    {
        $words = preg_split(
            '/\s+/',
            trim($this->name),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $initials = '';

        foreach ($words as $word) {
            if ($word === '&') {
                continue;
            }

            $initials .= mb_substr($word, 0, 1);

            if (mb_strlen($initials) >= 2) {
                break;
            }
        }

        return mb_strtoupper($initials);
    }

    /**
     * Returns websites belonging to this client.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getWebsites()
    {
        return $this->hasMany(
            Website::class,
            ['client_id' => 'id']
        )->orderBy(['name' => SORT_ASC]);
    }
}
