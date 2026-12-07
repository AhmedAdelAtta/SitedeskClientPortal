<?php

namespace app\assets;

use yii\web\AssetBundle;

class SiteDeskAsset extends AssetBundle
{
    public $basePath = '@webroot';

    public $baseUrl = '@web';

    public $css = [
        'css/sitedesk.css',
    ];

    public $js = [];

    public $depends = [
        AppAsset::class,
    ];
}
