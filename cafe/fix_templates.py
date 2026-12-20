import os
import re

target_dir = r"F:\development\steam\stmsrvemu-public\emulator\files\webroot\old\C3.UI"

start_pattern = re.compile(
    rb'<div class="fullContentBG"[^>]*>\s*<div class="fullHeaderBG">\s*<!-- Left Collumn Content -->\s*<div class="fullCol">\s*<div class="leftHeader_hl01_885"[^>]*>\s*<h1>CAF&Eacute; MANUAL </h1>\s*<h3>OF VALVE\'S OFFICIAL CYBER CAF&Eacute; PROGRAM </h3>\s*</div>\s*<div class="leftBody">\s*<!--//.*?<br>//-->\s*',
    re.IGNORECASE | re.DOTALL
)

end_pattern = re.compile(
    rb'</div>\s*</div>\s*<!-- End Left Collumn Content -->\s*</div>\s*<br clear="left" />\s*</div>\s*',
    re.IGNORECASE | re.DOTALL
)

def fix_templates():
    count = 0
    for root, dirs, files in os.walk(target_dir):
        for file in files:
            if file.endswith('.html'):
                filepath = os.path.join(root, file)
                with open(filepath, 'rb') as f:
                    content = f.read()
                
                new_content = start_pattern.sub(b'', content)
                new_content = end_pattern.sub(b'', new_content)
                
                if new_content != content:
                    with open(filepath, 'wb') as f:
                        f.write(new_content)
                    print(f"Fixed {file}")
                    count += 1
                    
    print(f"Fixed {count} files.")

if __name__ == "__main__":
    fix_templates()
