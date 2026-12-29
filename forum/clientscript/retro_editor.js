// Minimal BBcode editor shim for retro vB2/vB3 styles 20 and 21.
// Exposes vB_Editor['<editorid>'] with handle_bbcode_button() + prepare_submit()
// so the inline button toolbar works without CKEditor.

if (typeof window.vB_Editor === 'undefined') { window.vB_Editor = {}; }

window.retroEditorInit = function(editorid) {
    if (window.vB_Editor[editorid]) { return; }
    var taid = editorid + '_textarea';
    window.vB_Editor[editorid] = {
        obj_ta: null,
        _undoStack: [],
        _redoStack: [],
        init_ta: function() {
            if (!this.obj_ta) { this.obj_ta = document.getElementById(taid); }
            return this.obj_ta;
        },
        handle_bbcode_button: function(tag, opt) {
            var ta = this.init_ta();
            if (!ta) { return; }
            this._undoStack.push(ta.value);
            this._redoStack = [];
            ta.focus();
            var open = '[' + tag + (opt ? '=' + opt : '') + ']';
            var close = '[/' + tag + ']';
            if (typeof ta.selectionStart !== 'undefined') {
                var sel = ta.value.substring(ta.selectionStart, ta.selectionEnd);
                var pre = ta.value.substring(0, ta.selectionStart);
                var post = ta.value.substring(ta.selectionEnd);
                ta.value = pre + open + sel + close + post;
                var cur = pre.length + open.length + sel.length + close.length;
                ta.setSelectionRange(cur, cur);
            } else {
                ta.value += open + close;
            }
        },
        color_popup: function() {
            var color = prompt('Enter color (e.g. red, #ff0000):', '');
            if (color && color.length) { this.handle_bbcode_button('color', color); }
        },
        font_select: function(sel) {
            var val = sel.value;
            sel.selectedIndex = 0;
            if (val) { this.handle_bbcode_button('font', val); }
        },
        size_select: function(sel) {
            var val = sel.value;
            sel.selectedIndex = 0;
            if (val) { this.handle_bbcode_button('size', val); }
        },
        email: function() {
            var addr = prompt('Enter email address:', '');
            if (addr !== null && addr.length) { this.handle_bbcode_button('email', addr); }
        },
        unlink: function() {
            var ta = this.init_ta();
            if (!ta) { return; }
            var s = ta.selectionStart, e = ta.selectionEnd;
            var sel = ta.value.substring(s, e);
            sel = sel.replace(/\[url(?:=[^\]]+)?\]/gi, '').replace(/\[\/url\]/gi, '');
            this._undoStack.push(ta.value);
            this._redoStack = [];
            ta.value = ta.value.substring(0, s) + sel + ta.value.substring(e);
            ta.setSelectionRange(s, s + sel.length);
            ta.focus();
        },
        do_undo: function() {
            if (!this._undoStack.length) { return; }
            var ta = this.init_ta();
            if (!ta) { return; }
            this._redoStack.push(ta.value);
            ta.value = this._undoStack.pop();
        },
        do_redo: function() {
            if (!this._redoStack.length) { return; }
            var ta = this.init_ta();
            if (!ta) { return; }
            this._undoStack.push(ta.value);
            ta.value = this._redoStack.pop();
        },
        open_smilie_window: function() {
            var url = 'misc.php?do=getsmilies&editorid=' + encodeURIComponent(editorid);
            window.open(url, 'smilies', 'width=480,height=480,scrollbars=yes,resizable=yes');
        },
        resize: function(grow) {
            var ta = this.init_ta();
            if (!ta) { return; }
            var h = ta.offsetHeight || 100;
            ta.style.height = Math.max(50, h + (grow ? 40 : -40)) + 'px';
        },
        init_smilies: function() {
            if (window.retroInitSmilies) { window.retroInitSmilies(editorid); }
        },
        prepare_submit: function(subject, minchars) {
            var ta = this.init_ta();
            if (!ta) { return true; }
            if (ta.value.length < minchars) {
                alert('Message is too short. Minimum is ' + minchars + ' characters.');
                return false;
            }
            return true;
        },
        insert_smilie: function(smilietext) {
            var ta = this.init_ta();
            if (!ta) { return; }
            this._undoStack.push(ta.value);
            this._redoStack = [];
            var text = smilietext + ' ';
            if (typeof ta.selectionStart !== 'undefined') {
                var s = ta.selectionStart, e = ta.selectionEnd;
                ta.value = ta.value.substring(0, s) + text + ta.value.substring(e);
                ta.setSelectionRange(s + text.length, s + text.length);
            } else {
                ta.value += text;
            }
            ta.focus();
        }
    };
    // init smilies after the editor object is ready
    window.retroInitSmilies(editorid);
};

window.retroInitSmilies = function(editorid) {
    var box = document.getElementById(editorid + '_smiliebox');
    if (!box) { return; }
    var imgs = box.getElementsByTagName('img');
    for (var i = 0; i < imgs.length; i++) {
        (function(img) {
            img.style.cursor = 'pointer';
            img.addEventListener('click', function() {
                if (window.vB_Editor && window.vB_Editor[editorid]) {
                    window.vB_Editor[editorid].insert_smilie(img.alt);
                }
            });
        })(imgs[i]);
    }
};
