// Half-Life 2: Deathmatch Map Making Contest entry form (map_contest.php).
// Each of the three pages is sent with AJAX; the server keeps them in the
// session and stores the entry when page 3 is submitted.
$(function () {
    var endpoint = 'map_contest.php?ajax=1';

    function showPage(n) {
        $('.mc-page').hide();
        $(n === 'done' ? '#mc-done' : '#mc-page' + n).show();
        $('#mc-msg').hide();
        window.scrollTo(0, 0);
    }
    function showError(msg) {
        $('#mc-msg').text(msg || 'Something went wrong, please try again.').show();
        window.scrollTo(0, 0);
    }
    function handle(res, next) {
        if (res && res.ok) {
            showPage(next);
        } else {
            showError(res && res.error);
            if (res && res.page) {
                showPage(res.page);
                showError(res.error);
            }
        }
    }
    function send(url, data, progress, cb) {
        $.ajax({
            url: url, method: 'POST', data: data, dataType: 'json',
            processData: !(data instanceof FormData), contentType: data instanceof FormData ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
            xhr: function () {
                var x = $.ajaxSettings.xhr();
                if (progress && x.upload) {
                    x.upload.onprogress = function (e) {
                        if (e.lengthComputable) { progress.show().val(e.loaded / e.total * 100); }
                    };
                }
                return x;
            }
        }).done(function (res) {
            if (progress) { progress.hide(); }
            cb(res);
        }).fail(function (xhr) {
            if (progress) { progress.hide(); }
            showError(xhr.status === 413 ? 'The files are too large for this server.' : null);
        });
    }

    $('#mc-form1').on('submit', function (e) {
        e.preventDefault();
        send(endpoint + '&page=1', $(this).serialize(), null, function (res) { handle(res, 2); });
    });

    $('#mc-form2').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        var btn = $(this).find('.submit-btn').prop('disabled', true);
        send(endpoint + '&page=2', fd, $('#mapProg'), function (res) {
            btn.prop('disabled', false);
            handle(res, 3);
        });
    });

    $('#mc-form3').on('submit', function (e) {
        e.preventDefault();
        if (!confirm('Are you sure you want to submit your entry? This action cannot be undone.')) {
            return;
        }
        var btn = $(this).find('.submit-btn').prop('disabled', true);
        send(endpoint + '&page=3', $(this).serialize(), null, function (res) {
            btn.prop('disabled', false);
            handle(res, 'done');
        });
    });

    $('.mc-prev').on('click', function (e) {
        e.preventDefault();
        showPage($(this).data('prev'));
    });

    // Screenshots upload as soon as they are picked (up to 3).
    $('#ss-upload').on('change', function () {
        var files = this.files;
        for (var i = 0; i < files.length; i++) {
            if ($('#shotList .shot').length >= 3) { showError('Maximum 3 screenshots'); break; }
            (function (f) {
                var box = $('<div class="shot"><progress value="0" max="100"></progress></div>').appendTo('#shotList');
                var fd = new FormData();
                fd.append('screenshot', f);
                send(endpoint + '&action=screen', fd, box.find('progress'), function (res) {
                    if (res && res.ok) {
                        var rm = $('<button type="button" class="remove">&times;</button>').on('click', function () {
                            $.post(endpoint + '&action=remove_screen', { name: res.name }, function () { box.remove(); });
                        });
                        box.empty().append($('<img>').attr('src', res.url)).append(rm);
                    } else {
                        box.remove();
                        showError(res && res.error);
                    }
                });
            })(files[i]);
        }
        $(this).val('');
    });
});
