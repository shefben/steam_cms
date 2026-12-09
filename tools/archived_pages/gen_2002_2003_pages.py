import re,json,os
import os
A=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','..','archived_steampowered').replace(os.sep,'/')+'/'
def rd(p):
    b=open(A+p,'rb').read()
    try: t=b.decode('utf-8')
    except UnicodeDecodeError: t=b.decode('cp1252',errors='replace')
    return t.replace(chr(160),'&nbsp;')
def inner(html,start,tag='td'):
    # start = index of '<tag'; return inner html of the balanced element
    o=html.index('>',start)+1; depth=1; i=o
    rx=re.compile(r'<(/?)%s\b'%tag,re.I)
    while depth:
        m=rx.search(html,i)
        if m.group(1): depth-=1
        else: depth+=1
        i=m.end()
    return html[o:m.start()]
def cell(html,needle):
    i=html.index(needle); s=html.rfind('<td',0,i+1) if not needle.startswith('<td') else i
    return inner(html,s)
def clean(h):
    h=re.sub(r'<spacer[^>]*>(</spacer>)?','',h)
    h=re.sub(r'\s(cool|gridx|gridy|showgridx|showgridy|xpos|content|csheight|csgroup|cntrlrow)(="[^"]*")?','',h)
    h=h.replace('<br/>','<br>')
    # Wayback Machine prefixes left in some saved copies
    h=re.sub(r'(?:https?://web\.archive\.org)?/web/\d+(?:[a-z]{2}_)?/(?:https?://(?:www\.)?steampowered\.com/)?','',h)
    h=h.replace('http:/www.','http://www.').replace('href=" http','href="http')
    h=h.replace('href="support/index.html','href="support/supportindex.html').replace('href="privacy_policy.html"','href="index.php?area=policy"')
    # images: shared support images live in the CMS /images/ folder
    h=re.sub(r'src="(?:\.\./)?(?:Images|images)/','src="./images/',h)
    return h.strip()
pages=[]
def add(slug,name,title,content,theme,tpl): pages.append([slug,name,title,content,theme,tpl])

# ---------- 2002_v1 ----------
faq=rd('2002/v1/FAQ.htm')
c=cell(faq,'csheight="5626"')
c=c.replace('href="Faq/FAQ.htm#','href="#')
add('beta1faq','FAQ','Steam Beta FAQ',clean(c),'2002_v1','default.twig')
g=rd('2002/v1/Games.htm')
cells=[m.start() for m in re.finditer(r'<td align="left" bgcolor="#6a6f82" colspan="6" content=""',g)]
parts=[clean(inner(g,s)) for s in cells]
add('games','Games Available','Games Available','<br>\n'.join('<p>'+p+'</p>' for p in parts).replace('href="Games_Available/DoD.htm"','href="#anchorDoD"'),'2002_v1','default.twig')
sup=rd('2002/v1/support.html')
add('support','Support','Steam Beta Support',clean(cell(sup,'csheight="1388"')),'2002_v1','default.twig')
b=rd('2002/v1/betasignup.html')
fm=re.search(r'<form.*?</form>',b,re.S|re.I).group(0)
fm=fm.replace('action="confirmation.asp"','action="eula/confirmation.asp"').replace('method="POST"','method="GET"')
add('betatest','Beta Test','Become a Beta Tester',clean(re.sub(r'\swebbot-action="[^"]*"','',fm)),'2002_v1','default.twig')
t=rd('2002/v1/Thankyou.htm')
tt=re.search(r'<font face="Arial Black" size="3">(.*?)</font>',t,re.S).group(1)
add('betatest_thankyou','Thank You','Thank you','<p align="center"><font face="Arial Black" size="3">'+tt.strip()+'</font></p>','2002_v1,2002_v2','default.twig')

# ---------- 2002_v2 support site ----------
def leftcol(p):
    h=rd(p); s=re.search(r'<td align="\w+" bgcolor="#4c5844"[^>]*width="571">',h).start()
    return clean(inner(h,s))
def fixsup(h):
    h=h.replace('href="index.html"','href="index.php"').replace('href="support/index.html','href="support/supportindex.html')
    h=re.sub(r'href="(?:file:)?/?STEAM_SupportRedo[^"]*"','href="#"',h)
    h=h.replace('href="http://beta.valvesoftware.com/bug_report/"','href="bug_report/"')
    h=h.replace('href="http://www.chatbear.com/cgi-bin/board.pl?boardid=1041"','href="forums/"')
    return h
add('support','Support','Steam Support',fixsup(leftcol('2002/v2/support_v2.html')),'2002_v2','default_with_sidebar.twig')
add('support_top5_bugs','Top 5 Bugs','Top 5 Bugs',fixsup(leftcol('2002/v2/Top5_Bugs.html')),'2002_v2','default_with_sidebar.twig')
topics={'what_is_steam':('what_is_steam.txt','What is Steam?'),'cannot_connect':('cannot_connect_to_steam_server.txt','Cannot connect to Steam server'),
 'cache':('cache_questions.txt','Cache Questions'),'download':('download_instructions.txt','Download Instructions'),
 'firewall':('firewall_questions.txt','Firewall Questions'),'install':('install_instructions.txt','Install Instructions'),
 'uninstall':('uninstall_instructions.txt','Uninstall Instructions'),'using_steam':('using_and_customizing_steam.txt','Using and Customizing Steam'),
 'your_account':('questions_about_your_steam_account.txt','Questions About Your Steam Account'),
 'system_req':('what_are_the_system_requirements.txt','System Requirements'),'steam_and_your_computer':('steam_and_your_computer.txt','Steam and Your Computer')}
for k,(f,ti) in topics.items():
    add('support_'+k,ti,ti,fixsup(clean(rd('2002/v2/support_topics/'+f))),'2002_v2','default_with_sidebar.twig')
# 2003_v1 re-used the same support site, restyled (2003/v1/supportindex.html)
si=rd('2003/v1/supportindex.html')
blocks=[]
for needle in ['src="images/Bar_GetAnswers.jpg"','name="anchor1"','support/whatissteam.html','src="images/Bar_TroubleShootng.jpg"','name="TroubleshootingAnchor"','support/cannotconnect.html','src="images/Bar_Contact.jpg"','name="ContactAnchor"','For account or password problems']:
    blocks.append(cell(si,needle))
add('support','Support','Steam Support',clean('\n'.join(blocks)),'2003_v1','support.twig')
for k in ['what_is_steam','cannot_connect']:
    f,ti=topics[k]; add('support_'+k,ti,ti,fixsup(clean(rd('2002/v2/support_topics/'+f))),'2003_v1','support.twig')
add('support_top5_bugs','Top 5 Bugs','Top 5 Bugs',fixsup(leftcol('2002/v2/Top5_Bugs.html')),'2003_v1','support.twig')
json.dump(pages,open('legacy_pages_2002_2003.json','w',encoding='utf-8'),ensure_ascii=False,indent=0)
for p in pages: print(p[0],p[4],len(p[3]))
# 2003_v2 - 2005_v2 still served the old support-site topic pages; render them in its default layout.
for p in [x for x in pages if x[4]=='2003_v1' and x[0]!='support']:
    pages.append([p[0],p[1],p[2],p[3],'2003_v2,2004,2005_v1,2005_v2','default.twig'])
json.dump(pages,open('legacy_pages_2002_2003.json','w',encoding='utf-8'),ensure_ascii=False,indent=0)
