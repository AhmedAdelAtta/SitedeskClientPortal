<?php

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class Client extends ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    public static function tableName()
    {
        return 'client';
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
                    'company_name',
                    'industry',
                    'country',
                    'city',
                    'contact_name',
                    'contact_position',
                    'contact_email',
                    'contact_phone'
                ],
                'trim'
            ],

            [
                [
                    'company_name',
                    'account_manager_id',
                    'industry',
                    'country',
                    'city',
                    'contact_name',
                    'contact_email',
                    'currency',
                    'client_since'
                ],
                'required'
            ],

            [['account_manager_id'], 'integer'],

            [['description'], 'string'],

            [
                ['company_name', 'contact_name', 'contact_position'],
                'string',
                'max' => 150
            ],

            [['industry', 'country', 'city'], 'string', 'max' => 100],

            [['contact_email'], 'string', 'max' => 255],

            [['contact_email'], 'email'],

            [['contact_phone'], 'string', 'max' => 50],

            [
                ['currency'],
                'in',
                'range' => array_keys(self::currencyOptions())
            ],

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

            [['client_since'], 'date', 'format' => 'php:Y-m-d'],

            [['company_name'], 'unique'],

            [
                ['account_manager_id'],
                'exist',
                'skipOnError' => true,
                'targetClass' => Employee::class,
                'targetAttribute' => [
                    'account_manager_id' => 'id'
                ]
            ],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'account_manager_id' => 'Account Manager',
            'company_name' => 'Company Name',
            'industry' => 'Industry',
            'country' => 'Country',
            'city' => 'City',
            'contact_name' => 'Primary Contact',
            'contact_position' => 'Contact Position',
            'contact_email' => 'Contact Email',
            'contact_phone' => 'Contact Phone',
            'currency' => 'Billing Currency',
            'client_since' => 'Client Since',
            'description' => 'Company Overview',
            'status' => 'Account Status',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    public function getAccountManager()
    {
        return $this->hasOne(
            Employee::class,
            ['id' => 'account_manager_id']
        );
    }

    public static function statusOptions()
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_ARCHIVED => 'Archived',
        ];
    }

    public static function currencyOptions()
    {
        return [
            'AED' => 'AED - UAE Dirham',
            'SAR' => 'SAR - Saudi Riyal',
            'EGP' => 'EGP - Egyptian Pound',
            'USD' => 'USD - US Dollar',
            'EUR' => 'EUR - Euro',
            'GBP' => 'GBP - British Pound',
        ];
    }

    public function getInitials()
    {
        $words = preg_split(
            '/\s+/',
            trim($this->company_name),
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

    public function getLocation()
    {
        return $this->city . ', ' . $this->country;
    }
}
