<?php
// file generated with AI assistance: Claude Code - 2026-08-11 00:00:00 UTC
/**
 * @link http://www.diemeisterei.de/
 * @copyright Copyright (c) 2018 diemeisterei GmbH, Stuttgart
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace dmstr\jsoneditor;

use Yii;
use yii\base\InvalidConfigException;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\HtmlPurifier;
use yii\helpers\Json;
use yii\widgets\InputWidget as BaseWidget;
use dosamigos\ckeditor\CKEditorAsset;

/**
 * Yii2 wrapper widget for json-editor/json-editor.
 * @author Marc Mautz <marc@diemeisterei.de>
 * @link https://github.com/dmstr/yii2-json-editor
 * @link https://github.com/json-editor/json-editor
 * @license https://github.com/json-editor/json-editor/blob/master/LICENSE
 */
class JsonEditorWidget extends BaseWidget
{
    /**
     * @var array the HTML attributes for the input tag.
     * @see \yii\helpers\Html::renderTagAttributes() for details on how attributes are being rendered.
     */
    public $options = [];

    /**
     * An array that contains the schema to build the form from.
     * Required. Json::encode will be used.
     * @var array
     */
    public $schema = null;

    /**
     * Id of input that will contain the resulting JSON object.
     * Defaults to null, in which case a hidden input will be rendered.
     * @var string|null
     */
    public $inputId = null;

    /**
     * @var array the HTML attributes for the widget container tag.
     * The "tag" element specifies the tag name of the container element and defaults to "div".
     * @see \yii\helpers\Html::renderTagAttributes() for details on how attributes are being rendered.
     */
    public $containerOptions = [];

    /**
     * Options to be passed to the client. (Schema and starting value are ignored.)
     * List of valid options can be found here:
     * https://github.com/jdorn/json-editor/blob/master/README.md
     * @var array
     */
    public $clientOptions = [];

    /**
     * Language key for json-editor translations
     * @var string|null
     */
    public $language = null;

    /**
     * if true JsonEditorPluginsAsset will be registered
     *
     * @var bool
     */
    public $registerPluginAsset = false;

    /**
     * if true CKEditorAsset will be registered
     *
     * @var bool
     */
    public $registerCKEditorAsset = true;

    /**
     * if true JoditAsset will be registered
     *
     * @var bool
     */
    public $registerJoditAsset = false;

    /**
     * Editor that is used for the schema format "html": "ckeditor" (default, backward compatible) or "jodit".
     * "jodit" requires $registerJoditAsset.
     *
     * @var string
     */
    public $htmlEditor = 'ckeditor';

    /**
     * if true SimpleMDEAsset will be registered
     *
     * @var bool
     */
    public $registerSimpleMDEAsset = false;

    /**
     * if true SceditorAsset will be registered
     *
     * @var bool
     */
    public $registerSceditorAsset = false;

    /**
     * if true DomPurifyAsset will be registered to make DOMPurify available globally
     *
     * @var bool
     */
    public $registerDomPurifyAsset = false;

    /**
     * Options to pass to DOMPurify.setConfig() on the client side.
     * Only used if registerDomPurifyAsset is true.
     * See https://github.com/cure53/DOMPurify#configuration
     *
     * @var array
     */
    public $domPurifyOptions = [];

    /**
     * Configuration for the "flysystem-rest" file picker editor (see
     * src/assets/editors/flysystem-rest.js). When set, it is exposed to the
     * client as the global `window.FLYSYSTEMRESTCONFIG` object and used by the
     * editor to reach the eluhr/yii2-flysystem-rest-api endpoints.
     *
     * Recognized keys:
     *  - apiBaseUrl:      module route base without trailing slash, e.g. '/filesystem-rest/api'
     *  - jwt:             bearer token for the (JWT protected) search request
     *  - storageId:       optional storage id filter
     *  - imageExtensions: array of extensions that get a thumbnail preview
     *  - picker:          'select' (default) for the selectize search, 'opener' for the
     *                     file manager modal (src/assets/editors/flysystem-opener.js), which
     *                     needs a file manager bridge on the page; a schema property
     *                     `picker` overrides it per field
     *
     * Registering the plugin asset ($registerPluginAsset) is required for the
     * editor to be available.
     *
     * @var array|null
     */
    public $flysystemRestConfig = null;

    /**
     * Configuration for the HTMLPurifier run that is applied to the existing
     * value when the form is rendered, see {@see purifyRecursive()}.
     *
     * Accepts anything `\yii\helpers\HtmlPurifier::process()` accepts:
     *  - array:    HTMLPurifier config directives
     *  - \Closure: receives the `\HTMLPurifier_Config` instance, required for
     *              custom elements/attributes (HTML5 tags, `data-*`)
     *  - false:    skip purifying on the read path entirely. Only do this if
     *              the value is purified elsewhere, e.g. on frontend output.
     *
     * The default keeps `id` attributes and link targets, which HTMLPurifier
     * would otherwise drop from stored WYSIWYG content on every render/save
     * cycle.
     *
     * Example for allowing HTML5 elements:
     *
     * ```php
     * 'purifyOptions' => function ($config) {
     *     $def = $config->getHTMLDefinition(true);
     *     $def->addElement('figure', 'Block', 'Flow', 'Common');
     *     $def->addElement('figcaption', 'Block', 'Flow', 'Common');
     * },
     * ```
     *
     * @var array|\Closure|false
     */
    public $purifyOptions = [
        'Attr.EnableID' => true,
        'Attr.AllowedFrameTargets' => ['_blank', '_self', '_parent', '_top'],
    ];

    /**
     * If true, a hidden input will be rendered to contain the results
     * @var boolean
     */
    private $_renderInput = true;

    /**
     * Disable the editor and set it in a readonly state
     * @var bool
     * @link https://github.com/json-editor/json-editor#enable-and-disable-the-editor
     */
    public $disabled = false;

    /**
     * Initializes the widget
     * @inheritdoc
     * @throws InvalidConfigException
     */
    public function init()
    {
        if ($this->name === null && !$this->hasModel() && $this->selector === null) {
            throw new InvalidConfigException("Either 'name', or 'model' and 'attribute' properties must be specified.");
        }

        if (null === $this->schema) {
            throw new InvalidConfigException("You must specify 'schema' property.");
        }

        if ($this->hasModel() && !isset($this->options['id'])) {
            $this->options['id'] = Html::getInputId($this->model, $this->attribute);
        }

        if ($this->hasModel()) {
            $this->name = empty($this->options['name']) ? Html::getInputName($this->model, $this->attribute) : $this->options['name'];
            $this->value = Html::getAttributeValue($this->model, $this->attribute);
        }

        if (!isset($this->containerOptions['id'])) {
            $this->containerOptions['id'] = ($this->hasModel() ? Html::getInputId($this->model, $this->attribute) : $this->getId()) . '-container';
        }

        if ($this->inputId === null) {
            $this->inputId = $this->options['id'];
        } else {
            $this->_renderInput = false;
        }

        if ($this->language === null) {
            $this->language = \Yii::$app->language;
        }

        parent::init();

        if ($this->registerDomPurifyAsset) {
            DomPurifyAsset::register($this->getView());
        }

        if ($this->htmlEditor === 'jodit' && !$this->registerJoditAsset) {
            throw new InvalidConfigException('htmlEditor "jodit" requires registerJoditAsset to be true.');
        }

        if ($this->registerCKEditorAsset) {
            CKEditorAsset::register($this->getView());
        }

        if ($this->registerJoditAsset) {
            JoditAsset::register($this->getView());

            // jodit options: https://xdsoft.net/jodit/docs/options.html
            $joditConfig = '{
              "buttons": ["classSpan", "bold", "italic", "paragraph", "ol", "ul", "link", "image", "preview", "source"],
              "toolbarAdaptive": false,
              "hidePoweredByJodithidePoweredByJodit": true,
              "spellcheckspellcheck": false,
              "controls": {
                "classSpan": {
                  "list": {}
                }
              }
            }';

            if (Yii::$app->has('settings')) {
                $json = Yii::$app->settings->getOrSet('jodit.config', $joditConfig, 'jsoneditor', 'object');
                $joditSettings = $json->scalar ?? $joditConfig;
                $this->getView()->registerJs('window.JSONEditor.defaults.options.jodit = ' . $this->sanitizeJSON($joditSettings, $joditConfig));
            } else {
                $this->getView()->registerJs('window.JSONEditor.defaults.options.jodit = ' . $joditConfig);
            }

        }

        if ($this->htmlEditor !== 'ckeditor') {
            // unshift puts it in front of the CKEditor resolver (editors/ckeditor.js)
            $this->getView()->registerJs(
                'window.JSONEditor.defaults.resolvers.unshift(function (schema) {
                    if (schema.type === "string" && schema.format === "html") {
                        return ' . Json::htmlEncode($this->htmlEditor) . ';
                    }
                });'
            );
        }

        if ($this->registerSceditorAsset) {
            SceditorAsset::register($this->getView());

            // sceditor options: https://www.sceditor.com/documentation/options/
            $sceditorConfig = '{
              "toolbar": "bold,italic,orderedlist,bulletlist,link,image,source",
              "spellcheck": false,
              "style": ""
            }';

            if (Yii::$app->has('settings')) {
                $json = Yii::$app->settings->getOrSet('sceditor.config', $sceditorConfig, 'jsoneditor', 'object');
                $sceditorSettings = $json->scalar ?? $sceditorConfig;
                $this->getView()->registerJs('window.JSONEditor.defaults.options.sceditor = ' . $this->sanitizeJSON($sceditorSettings, $sceditorConfig));
            } else {
                $this->getView()->registerJs('window.JSONEditor.defaults.options.sceditor = ' . $sceditorConfig);
            }
        }

        if ($this->registerSimpleMDEAsset) {
            SimpleMDEAsset::register($this->getView());
        }

        if ($this->registerPluginAsset) {
            JsonEditorPluginsAsset::register($this->getView());
        }

        if ($this->flysystemRestConfig !== null) {
            $this->getView()->registerJs(
                'window.FLYSYSTEMRESTCONFIG = ' . Json::encode($this->flysystemRestConfig) . ';',
                \yii\web\View::POS_HEAD,
                'flysystem-rest-config'
            );
        }

        JsonEditorAsset::register($this->getView());
    }

    /**
     * Recursively apply HtmlPurifier to all string values in an array/scalar.
     * Allows common safe HTML produced by the WYSIWYG editors (CKEditor, Jodit, Sceditor).
     *
     * Strings without `<` are returned unchanged: they cannot contain markup, so
     * there is nothing to purify, but HTMLPurifier would still entity-encode them
     * (`a&b` → `a&amp;b`). DOMPurify on the client takes the same shortcut and
     * keeps such strings as they are, so the encoded value would end up in the
     * stored JSON on the next save and be escaped a second time on output, which
     * breaks query strings in plain URL fields and shows `&amp;` in titles.
     *
     * @param mixed $data
     * @return mixed
     */
    protected function purifyRecursive($data)
    {
        if ($this->purifyOptions === false) {
            return $data;
        }
        if (is_string($data)) {
            if (strpos($data, '<') === false) {
                return $data;
            }
            return HtmlPurifier::process($data, $this->purifyOptions);
        }
        if (is_array($data)) {
            return array_map([$this, 'purifyRecursive'], $data);
        }
        return $data;
    }

    /**
     * @param $dirtyJSON
     * @param $defaultJSON
     * @return string
     */
    protected function sanitizeJSON($dirtyJSON, $defaultJSON)
    {
        try {
            json_decode($dirtyJSON, null, 512, JSON_THROW_ON_ERROR);
        } catch(\Exception $exception) {
            Yii::error($exception->getMessage());
            return $defaultJSON;
        }

        // dirtyJSON is valid JSON string
        return $dirtyJSON;
    }

    /**
     * Renders the widget
     * @inheritdoc
     */
    public function run()
    {
        // Prepare data
        $view = $this->getView();

        // Render input for results
        if ($this->_renderInput) {
            if ($this->hasModel()) {
                echo Html::activeHiddenInput($this->model, $this->attribute, $this->options);
            } else {
                echo Html::hiddenInput($this->name, $this->value, $this->options);
            }
        }

        // Render editor container
        $containerOptions = $this->containerOptions;
        $tag = ArrayHelper::remove($containerOptions, 'tag', 'div');
        echo Html::tag($tag, '', $containerOptions);

        // Prepare client options
        $clientOptions = $this->clientOptions;
        $clientOptions['schema'] = $this->schema;

        try {
            $parsedValue = Json::decode($this->value);
            $parsedValue = $this->purifyRecursive($parsedValue);
        } catch (\Exception $e) {
            $parsedValue = null;
            \Yii::error($e->getMessage(), __METHOD__);
        }

        if (!empty($parsedValue)) {
            $clientOptions['startval'] = $parsedValue;
        }

        $clientOptions = Json::encode($clientOptions);

        // Configure DOMPurify if asset is registered and options are provided.
        // Must be POS_END: DomPurifyAsset registers purify.min.js as a regular
        // asset file, which Yii places at POS_END. Inline POS_END scripts are
        // rendered after all POS_END files and before POS_READY, so this runs
        // with `window.DOMPurify` present and still before the editor is built.
        if ($this->registerDomPurifyAsset && !empty($this->domPurifyOptions)) {
            $domPurifyOptionsJs = Json::encode($this->domPurifyOptions);
            $view->registerJs(
                "if (window.DOMPurify) { window.DOMPurify.setConfig({$domPurifyOptionsJs}); }"
                . " else { console.warn('[json-editor] DOMPurify not loaded, domPurifyOptions ignored'); }",
                $view::POS_END
            );
        }

        // Prepare element IDs
        $widgetId = $this->id;
        $inputId = $this->inputId;
        $containerId = $this->containerOptions['id'];

        // Add the "JSONEditor" instance to the global window object, otherwise the instance is only available in "ready()" function scope
        $widgetJs = "window.{$widgetId} = new JSONEditor(document.getElementById('{$containerId}'), {$clientOptions});\n";
        // Add the "JSONEditor" instance to the global window.jsonEditors array.
        $widgetJs .= "if (!window.jsonEditors) { window.jsonEditors = []; } window.jsonEditors.push(window.{$widgetId});";

        $readyFunction = '';
        $readyFunction .= "{$widgetId}.on('change', function() { document.getElementById('{$inputId}').value = JSON.stringify({$widgetId}.getValue()); });\n";
        if ($this->disabled) {
            // Disabled current added json editor
            $readyFunction .= "window['$widgetId'].disable()";
        }
        $widgetJs .= "{$widgetId}.on('ready', function() {\n{$readyFunction}\n});";

        // Register js code
        $view->registerJs($widgetJs, $view::POS_READY);

        $this->registerAdditionalLanguages();

        parent::run();
    }

    /**
     * Returns JsonSchema meta-schema
     *
     * @return mixed|null
     */
    public static function metaSchema()
    {
        $metaSchema = file_get_contents(\Yii::getAlias(__DIR__ . '/meta_schema.json'));
        return Json::decode($metaSchema);
    }

    /**
     * for the translated editor options, we create a php array and encode it after(!) the Yii::t() calls to get properly encoded string-values
     *
     * @return string
     */
    protected function getTranslatedEditorOptsJson()
    {

        $labels = [
            'button_add_row_title' => \Yii::t('json-editor', 'Add {{0}}', [], $this->language),
            'button_collapse' => \Yii::t('json-editor', 'Collapse', [], $this->language),
            'button_copy_row_title_short' => \Yii::t('json-editor', 'Copy', [], $this->language),
            'button_delete_all' => \Yii::t('json-editor', 'All', [], $this->language),
            'button_delete_all_title' => \Yii::t('json-editor', 'Delete All', [], $this->language),
            'button_delete_last' => \Yii::t('json-editor', 'Last {{0}}', [], $this->language),
            'button_delete_last_title' => \Yii::t('json-editor', 'Delete Last {{0}}', [], $this->language),
            'button_delete_node_warning' => \Yii::t('json-editor', 'Are you sure you want to remove this node?', [], $this->language),
            'button_delete_row_title' => \Yii::t('json-editor', 'Delete {{0}}', [], $this->language),
            'button_delete_row_title_short' => \Yii::t('json-editor', 'Delete', [], $this->language),
            'button_expand' => \Yii::t('json-editor', 'Expand', [], $this->language),
            'button_move_down_title' => \Yii::t('json-editor', 'Move down', [], $this->language),
            'button_move_up_title' => \Yii::t('json-editor', 'Move up', [], $this->language),
            'button_object_properties' => \Yii::t('json-editor', 'Object Properties', [], $this->language),
            'choices_placeholder_text' => \Yii::t('json-editor', 'Start typing to add value', [], $this->language),
            'default_array_item_title' => \Yii::t('json-editor', 'item', [], $this->language),
            'error_additionalItems' => \Yii::t('json-editor', 'No additional items allowed in this array', [], $this->language),
            'error_additional_properties' => \Yii::t('json-editor', 'No additional properties allowed, but property {{0}} is set', [], $this->language),
            'error_anyOf' => \Yii::t('json-editor', 'Value must validate against at least one of the provided schemas', [], $this->language),
            'error_date' => \Yii::t('json-editor', 'Date must be in the format {{0}}', [], $this->language),
            'error_datetime_local' => \Yii::t('json-editor', 'Datetime must be in the format {{0}}', [], $this->language),
            'error_dependency' => \Yii::t('json-editor', 'Must have property {{0}}', [], $this->language),
            'error_disallow' => \Yii::t('json-editor', 'Value must not be of type {{0}}', [], $this->language),
            'error_disallow_union' => \Yii::t('json-editor', 'Value must not be one of the provided disallowed types', [], $this->language),
            'error_enum' => \Yii::t('json-editor', 'Value must be one of the enumerated values', [], $this->language),
            'error_hostname' => \Yii::t('json-editor', 'The hostname has the wrong format', [], $this->language),
            'error_invalid_epoch' => \Yii::t('json-editor', 'Date must be greater than 1 January 1970', [], $this->language),
            'error_ipv4' => \Yii::t('json-editor', 'Value must be a valid IPv4 address in the form of 4 numbers between 0 and 255, separated by dots', [], $this->language),
            'error_ipv6' => \Yii::t('json-editor', 'Value must be a valid IPv6 address', [], $this->language),
            'error_maxItems' => \Yii::t('json-editor', 'Value must have at most {{0}} items', [], $this->language),
            'error_maxLength' => \Yii::t('json-editor', 'Value must be at most {{0}} characters long', [], $this->language),
            'error_maxProperties' => \Yii::t('json-editor', 'Object must have at most {{0}} properties', [], $this->language),
            'error_maximum_excl' => \Yii::t('json-editor', 'Value must be less than {{0}}', [], $this->language),
            'error_maximum_incl' => \Yii::t('json-editor', 'Value must be at most {{0}}', [], $this->language),
            'error_minItems' => \Yii::t('json-editor', 'Value must have at least {{0}} items', [], $this->language),
            'error_minLength' => \Yii::t('json-editor', 'Value must be at least {{0}} characters long', [], $this->language),
            'error_minProperties' => \Yii::t('json-editor', 'Object must have at least {{0}} properties', [], $this->language),
            'error_minimum_excl' => \Yii::t('json-editor', 'Value must be greater than {{0}}', [], $this->language),
            'error_minimum_incl' => \Yii::t('json-editor', 'Value must be at least {{0}}', [], $this->language),
            'error_multipleOf' => \Yii::t('json-editor', 'Value must be a multiple of {{0}}', [], $this->language),
            'error_not' => \Yii::t('json-editor', 'Value must not validate against the provided schema', [], $this->language),
            'error_notempty' => \Yii::t('json-editor', 'Value required', [], $this->language),
            'error_notset' => \Yii::t('json-editor', 'Property must be set', [], $this->language),
            'error_oneOf' => \Yii::t('json-editor', 'Value must validate against exactly one of the provided schemas. It currently validates against {{0}} of the schemas.', [], $this->language),
            'error_pattern' => \Yii::t('json-editor', 'Value must match the pattern {{0}}', [], $this->language),
            'error_required' => \Yii::t('json-editor', 'Object is missing the required property \"{{0}}\"', [], $this->language),
            'error_time' => \Yii::t('json-editor', 'Time must be in the format {{0}}', [], $this->language),
            'error_type' => \Yii::t('json-editor', 'Value must be of type {{0}}', [], $this->language),
            'error_type_union' => \Yii::t('json-editor', 'Value must be one of the provided types', [], $this->language),
            'error_uniqueItems' => \Yii::t('json-editor', 'Array must have unique items', [], $this->language),
            'flatpickr_clear_button' => \Yii::t('json-editor', 'Clear', [], $this->language),
            'flatpickr_toggle_button' => \Yii::t('json-editor', 'Toggle', [], $this->language),
            'flysystem_opener_select' => \Yii::t('json-editor', 'Select file', [], $this->language),
            'flysystem_opener_clear' => \Yii::t('json-editor', 'Remove file', [], $this->language),
        ];

        return Json::encode($labels);

    }

    /**
     * Register additional languages via app language
     */
    public function registerAdditionalLanguages()
    {

        $view = $this->getView();
        $view->registerJs("
JSONEditor.defaults.languages['" . $this->language . "'] = " . $this->getTranslatedEditorOptsJson() . ";
JSONEditor.defaults.language = '" . $this->language . "';",
            \yii\web\View::POS_READY,
            'json-editor'
        );
    }
}

?>
