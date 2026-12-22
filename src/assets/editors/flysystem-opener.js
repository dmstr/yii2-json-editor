// file generated with AI assistance: Claude Opus 5.5 - [2026-12-18 07:40:00 UTC]
//
// File picker for the format "flysystem-rest" that opens the file manager of
// "eluhr/yii2-flysystem-widgets" in a modal instead of the selectize search of
// flysystem-rest.js. The stored value is the same: the full path of the file
// ("/content/images/foo.jpg"), so both pickers can be switched at any time
// without touching existing content.
//
// The editor is chosen per application via the global config
//
//   window.FLYSYSTEMRESTCONFIG = { picker: 'opener' }   // default: 'select'
//
// and can be overridden per field in the schema:
//
//   { "type": "string", "format": "flysystem-rest", "picker": "select" }
//
// Contract with the page (rendered once per page, e.g. by the
// JsonEditorFileManagerBridge widget of eluhr/yii2-flysystem-widgets):
//
//   <input type="hidden" data-flysystem-opener-bridge data-modal-id="...">
//   <div class="modal" id="...">  file manager with targetInputId = that input </div>
//
// The file manager writes into the bridge input (dataset.filePath,
// dataset.fileName, dataset.mimeType, dataset.thumbnailUrl) and fires "change".
// All editors of the page share the one bridge: the editor whose button opened
// the modal takes the selection. Without a bridge on the page the editor falls
// back to the "flysystem-rest" picker, so a missing bridge never leaves a field
// without a picker.

(function () {
  var BRIDGE_SELECTOR = '[data-flysystem-opener-bridge]';
  var DEFAULT_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'gif', 'svg', 'png', 'bmp', 'webp'];

  // the editor whose button opened the modal, it receives the next selection
  var activeEditor = null;
  // the bridge element the change listener is attached to; compared by element
  // instead of a flag, so a bridge replaced by a pjax reload gets a listener too
  var listenedBridge = null;

  var findBridge = function () {
    return document.querySelector(BRIDGE_SELECTOR);
  };

  var config = function () {
    return window.FLYSYSTEMRESTCONFIG || {};
  };

  // same format as FsHelper::normalizedFullPath() of the rest api and the
  // "fullPath" that flysystem-rest.js stores: leading slash, no double slashes
  var joinPath = function (path, name) {
    var fullPath = [path || '', name || ''].filter(function (part) {
      return part !== '';
    }).join('/');
    return ('/' + fullPath).replace(/\/{2,}/g, '/');
  };

  var listenOnBridge = function (bridge) {
    if (listenedBridge === bridge) return;
    listenedBridge = bridge;

    bridge.addEventListener('change', function () {
      var editor = activeEditor;
      activeEditor = null;
      if (!editor) return;

      // the path is built from path and name instead of read from the input value,
      // because file manager versions before the path change submit the item uuid there
      editor.applySelection({
        path: joinPath(bridge.dataset.filePath, bridge.dataset.fileName),
        mimeType: bridge.dataset.mimeType || '',
        thumbnailUrl: bridge.dataset.thumbnailUrl || ''
      });
    });

    // closing the modal without a selection must not hand the next one to a stale editor
    // namespaced and rebound, so a replaced bridge does not stack handlers
    $(document)
      .off('hidden.bs.modal.flysystemOpener')
      .on('hidden.bs.modal.flysystemOpener', '#' + bridge.dataset.modalId, function () {
        activeEditor = null;
      });
  };

  if (JSONEditor.defaults.languages.en) {
    JSONEditor.defaults.languages.en.flysystem_opener_select = JSONEditor.defaults.languages.en.flysystem_opener_select || 'Select file';
    JSONEditor.defaults.languages.en.flysystem_opener_clear = JSONEditor.defaults.languages.en.flysystem_opener_clear || 'Remove file';
  }

  var StringEditor = JSONEditor.defaults.editors.string;

  class FlysystemOpenerEditor extends StringEditor {
    setValue (value) {
      if (value === null || value === undefined) {
        value = '';
      }
      if (this.value === value) {
        return;
      }
      this.value = value;
      this.input.value = value;
      this.renderPreview(value, {});
      this.onChange();
    }

    getValue () {
      if (!this.value) {
        this.value = '';
      }
      return this.value;
    }

    register () {
      super.register();
      if (!this.input) return;
      this.input.setAttribute('name', this.formname);
    }

    unregister () {
      super.unregister();
      if (!this.input) return;
      this.input.removeAttribute('name');
    }

    build () {
      if (!this.options.compact) {
        this.header = this.label = this.theme.getFormInputLabel(this.getTitle(), this.isRequired());
      }
      if (this.schema.description) {
        this.description = this.theme.getFormInputDescription(this.translateProperty(this.schema.description));
      }
      if (this.options.infoText) {
        this.infoButton = this.theme.getInfoButton(this.translateProperty(this.options.infoText));
      }
      if (this.options.compact) {
        this.container.classList.add('compact');
      }

      // readonly: the path comes from the file manager only, typing one would
      // store paths that do not exist
      this.input = this.theme.getFormInputField('text');
      this.input.readOnly = true;

      this.selectButton = this.getButton('flysystem_opener_select', 'folder-open', 'flysystem_opener_select');
      this.selectButton.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        this.openFileManager();
      });

      this.clearButton = this.getButton('flysystem_opener_clear', 'delete', 'flysystem_opener_clear');
      this.clearButton.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        this.applySelection({ path: '' });
      });

      if (this.schema.readOnly || this.schema.readonly) {
        this.always_disabled = true;
        this.setButtonsDisabled(true);
      }

      var group = this.theme.getInputGroup
        ? this.theme.getInputGroup(this.input, [this.selectButton, this.clearButton])
        : null;
      if (!group) {
        group = document.createElement('div');
        group.appendChild(this.input);
        group.appendChild(this.selectButton);
        group.appendChild(this.clearButton);
      }

      this.preview = document.createElement('div');
      this.preview.classList.add('flysystem-opener-preview');

      var wrapper = document.createElement('div');
      wrapper.appendChild(group);
      wrapper.appendChild(this.preview);

      this.control = this.theme.getFormControl(this.label, wrapper, this.description, this.infoButton);
      this.container.appendChild(this.control);
    }

    postBuild () {
      super.postBuild();
      this.theme.afterInputReady(this.input);
    }

    apiBaseUrl () {
      var base = (this.schema && this.schema.apiBaseUrl) || config().apiBaseUrl || '/filemanager/api';
      return base.replace(/\/+$/, '');
    }

    streamUrl (path) {
      return this.apiBaseUrl() + '/stream?path=' + encodeURIComponent(path);
    }

    isImage (path, mimeType) {
      if (mimeType) {
        return mimeType.indexOf('image/') === 0;
      }
      var extensions = (config().imageExtensions || DEFAULT_IMAGE_EXTENSIONS).map(function (extension) {
        return extension.toLowerCase();
      });
      return extensions.indexOf(path.split('.').pop().toLowerCase()) !== -1;
    }

    renderPreview (path, meta) {
      if (!this.preview) return;
      this.preview.innerHTML = '';
      if (!path) return;

      if (this.isImage(path, meta.mimeType)) {
        var img = document.createElement('img');
        img.src = meta.thumbnailUrl || this.streamUrl(path);
        img.alt = path;
        img.style.maxWidth = '100px';
        img.style.maxHeight = '70px';
        img.style.marginTop = '5px';
        this.preview.appendChild(img);
      }
    }

    openFileManager () {
      var bridge = findBridge();
      if (!bridge) {
        console.warn('[json-editor] flysystem-opener: no file manager bridge on the page');
        return;
      }
      listenOnBridge(bridge);
      activeEditor = this;
      $('#' + bridge.dataset.modalId).modal('show');
    }

    applySelection (selection) {
      var path = selection.path || '';
      this.value = path;
      this.input.value = path;
      this.renderPreview(path, selection);
      this.is_dirty = true;
      this.onChange(true);
    }

    enable () {
      if (!this.always_disabled) {
        this.setButtonsDisabled(false);
        super.enable();
      }
    }

    disable (always_disabled) {
      if (always_disabled) this.always_disabled = true;
      this.setButtonsDisabled(true);
      super.disable();
    }

    setButtonsDisabled (disabled) {
      if (this.selectButton) this.selectButton.disabled = disabled;
      if (this.clearButton) this.clearButton.disabled = disabled;
    }

    destroy () {
      if (activeEditor === this) activeEditor = null;
      if (this.label && this.label.parentNode) this.label.parentNode.removeChild(this.label);
      if (this.description && this.description.parentNode) this.description.parentNode.removeChild(this.description);
      if (this.control && this.control.parentNode) this.control.parentNode.removeChild(this.control);
      super.destroy();
    }
  }

  JSONEditor.defaults.editors['flysystem-opener'] = FlysystemOpenerEditor;

  // registered after flysystem-rest.js, so this resolver runs first and only
  // takes the fields that are switched to the opener; everything else falls
  // through to the "flysystem-rest" resolver
  JSONEditor.defaults.resolvers.unshift(function (schema) {
    if (schema.type !== 'string' || schema.format !== 'flysystem-rest') {
      return;
    }
    var picker = schema.picker || config().picker || 'select';
    if (picker !== 'opener') {
      return;
    }
    if (!findBridge()) {
      console.warn('[json-editor] flysystem-opener: no file manager bridge on the page, using the flysystem-rest picker');
      return;
    }
    return 'flysystem-opener';
  });
})();
