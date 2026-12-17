<?php
/**
 * Rotating large capsule shown in an iframe on the 2006+ store home pages
 * (single_large_capsule.php, multi_app_large_capsule.php).
 *
 * The 2006 themes have to work in the browsers of their day (IE5.5/6,
 * Netscape 7, Firefox 1.x), so this page is HTML 4.01 with a table layout,
 * ES3 script and DOM0 events: no flexbox, box-sizing, vh units, const/let,
 * arrow functions, forEach, classList, textContent or addEventListener.
 * CSS3 touches (rounded corners, shadows, object-fit) stay as extras newer
 * browsers draw and older ones ignore.
 *
 * Expects: $capsule_title (string), $json (JSON array of
 * {img, title, price, url}).
 */
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title><?php echo htmlspecialchars($capsule_title); ?></title>
<style type="text/css">
body{margin:0;padding:0;background:#1b1b1b;font:14px Verdana,"Trebuchet MS",sans-serif;color:#d0d0d0;}

/* 589x267 outside, 1px border - content-box sizes below */
#capsule{
    position:relative;width:587px;height:265px;overflow:hidden;
    border:1px solid #3a3a3a;background:#2f2f2f;
    border-radius:6px;box-shadow:inset 0 2px 3px rgba(0,0,0,.6);
}

/* image area: 215px including its bottom border */
#capArea{position:relative;width:587px;height:214px;overflow:hidden;cursor:pointer;cursor:hand;
         border-bottom:1px solid #1e1e1e;}
#capImg{display:block;width:587px;height:214px;border:0;
        object-fit:cover;object-position:center top;}

/* faint specks from the SWF; filter is the IE5.5-8 opacity. IE before 8 has
   no data: URIs and simply draws nothing here; clicks go to #capArea. */
#snow{position:absolute;top:0;left:0;width:587px;height:214px;
      background:url("data:image/gif;base64,R0lGODlhAQABAPAAAP///wAAACwAAAAAAQABAEACAkQBADs=") repeat;
      opacity:.12;filter:alpha(opacity=12);}

/* bottom rail: dots | title | price, 52px high */
#rail{width:587px;height:52px;border-collapse:collapse;}
#rail td{padding:0;vertical-align:middle;white-space:nowrap;}
#dots{padding-left:10px !important;}
#dotRow td{padding:0 6px 0 0;}
.dot{width:33px;height:20px;background:#505050;cursor:pointer;cursor:hand;
     opacity:.45;filter:alpha(opacity=45);border-radius:3px;font-size:1px;line-height:1px;}
.dot_active{background:#8f8f8f;opacity:1;filter:none;box-shadow:0 0 0 1px #fff;}
#titleCell{width:100%;}
#title{overflow:hidden;white-space:nowrap;text-overflow:ellipsis;width:auto;margin-left:6px;
       color:#bfc4c9;font:16px "Trebuchet MS",sans-serif;}
#price{padding-right:10px !important;color:#c9d0d6;font:bold 20px "Trebuchet MS",sans-serif;}
</style>
</head>
<body>
<div id="capsule">
    <div id="capArea"><img id="capImg" src="../images/_spacer.gif" width="587" height="214" alt="Game Screenshot"><div id="snow"></div></div>
    <table id="rail" cellspacing="0" cellpadding="0" border="0"><tr>
        <td id="dots"><table cellspacing="0" cellpadding="0" border="0"><tbody><tr id="dotRow"></tr></tbody></table></td>
        <td id="titleCell"><div id="title"></div></td>
        <td id="price"></td>
    </tr></table>
</div>

<script type="text/javascript">
var data = <?php echo $json; ?>;
var cur = 0, timer = null, dots = [];
var img = document.getElementById('capImg');
var area = document.getElementById('capArea');

function setText(el, text) {
    while (el.firstChild) { el.removeChild(el.firstChild); }
    el.appendChild(document.createTextNode(text));
}

function show(i) {
    var o = data[i];
    img.onerror = function () { img.style.visibility = 'hidden'; };
    img.onload = function () { img.style.visibility = 'visible'; };
    img.src = o.img;
    area.onclick = function () { window.open(o.url, '_parent'); };
    setText(document.getElementById('title'), o.title);
    setText(document.getElementById('price'), o.price);
    dots[cur].className = 'dot';
    dots[i].className = 'dot dot_active';
    cur = i;
}
function next() { show((cur + 1) % data.length); }
function reset() {
    clearInterval(timer);
    timer = setInterval(next, 5000);
}

// one closure per dot: ES3 has no block scope
function dotClick(i) {
    return function () { show(i); reset(); };
}
// insertCell: IE5/6 will not render cells added with appendChild
var dotRow = document.getElementById('dotRow');
for (var i = 0; i < data.length; i++) {
    var d = document.createElement('div');
    d.className = 'dot';
    d.onclick = dotClick(i);
    dotRow.insertCell(-1).appendChild(d);
    dots[i] = d;
}

if (data.length > 0) {
    show(0);
    timer = setInterval(next, 5000);
}

// left/right arrow keys (handy for testing)
document.onkeydown = function (e) {
    var k = (e || window.event).keyCode;
    if (k === 39) { next(); reset(); }
    if (k === 37) { show((cur - 1 + data.length) % data.length); reset(); }
};
</script>
</body>
</html>
