<?php
// file generated with AI assistance: Claude Opus 5.5 - [2026-12-18 07:41:08 UTC]
/**
 * @link http://www.diemeisterei.de/
 * @copyright Copyright (c) 2018 diemeisterei GmbH, Stuttgart
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace dmstr\jsoneditor;

use yii\web\AssetBundle;
use dosamigos\selectize\SelectizeAsset;
use yii\web\JqueryAsset;
use yii\web\View;

class JsonEditorPluginsAsset extends AssetBundle
{
    const KRAJEE_THEME_ASSET = 'kartik\select2\ThemeKrajeeBs3Asset';

    public $sourcePath = '@dmstr/jsoneditor/assets/';

    public $js = [
        'editors/filefly.js',
        'editors/flysystem.js',
        'editors/flysystem-rest.js',
        // after flysystem-rest.js: its resolver has to run before the flysystem-rest one
        'editors/flysystem-opener.js',
        'editors/ckeditor.js',
        'editors/ckplugins/divarea.js',
    ];

    public $css = [
        'editors/filefly.less'
    ];

    public $depends = [
        JsonEditorAsset::class,
        SelectizeAsset::class,
        Select2Asset::class,
        JqueryAsset::class
    ];

    public function init()
    {
        // keep the krajee look of the flysystem picker where kartik is installed
        if (class_exists(self::KRAJEE_THEME_ASSET)) {
            $this->depends[] = self::KRAJEE_THEME_ASSET;
        }
        parent::init();
    }

    public function registerAssetFiles($view)
    {
        parent::registerAssetFiles($view);
        if (class_exists(self::KRAJEE_THEME_ASSET)) {
            // POS_END: after the json-editor files, before the editors are built at POS_READY
            $view->registerJs('window.JSONEditor.defaults.options.select2Theme = "krajee-bs3";', View::POS_END, 'json-editor-select2-theme');
        }
    }
}
