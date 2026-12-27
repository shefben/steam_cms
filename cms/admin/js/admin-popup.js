/* Pop-ups of admin pages, see admin_popup.php. */

/* Shows a message; one in a pop-up is scrolled into view, as the pop-up may be longer than the window. */
function adminSay($message, text) {
    $message.text(text);
    if (text && $message.closest('.cms-popup').length) $message[0].scrollIntoView({ block: 'nearest' });
    return $message;
}

/* Sends a change; fields: an object, a serialized form, or FormData with files. Gives a promise of the answer; when refused, its message is shown in $message. */
function adminPost(url, fields, csrfToken, $message) {
    var result = $.Deferred();
    $message.text('');
    var files = fields instanceof FormData;
    if (files) fields.append('csrf_token', csrfToken);
    else fields = typeof fields === 'string' ? fields + '&csrf_token=' + encodeURIComponent(csrfToken) : $.extend({ csrf_token: csrfToken }, fields);
    $.ajax({ url: url, method: 'POST', data: fields, dataType: 'json', processData: !files, contentType: files ? false : 'application/x-www-form-urlencoded; charset=UTF-8' }).done(result.resolve).fail(function (xhr) {
        adminSay($message, (xhr.responseJSON && xhr.responseJSON.message) || window.CMS_POPUP_FAILED);
        result.reject();
    });
    return result.promise();
}

/* Escape closes the pop-up on top, which is the last in the page. One handler for all: with one for each, the
   next pop-up would find itself on top as soon as the first is closed. */
$(document).on('keydown', function (e) {
    var close = e.key === 'Escape' && $('.cms-popup:visible').last().data('close');
    if (close) close();
});

/* The pop-up in <template id="...">. Closes on a click outside, on Escape and with buttons of the class
   cms-popup-close. A template, and then in the body: one admin theme rebuilds the forms of its pages and
   shows the content in a window that would cut the pop-up off. */
function adminPopup(id) {
    var $popup = $(document.getElementById(id).content.firstElementChild).appendTo('body'), opener = null;
    function close() {
        if (!$popup.is(':visible')) return;
        $popup.hide().trigger('popup:close');
        if (opener) opener.focus();
    }
    $popup.on('mousedown', function (e) { if (e.target === this) close(); });
    $popup.on('click', '.cms-popup-close', close);
    $popup.on('click', '[data-tick]', function () {
        $(this).closest('fieldset').find('input[name=all]').prop('checked', false).trigger('change')
            .end().find('input[name="perm[]"]').prop('checked', $(this).data('tick') === 1);
    });
    // "all" stands for every permission, so the single ones cannot be chosen beside it.
    $popup.on('change', 'input[name=all]', function () {
        var $single = $(this).closest('fieldset').find('input[name="perm[]"]').prop('disabled', this.checked);
        if (this.checked) $single.prop('checked', true);
    });
    $popup.data('close', close);
    return {
        $: $popup,
        close: close,
        open: function () {
            opener = document.activeElement;
            $popup.find('.cms-popup-message').text('');
            // Behind all others in the page, and so on top of them.
            $popup.appendTo('body').css('display', 'flex').find('.cms-popup-box').scrollTop(0);
            var $fields = $popup.find('input:not([type=hidden]):not([readonly]),select,textarea').filter(':visible');
            ($fields.length ? $fields : $popup.find('button:visible')).first().trigger('focus');
        }
    };
}

/* Ticks the permissions of a stored list ("all" or a comma list). */
function adminTickPermissions($form, stored) {
    $form.find('input[name=all]').prop('checked', stored === 'all').trigger('change');
    var list = (stored || '').split(',').map(function (name) { return name.trim(); });
    $form.find('input[name="perm[]"]').each(function () {
        this.checked = stored === 'all' || list.indexOf(this.value) >= 0;
    });
}

/* A table whose rows, paging and data come from the page itself with ajax=1. table.loaded(answer), if
   set, is called after each load, for what else the page shows. With csrfToken the parameters are sent by POST, as
   action=list and filters: for a search that must not be in addresses, which servers log and browsers keep. */
function adminTable(url, $body, parameters, csrfToken) {
    var table = { page: 1, rows: {}, request: 0 };
    table.use = function (rows) {
        table.rows = {};
        rows.forEach(function (row) { table.rows[row.id] = row; });
    };
    table.load = function (page) {
        var mine = ++table.request;
        var sent = parameters ? parameters() : {};
        $.ajax({ url: url, method: csrfToken ? 'POST' : 'GET', dataType: 'json', data: csrfToken ? { action: 'list', ajax: 1, page: page, filters: sent, csrf_token: csrfToken } : $.extend({ ajax: 1, page: page }, sent) }).done(function (res) {
            if (mine !== table.request) return;   // a later request is on its way
            $body.html(res.tbody);
            $('.pagination').replaceWith(res.pagination);
            table.page = res.page;
            table.use(res.rows);
            if (table.loaded) table.loaded(res);
        }).fail(function () { if (mine === table.request) location.reload(); });
    };
    $(document).on('click', '.pagination [data-page]', function (e) {
        e.preventDefault();
        table.load($(this).data('page'));
    });
    return table;
}
