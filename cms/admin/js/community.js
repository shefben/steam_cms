/* Shared by the community pages, see cms/community_view.php. After admin-popup.js. */

/* Says how something went: in the pop-up that is open on top, if any, as the page lies behind it, else on the
   page. Gives the place. */
function communitySay(text) {
    var $said = $('.cms-popup:visible').last().find('.cms-popup-message').first(), $page = $('#pageMessage').text('');
    return adminSay($said.length ? $said : $page, text);
}

/* A pop-up with one form, which is sent once and then closed. done(answer) follows. fields(form), if given,
   returns what is sent instead of the whole form. */
function communityForm(id, url, csrf, done, fields) {
    var popup = adminPopup(id), $form = popup.$.find('form').last(), sending = false;
    $form.on('submit', function (e) {
        e.preventDefault();
        if (sending) return;
        var $large = $form.find('input[type=file][data-bytes]').filter(function () { return this.files.length && this.files[0].size > $(this).data('bytes'); });
        if ($large.length) return void adminSay(popup.$.find('.cms-popup-message'), $large.data('tooLarge'));
        sending = true;
        adminPost(url, fields ? fields($form[0]) : $form.serialize(), csrf, popup.$.find('.cms-popup-message'))
            .done(function (answer) { popup.close(); done(answer); })
            .always(function () { sending = false; });
    });
    $form.on('change', 'input[type=file]', function () { popup.$.find('.cms-popup-message').text(''); });   // it was about the file before
    popup.form = $form[0];
    return popup;
}

/* The fields in $box whose value is not the one they came with, as fields[name] for the page: the rest may have
   been changed by somebody else meanwhile. */
function communityChanged($box) {
    var changed = {};
    $box.find('input,select,textarea').each(function () {
        var before = this.options ? $(this).find('option[selected]').val() : this.defaultValue;
        if (this.value !== before) changed['fields[' + this.name + ']'] = this.value;
    });
    return changed;
}

/* The buttons of cms_community_ask_button(): ask, with a reason, and then send. done(answer, fields) follows.
   Returns a function that asks for a button that is not made by PHP. */
function communityAsk(url, csrf, done) {
    var ask = null, popup = communityForm('askPopup', url, csrf, function (answer) { done(answer, ask.fields); }, function (form) {
        var more = { reason: form.reason.value, confirmed: form.confirmed.checked ? 1 : 0 };
        if (ask.also) more.also = form.also.checked ? 1 : 0;
        if (ask.days !== undefined) $.extend(more, form.no_end.checked ? { no_end: 1 } : { days: form.days.value });
        return $.extend(more, ask.fields);
    }), form = popup.form;
    $(form.no_end).on('change', function () { form.days.disabled = this.checked; });
    function open(what) {
        ask = what;
        form.reset();
        form.confirmed.required = !!ask.confirm;
        popup.$.find('h3').text(ask.title);
        popup.$.find('.ask-text').text(ask.text || '').toggle(!!ask.text);
        popup.$.find('.ask-warning').text(ask.warning || '').toggle(!!ask.warning);
        popup.$.find('.ask-confirm').toggle(!!ask.confirm).find('span').text(ask.confirm || '');
        popup.$.find('.ask-also').toggle(!!ask.also).find('span').text(ask.also || '');
        popup.$.find('.ask-days').toggle(ask.days !== undefined);
        popup.$.find('.ask-no-end').toggle(ask.days === 0);
        form.days.disabled = ask.days === undefined;
        form.days.required = true;
        if (ask.days) form.days.max = ask.days; else form.days.removeAttribute('max');
        popup.$.find('[type=submit]').text(ask.button);
        popup.open();
    }
    $(document).on('click', '.communityAsk', function () { open($(this).data('ask')); });
    return open;
}

/* The pop-up with the details of one row, which the page gives as name and details for ajax=1 and query. $said is
   its place for messages, as those of the page lie behind it. */
function communityDetails(id, url) {
    var popup = adminPopup(id), request = 0, details = { popup: popup, answer: null, query: null, $said: popup.$.find('.cms-popup-message') };
    popup.$.on('popup:close', function () { request++; });
    details.open = function (query, afterChange) {
        var mine = ++request;
        details.query = query;
        $.get(url, $.extend({ ajax: 1 }, query), null, 'json').done(function (answer) {
            if (mine !== request) return;   // closed, or another one was opened meanwhile
            details.answer = answer;
            if (!afterChange) $('#pageMessage').add(details.$said).text('');   // else they say what was done
            popup.$.find('h3').first().text(answer.name);
            popup.$.find('.cms-community-details').html(answer.details);
            if (!popup.$.is(':visible')) popup.open();
        }).fail(function (xhr) {
            if (mine !== request) return;
            popup.close();
            communitySay((xhr.responseJSON && xhr.responseJSON.message) || window.CMS_POPUP_FAILED);
        });
    };
    /* After a change: show it, if the pop-up is still open. */
    details.reload = function () { if (popup.$.is(':visible')) details.open(details.query, true); };
    return details;
}

/* Rows that can be ticked (.communityPick, with #pickAll in the head of the table) and buttons of the class
   communityBulk, which ask once for all of them. ask: function of communityAsk(). */
function communityBulk($body, ask) {
    var $buttons = $('.communityBulk'), $all = $('#pickAll');
    function chosen() { return $body.find('.communityPick:checked').map(function () { return this.value; }).get(); }
    function update() { $buttons.prop('disabled', !chosen().length); }
    $body.on('change', '.communityPick', update);
    $all.on('change', function () { $body.find('.communityPick').prop('checked', this.checked); update(); });
    $buttons.on('click', function () {
        var what = $(this).data('ask'), ids = chosen();
        ask($.extend({}, what, { title: what.title.replace('%s', ids.length), fields: $.extend({ ids: ids.join(',') }, what.fields) }));
    });
    update();
    /* For table.loaded: nothing is ticked any more. */
    return function () { $all.prop('checked', false); update(); };
}

/* The table of cms_community_settings(): each setting has its own pop-up, made when it is opened, so that it shows
   what is stored now. A value with risks has to be confirmed. done(answer) follows. */
function communitySettings(url, csrf, done) {
    var popup = communityForm('settingPopup', url, csrf, done, function (form) {
        return { action: 'setting', key: form.key.value, value: form.value.value, confirmed: form.confirmed.checked ? 1 : 0, reason: form.reason.value };
    }), $fields = popup.$.find('#settingFields'), risks = {};
    function update() {
        var risk = risks[popup.form.value.value] || '';
        $fields.find('.cms-community-warning').text(risk).prop('hidden', !risk);
        $fields.find('.setting-confirm').prop('hidden', !risk);
        popup.form.confirmed.checked = false;
        popup.form.confirmed.required = !!risk;
    }
    $(document).on('click', '.settingBtn', function () {
        $('#pageMessage').text('');
        $.get(url, { ajax: 1, setting: $(this).data('key') }, null, 'json').done(function (answer) {
            risks = answer.risks;
            popup.$.find('h3').text(answer.name);
            $fields.html(answer.fields);
            popup.form.reason.value = '';
            update();
            popup.open();
        }).fail(function (xhr) { communitySay((xhr.responseJSON && xhr.responseJSON.message) || window.CMS_POPUP_FAILED); });
    });
    $fields.on('change', '[name=value]', update);
}

/* Lets the children of list (with data-id) be dragged into another order, which is sent as ids with fields.
   handle: the part to drag by, or null for all of it. failed() should show the stored order again. */
function communityOrder(list, handle, url, csrf, fields, $message, failed) {
    var sortable = new Sortable(list, { handle: handle, filter: 'button', preventOnFilter: false, animation: 150, onEnd: function (e) {
        if (e.oldIndex === e.newIndex) return;
        // One at a time: two orders on their way could arrive the wrong way round.
        sortable.option('disabled', true);
        adminPost(url, $.extend({ ids: $(list).children('[data-id]').map(function () { return $(this).data('id'); }).get().join(',') }, fields), csrf, $message)
            .fail(failed).always(function () { sortable.option('disabled', false); });
    } });
    return sortable;
}
