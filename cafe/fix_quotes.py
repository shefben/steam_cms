import os
import re

target_dir = r"F:\development\steam\stmsrvemu-public\emulator\files\webroot\old\C3.UI"

def fix_mismatched_quotes():
    count = 0
    # regex to find ["something'] or ['something"]
    pattern1 = re.compile(rb'\["([^"\']+)\'\]')
    pattern2 = re.compile(rb'\[\'([^"\']+)"\]')
    
    for root, dirs, files in os.walk(target_dir):
        for file in files:
            if file.endswith(('.php', '.html', '.js')):
                filepath = os.path.join(root, file)
                with open(filepath, 'rb') as f:
                    content = f.read()
                
                def repl1(m):
                    return b"['" + m.group(1) + b"']"
                
                def repl2(m):
                    return b'["' + m.group(1) + b'"]'
                
                new_content = pattern1.sub(repl1, content)
                new_content = pattern2.sub(repl2, new_content)
                
                if new_content != content:
                    with open(filepath, 'wb') as f:
                        f.write(new_content)
                    print(f"Fixed {filepath}")
                    count += 1
                    
    print(f"Fixed {count} files.")

if __name__ == "__main__":
    fix_mismatched_quotes()
