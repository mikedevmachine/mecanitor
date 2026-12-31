/* Editor de listas (galerias, moradas, menu…), escolha de imagens e importador. */
(function ($) {
  'use strict';
  var pick = function (multiple, done) {
    var frame = wp.media({ title: 'Escolher imagem', library: { type: 'image' }, multiple: multiple });
    frame.on('select', function () { done(frame.state().get('selection').toJSON()); });
    frame.open();
  };
  var thumb = function (a) { return (a.sizes && (a.sizes.thumbnail || a.sizes.medium) || a).url; };
  var el = function (tag, props, kids) {
    var node = Object.assign(document.createElement(tag), props || {});
    (kids || []).forEach(function (k) { node.append(k); });
    return node;
  };

  document.querySelectorAll('.mec-image').forEach(function (box) {
    var input = box.querySelector('input'), img = box.querySelector('img');
    box.querySelector('.mec-pick').addEventListener('click', function () {
      pick(false, function (list) { input.value = list[0].id; img.src = (list[0].sizes && list[0].sizes.medium || list[0]).url; img.hidden = false; });
    });
    box.querySelector('.mec-clear').addEventListener('click', function () { input.value = 0; img.hidden = true; });
  });

  document.querySelectorAll('.mec-rows').forEach(function (root) {
    var store = root.querySelector('input[type=hidden]');
    var schema = JSON.parse(root.dataset.schema), multi = root.dataset.multi;
    var list = el('div', { className: 'mec-list' });
    var save = function () {
      store.value = JSON.stringify(Array.from(list.children).map(function (r) {
        var copy = Object.assign({}, r.mecData); delete copy._thumb; return copy;
      }));
    };
    var nameOf = function (d) {
      var keys = Object.keys(schema).filter(function (k) { return schema[k].type === 'text' || schema[k].type === 'textarea'; });
      return keys.map(function (k) { return d[schema[k].i18n ? k + '_pt' : k]; }).filter(Boolean).slice(0, 3).join(' · ') || '(sem texto)';
    };
    var input = function (row, field, name) {
      var node, data = row.mecData;
      if (field.type === 'textarea') node = el('textarea', { rows: 4, value: data[name] || '' });
      else if (field.type === 'select') {
        node = el('select', {}, Object.keys(field.options).map(function (k) { return el('option', { value: k, textContent: field.options[k] }); }));
        if (!data[name]) data[name] = Object.keys(field.options)[0];
        node.value = data[name];
      } else if (field.type === 'checkbox') node = el('input', { type: 'checkbox', checked: !!Number(data[name] || 0) });
      else node = el('input', { type: 'text', value: data[name] || '' });
      node.addEventListener('input', function () {
        data[name] = field.type === 'checkbox' ? (node.checked ? 1 : 0) : node.value;
        row.mecTitle.textContent = nameOf(data); save();
      });
      return node;
    };
    var body = function (row) {
      var box = el('div', { className: 'mec-body' });
      Object.keys(schema).forEach(function (key) {
        var field = schema[key], cells;
        if (field.type === 'image') {
          var change = el('button', { type: 'button', className: 'button', textContent: 'Trocar imagem' });
          change.addEventListener('click', function () {
            pick(false, function (l) { row.mecData[key] = l[0].id; row.mecThumb.src = thumb(l[0]); save(); });
          });
          cells = [change];
        } else {
          cells = (field.i18n ? ['pt', 'en'] : ['']).map(function (lang) {
            return el('label', { className: 'mec-cell' }, (lang ? [el('span', { className: 'mec-tag', textContent: lang.toUpperCase() })] : []).concat(input(row, field, lang ? key + '_' + lang : key)));
          });
        }
        box.append(el('div', { className: 'mec-field' }, [el('div', { className: 'mec-label', textContent: field.label }), el('div', { className: 'mec-pair' }, cells)]));
      });
      return box;
    };
    var add = function (data, open) {
      var row = el('div', { className: 'mec-row' });
      row.mecData = data;
      row.mecTitle = el('span', { className: 'mec-name', textContent: nameOf(data) });
      var edit = el('button', { type: 'button', className: 'button', textContent: 'Editar', ariaExpanded: 'false' });
      var remove = el('button', { type: 'button', className: 'button-link mec-remove', textContent: 'Remover' });
      var head = el('header');
      if (schema.image) { row.mecThumb = el('img', { src: data._thumb || '', alt: '', loading: 'lazy' }); head.append(row.mecThumb); }
      head.append(row.mecTitle, edit, remove);
      row.append(head);
      // Os campos só são criados ao abrir: há galerias com quase cem fotografias.
      edit.addEventListener('click', function () {
        var b = row.querySelector('.mec-body');
        if (b) b.hidden = !b.hidden; else row.append(b = body(row));
        edit.textContent = b.hidden ? 'Editar' : 'Fechar'; edit.ariaExpanded = String(!b.hidden);
      });
      remove.addEventListener('click', function () { row.remove(); save(); });
      list.append(row);
      if (open) edit.click();
    };
    JSON.parse(store.value || '[]').forEach(function (d) { add(d, false); });
    var button = el('button', { type: 'button', className: 'button', textContent: multi ? 'Adicionar fotografias' : 'Adicionar' });
    button.addEventListener('click', function () {
      if (multi) pick(true, function (l) { l.forEach(function (a) { var d = { _thumb: thumb(a) }; d[multi] = a.id; add(d, false); }); save(); });
      else { add({}, true); save(); }
    });
    root.append(list, button);
    $(list).sortable({ handle: 'header', update: save });
    save();
  });

  var start = document.getElementById('mec-import');
  if (start) start.addEventListener('click', async function () {
    var files = JSON.parse(start.dataset.files), bar = document.getElementById('mec-progress'), status = document.getElementById('mec-status');
    var post = async function (data) {
      var res = await fetch(window.ajaxurl, { method: 'POST', body: new URLSearchParams(Object.assign({ _ajax_nonce: start.dataset.nonce }, data)) });
      var json = await res.json();
      if (!json.success) throw new Error(json.data);
      return json.data;
    };
    var retry = async function (data) {
      for (var i = 0; ; i++) { try { return await post(data); } catch (e) { if (i === 2) throw e; await new Promise(function (r) { setTimeout(r, 1500); }); } }
    };
    start.disabled = true; bar.hidden = false; bar.max = files.length + 1;
    try {
      for (var i = 0; i < files.length; i++) {
        status.textContent = 'Imagem ' + (i + 1) + ' de ' + files.length + '. Não feche esta página.';
        await retry({ action: 'mec_import_media', file: files[i] });
        bar.value = i + 1;
      }
      status.textContent = 'A gravar os textos…';
      status.textContent = await retry({ action: 'mec_import_content', overwrite: document.getElementById('mec-overwrite').checked ? 1 : '' });
      bar.value = bar.max;
    } catch (e) {
      status.textContent = 'Parou: ' + e.message + ' Recarregue a página e carregue em Importar para continuar de onde ficou.';
    }
  });
})(jQuery);
