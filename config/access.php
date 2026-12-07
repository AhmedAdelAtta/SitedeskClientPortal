<?php

return [
    'class' => \yii\filters\AccessControl::class,

    'except' => [
        'site/login',
        'site/error',
    ],

    'rules' => [
        [
            'allow' => true,

            'roles' => ['@'],

            'matchCallback' => static function (
                $rule,
                $action
            ) {
                $route = $action->uniqueId;


                if (in_array($route, [
                    'support-session/index',
                    'support-session/state',
                    'support-session/create',
                    'support-session/accept',
                    'support-session/answer',
                    'support-session/end',
                ], true)) {

                    return Yii::$app->user->can('portalTickets')
                        || Yii::$app->user->can('workTickets');
                }


                if (in_array($route, [
                    'webrtc-signal/index',
                    'webrtc-signal/create',
                    'webrtc-signal/join',
                    'webrtc-signal/answer',
                    'webrtc-signal/poll',
                    'webrtc-signal/end',
                ], true)) {

                    return YII_ENV_DEV
                        && Yii::$app->user->can('manageTeam');
                }

                if ($route === 'webrtc-lab/index') {

                    return YII_ENV_DEV
                        && Yii::$app->user->can('manageTeam');
                }


                $ticketPermissions = [
                    'ticket/index' => [
                        'manageTickets',
                        'workTickets',
                        'portalTickets',
                    ],

                    'ticket/view' => [
                        'manageTickets',
                        'workTickets',
                        'portalTickets',
                    ],

                    'ticket/create' => [
                        'portalTickets',
                    ],

                    'ticket/assign' => [
                        'manageTickets',
                    ],

                    'ticket/transition' => [
                        'manageTickets',
                        'workTickets',
                        'portalTickets',
                    ],
                    'ticket/reply' => [
                        'manageTickets',
                        'workTickets',
                        'portalTickets',
                    ],

                    'ticket/download' => [
                        'manageTickets',
                        'workTickets',
                        'portalTickets',
                    ],

                    'ticket/read' => [
                        'manageTickets',
                        'workTickets',
                        'portalTickets',
                    ],
                ];

                if (isset($ticketPermissions[$route])) {

                    foreach ($ticketPermissions[$route] as $permission) {

                        if (Yii::$app->user->can($permission)) {
                            return true;
                        }
                    }

                    return false;
                }

                // Available to authenticated users.
                if (in_array($route, [
                    'site/index',
                    'site/logout',
                ], true)) {
                    return true;
                }

                $permissions = [

                    'dashboard/index' =>
                    'accessAgency',

                    'employee/index' =>
                    'manageTeam',

                    'employee/view' =>
                    'manageTeam',

                    'employee/create' =>
                    'manageTeam',

                    'employee/update' =>
                    'manageTeam',

                    'employee/delete' =>
                    'manageTeam',

                    'department/index' =>
                    'manageTeam',

                    'department/view' =>
                    'manageTeam',

                    'department/create' =>
                    'manageTeam',

                    'department/update' =>
                    'manageTeam',

                    'department/delete' =>
                    'manageTeam',

                    'client/index' =>
                    'manageClients',

                    'client/view' =>
                    'manageClients',

                    'client/create' =>
                    'manageClients',

                    'client/update' =>
                    'manageClients',

                    'website/index' =>
                    'manageWebsites',

                    'website/view' =>
                    'manageWebsites',

                    'website/create' =>
                    'manageWebsites',

                    'website/update' =>
                    'manageWebsites',

                    'portal/index' =>
                    'accessPortal',

                    'portal/website' =>
                    'accessPortal',
                ];

                if (isset($permissions[$route])) {

                    return Yii::$app->user->can(
                        $permissions[$route]
                    );
                }

                // Gii is restricted to administrators
                // in the development environment.
                if (
                    YII_ENV_DEV
                    && str_starts_with($route, 'gii/')
                ) {
                    return Yii::$app->user->can(
                        'manageTeam'
                    );
                }

                // All other routes are denied by default.
                return false;
            },
        ],
    ],
];
