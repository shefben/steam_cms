import os
import re

target_dir = r"F:\development\steam\stmsrvemu-public\emulator\files\webroot\old\C3.UI"

def fix_broken_quotes():
    count = 0
    pattern = re.compile(rb'((?:href|action|src|value)=[\'"]index\.php[^"\']*)"\.(\$|strtoupper|count)', re.IGNORECASE)
    
    for root, dirs, files in os.walk(target_dir):
        for file in files:
            if file.endswith('.php'):
                filepath = os.path.join(root, file)
                with open(filepath, 'rb') as f:
                    content = f.read()
                
                def repl(m):
                    return m.group(1) + b"'." + m.group(2)
                
                new_content = pattern.sub(repl, content)
                
                if new_content != content:
                    with open(filepath, 'wb') as f:
                        f.write(new_content)
                    print(f"Fixed {filepath}")
                    count += 1
                    
    print(f"Fixed {count} files.")

if __name__ == "__main__":
    fix_broken_quotes()
