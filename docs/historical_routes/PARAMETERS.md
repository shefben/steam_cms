# Historical URL parameter reference

Types are inferred from observed values. `enum/string` means the observed set was small; it is not automatically a permanent validation allow-list.

| Parameter | Inferred type | Route shapes | Example values | Distinct observed values |
|---|---|---:|---|---:|
| `a` | enum/string | 25 | ``, `92,219` | 2 |
| `account` | enum/string | 1 | `<email>`, `<email>`, `<email>`, `<free-text>` | 4 |
| `action` | enum/string | 135 | `faq`, `getip`, `bbcode`, `lostpw`, `search`, `signup`, `addlist`, `getinfo` | 20 |
| `advanced` | boolean | 1 | `1` | 1 |
| `app` | integer | 2 | `220`, `240`, `300`, `360`, `380`, `1002`, `1200`, `1300` | 12 |
| `appid` | string | 43 | `10`, `20`, `30`, `40`, `50`, `60`, `70`, `80` | 159 |
| `appids` | string | 14 | `440`, `3800`, `42810`, `42900`, `91330`, `440,20`, `10,80,240`, `6100,8400,2520,1002` | 9 |
| `archive` | boolean | 8 | `yes` | 1 |
| `area` | enum/string | 784 | `all`, `app`, `pub`, `sub`, `find`, `free`, `game`, `home` | 77 |
| `array` | empty flag/string | 2 | `` | 1 |
| `auth` | enum/string | 1 | `<opaque-token>`, `<opaque-token>` | 2 |
| `boardid` | integer | 6 | `1041` | 1 |
| `browse` | boolean | 52 | ``, `1` | 2 |
| `captionshelp` | empty flag/string | 1 | `` | 1 |
| `captionsinfo` | empty flag/string | 1 | `` | 1 |
| `category` | integer | 28 | ``, `1`, `2`, `3`, `4`, `6`, `7`, `10` | 8 |
| `category1` | integer | 5 | `10`, `997`, `998`, `999` | 4 |
| `category2` | integer | 7 | `1`, `2`, `21` | 3 |
| `cc` | enum/string | 165 | ``, `--`, `RU`, `uk`, `US`, `us` | 6 |
| `client` | boolean | 2 | ``, `1` | 2 |
| `commentaryhelp` | empty flag/string | 2 | `` | 1 |
| `commentaryinfo` | empty flag/string | 2 | `` | 1 |
| `completiontimehelp` | empty flag/string | 1 | `` | 1 |
| `completiontimeinfo` | empty flag/string | 2 | `` | 1 |
| `count` | empty flag/string | 2 | `` | 1 |
| `country` | string | 18 | ``, `AL`, `AR`, `AT`, `AU`, `BE`, `BG`, `BN` | 89 |
| `date` | string | 10 | `1`, `2`, `3`, `4`, `5`, `6`, `7`, `8` | 32 |
| `dateline` | integer | 1 | `1092283820` | 1 |
| `daysprune` | integer | 14 | `-1`, `30`, `45` | 3 |
| `developer` | string | 32 | ``, `D3`, `CCP`, `Garry`, `Nadeo`, `Nerve`, `Valve`, `Funcom` | 162 |
| `do` | enum/string | 49 | `login`, `newpm`, `bbcode`, `getnew`, `logout`, `lostpw`, `signup`, `addlist` | 24 |
| `enddate` | integer | 3 | `1041408000`, `1072944000`, `1104566400`, `1136102400`, `1167638400`, `1199174400`, `1230796800`, `1262332800` | 16 |
| `exclude` | enum/string | 1 | `1189,952` | 1 |
| `f` | string | 27 | `7`, `13`, `14`, `15`, `16`, `17`, `19`, `20` | 383 |
| `faq` | enum/string | 5 | `vb_faq`, `steam_faq`, `steam_main`, `vb_board_usage`, `vb_read_and_post`, `vb_user_maintain` | 6 |
| `feed` | enum/string | 6 | `rps`, `kotaku`, `pcgamer`, `l4d_blog`, `tf2_blog`, `shacknews`, `steam_blog`, `steam_press` | 12 |
| `filter` | enum/string | 17 | `press`, `client`, `updates`, `announce`, `releases` | 5 |
| `find` | enum/string | 12 | `lastposter` | 1 |
| `forumid` | integer | 42 | `1`, `2`, `5`, `7`, `8`, `9`, `11`, `12` | 43 |
| `forumids` | integer | 1 | `115`, `1038` | 2 |
| `gameshelp` | empty flag/string | 1 | `` | 1 |
| `gamesinfo` | empty flag/string | 1 | `` | 1 |
| `genre` | enum/string | 12 | `1`, `2`, `3`, `4`, `5`, `9`, `18`, `23` | 11 |
| `goto` | enum/string | 11 | `newpost`, `lastpost`, `nextnewest`, `nextoldest` | 4 |
| `hdrhelp` | empty flag/string | 2 | `` | 1 |
| `hdrinfo` | empty flag/string | 2 | `` | 1 |
| `headlines` | boolean | 1 | `0`, `1` | 2 |
| `i` | enum/string | 26 | ``, `0,92` | 2 |
| `id` | integer | 34 | `2`, `3`, `4`, `5`, `6`, `7`, `8`, `9` | 1094 |
| `initial` | boolean | 7 | `1` | 1 |
| `l` | string | 87 | ``, `thai`, `czech`, `dutch`, `greek`, `latam`, `danish`, `french` | 31 |
| `logouthash` | string | 1 | `1496627435-5b27bd1ce3e19232f1513eb8c4cdf12f937aa60d` | 1 |
| `markreadhash` | string | 3 | `guest`, `1496627435-5b27bd1ce3e19232f1513eb8c4cdf12f937aa60d` | 2 |
| `maxprice` | empty flag/string | 1 | `` | 1 |
| `media` | integer | 2 | `904`, `912`, `913`, `914`, `915` | 5 |
| `minprice` | empty flag/string | 1 | `` | 1 |
| `mode` | enum/string | 5 | `hybrid`, `linear`, `threaded` | 3 |
| `movielang` | enum/string | 21 | `french`, `german`, `italian`, `russian`, `spanish` | 5 |
| `nid` | integer | 1 | `1203219` | 1 |
| `nojs` | boolean | 1 | `1` | 1 |
| `noquote` | boolean | 1 | `1` | 1 |
| `order` | enum/string | 19 | ``, `asc`, `desc` | 3 |
| `p` | integer | 11 | `6689415`, `6689427`, `6689429`, `6689450`, `6689456`, `6689476`, `6689487`, `6689515` | 122 |
| `p_cluster` | enum/string | 1 | `0000\|25`, `0000\|26`, `0000\|27`, `0000\|29`, `0000\|31`, `0000\|32`, `0000\|33`, `0000\|0000` | 9 |
| `p_created` | integer | 2 | ``, `1091584311`, `1092152126`, `1092152203`, `1092282809`, `1092344951`, `1092517154`, `1092609531` | 21 |
| `p_faqid` | integer | 8 | `2`, `10`, `11`, `52`, `59`, `70`, `80`, `133` | 22 |
| `p_li` | empty flag/string | 4 | `` | 1 |
| `p_lva` | empty flag/string | 4 | `` | 1 |
| `p_next_page` | enum/string | 2 | `cls_alp.php`, `std_alp.php`, `acct_login.php` | 3 |
| `p_sid` | enum/string | 14 | `nnRI-MMh`, `YrBrs*Mh`, `ZBB31IMh` | 3 |
| `p_sp` | string | 9 | ``, `cF9zcmNoPSZwX3NvcnRfYnk9JnBfZ3JpZHNvcnQ9JnBfcm93X2NudD0yNzAmcF9wYWdlPTE*`, `<long-string>` | 3 |
| `p_topview` | boolean | 2 | `1` | 1 |
| `page` | string | 14 | `1`, `2`, `3`, `4`, `6`, `87`, `102`, `110` | 21 |
| `pagenumber` | integer | 12 | `1`, `2`, `3`, `6`, `18`, `35`, `102`, `142` | 8 |
| `perpage` | integer | 16 | `10`, `15`, `25`, `40` | 4 |
| `postcount` | integer | 2 | `1`, `2`, `3`, `4`, `5`, `6`, `7`, `8` | 15 |
| `postid` | integer | 20 | `418`, `454`, `466`, `469`, `483`, `506`, `876`, `883` | 95 |
| `pp` | integer | 3 | `25` | 1 |
| `price` | enum/string | 20 | ``, `1`, `0,0`, `1,10`, `1001`, `2001`, `3001`, `5001` | 13 |
| `productid` | integer | 1 | `15100` | 1 |
| `pubid` | enum/string | 1 | `ubisoft` | 1 |
| `publisher` | string | 11 | `id`, `thq`, `Sega`, `eidos`, `valve`, `popcap`, `2kgames`, `majesco` | 16 |
| `r` | boolean | 1 | `0` | 1 |
| `reddit` | boolean | 1 | `1` | 1 |
| `redir` | enum/string | 3 | `app/42900`, `app/91330`, `recommended/` | 3 |
| `ref` | string | 6 | `1093-TEMX-7665`, `1223-QROC-4460`, `1266-OAFV-8478`, `1456-EUDN-2493`, `1673-IDGK-4694`, `1968-HKLX-7538`, `2347-QDFN-4366`, `3046-ECVN-3712` | 25 |
| `s` | string | 287 | ``, `<opaque-token>`, `<opaque-token>`, `<opaque-token>`, `<opaque-token>`, `<opaque-token>`, `<opaque-token>`, `<opaque-token>` | 60 |
| `searchid` | integer | 4 | `1675505`, `17957669` | 2 |
| `sessioninfo` | empty flag/string | 2 | `` | 1 |
| `sessiontimeinfo` | empty flag/string | 2 | `` | 1 |
| `showall` | boolean | 8 | `1` | 1 |
| `size` | integer | 5 | `1024` | 1 |
| `skin` | boolean | 1 | `0` | 1 |
| `snr` | string | 413 | `1_4_4__10`, `1_4_4__11`, `1_4_4__12`, `1_4_4__40`, `1_4_4__43`, `1_5_9__10`, `1_5_9__11`, `1_5_9__12` | 95 |
| `sort` | enum/string | 8 | `title`, `views`, `voteavg`, `lastpost`, `replycount`, `postusername` | 6 |
| `sort_by` | enum/string | 58 | ``, `Name`, `Type`, `Price`, `Developer`, `Metascore`, `ReleaseDate` | 7 |
| `sort_last` | enum/string | 54 | ``, `Name`, `Price`, `Developer`, `Metascore`, `ReleaseDate` | 6 |
| `sort_order` | enum/string | 58 | ``, `ASC`, `DESC` | 3 |
| `sortby` | enum/string | 3 | ``, `price_change_percent` | 2 |
| `sortfield` | enum/string | 6 | `title`, `views`, `voteavg`, `lastpost`, `replycount`, `postusername` | 6 |
| `sortorder` | enum/string | 8 | ``, `asc`, `desc` | 3 |
| `specials` | boolean | 3 | `1` | 1 |
| `src` | enum/string | 1 | `friendsinvite` | 1 |
| `starteronly` | boolean | 2 | `1` | 1 |
| `state` | enum/string | 9 | ``, `CA`, `FL`, `ON`, `OR`, `NSW`, `Tasmania` | 7 |
| `subid` | integer | 20 | `7`, `36`, `38`, `40`, `41`, `42`, `43`, `44` | 23 |
| `t` | string | 18 | `qanda`, `596296`, `635665`, `635688`, `636956`, `637027`, `637449`, `640345` | 56 |
| `tab` | enum/string | 16 | `mods`, `demos`, `videos` | 3 |
| `term` | empty flag/string | 13 | `` | 1 |
| `threadid` | integer | 34 | `150`, `452`, `2817`, `3756`, `5491`, `5514`, `5524`, `5541` | 97 |
| `totaltimeinfo` | empty flag/string | 2 | `` | 1 |
| `type` | enum/string | 14 | ``, `RSS2` | 2 |
| `u` | integer | 11 | `861`, `5427`, `10692`, `17801`, `40338`, `79365`, `111190`, `127898` | 30 |
| `url` | enum/string | 4 | `index.php` | 1 |
| `userid` | integer | 31 | `4`, `9`, `42`, `67`, `78`, `124`, `155`, `156` | 292 |
| `userlist` | enum/string | 6 | `buddy`, `ignore` | 2 |
| `what` | enum/string | 8 | `datejoined`, `topposters` | 2 |
| `who` | enum/string | 4 | `coppa` | 1 |
